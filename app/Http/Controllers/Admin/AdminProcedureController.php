<?php

namespace App\Http\Controllers\Admin;

use App\Enums\Permission;
use App\Enums\ProcedureRequestStatus;
use App\Enums\ProcedureRequestType;
use App\Enums\Role;
use App\Events\CampusPortalRealtimeUpdated;
use App\Events\StudentPortalRealtimeUpdated;
use App\Http\Controllers\Controller;
use App\Http\Requests\UpdateProcedureRequestRequest;
use App\Mail\ProcedureRequestStatusChanged;
use App\Models\Campus;
use App\Models\ProcedureRequest;
use App\Models\User;
use App\Notifications\ProcedurePendingDeanSignatureNotification;
use App\Notifications\ProcedureRequestStatusChangedNotification;
use App\Services\AdminBadgeService;
use App\Services\AuditLogger;
use App\Services\CampusContextResolver;
use App\Services\OperationalDocumentStorage;
use App\Services\ProcedureCertificatePdfService;
use App\Services\StudentBadgeService;
use App\Support\ProcedureRecordStorage;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Notification;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

class AdminProcedureController extends Controller
{
    public function __construct(
        private readonly AuditLogger $audit,
        private readonly OperationalDocumentStorage $documents,
    ) {}

    /**
     * Control de Estudios inbox for student procedures.
     * Bandeja de Control de Estudios para los trámites estudiantiles.
     */
    public function index(Request $request, CampusContextResolver $campusContext): Response
    {
        $user = $request->user();
        $campusId = $campusContext->currentId();
        $campus = $campusId !== null ? Campus::query()->find($campusId) : null;
        $canManage = $user?->can(Permission::AdmissionsManage->value) ?? false;
        $canSign = $this->canSign($user);

        $query = ProcedureRequest::query()
            ->with(['student.studentProfile', 'career', 'campus', 'reviewer', 'paymentVerifier', 'signer'])
            ->latest('created_at');

        $status = $request->query('status');
        if (is_string($status) && ProcedureRequestStatus::tryFrom($status) !== null) {
            $query->where('status', $status);
        }

        $type = $request->query('type');
        if (is_string($type) && ProcedureRequestType::tryFrom($type) !== null) {
            $query->where('type', $type);
        }

        $search = trim((string) $request->query('search', ''));
        if ($search !== '') {
            $query->where(function ($builder) use ($search): void {
                $builder
                    ->where('tracking_code', 'like', "%{$search}%")
                    ->orWhereHas('student', function ($studentQuery) use ($search): void {
                        $studentQuery
                            ->where('name', 'like', "%{$search}%")
                            ->where('email', 'like', "%{$search}%")
                            ->orWhereHas('studentProfile', function ($profileQuery) use ($search): void {
                                $profileQuery
                                    ->where('identity_document', 'like', "%{$search}%")
                                    ->orWhere('student_code', 'like', "%{$search}%");
                            });
                    });
            });
        }

        $procedures = $query
            ->paginate(15)
            ->withQueryString()
            ->through(fn (ProcedureRequest $procedure): array => $this->present($procedure, $canManage, $canSign));

        $campuses = $this->campusOptions($user, $campus);

        return Inertia::render('admin/procedures/index', [
            'procedures' => $procedures,
            'filters' => [
                'status' => is_string($status) ? $status : null,
                'type' => is_string($type) ? $type : null,
                'search' => $search !== '' ? $search : null,
                'campus_id' => $campusId,
            ],
            'statuses' => ProcedureRequestStatus::resolutionOptions(),
            'all_statuses' => array_map(
                static fn (ProcedureRequestStatus $item): array => ['value' => $item->value, 'label' => $item->label()],
                ProcedureRequestStatus::cases(),
            ),
            'types' => ProcedureRequestType::options(),
            'campuses' => $campuses,
            'can_manage' => $canManage,
            'can_sign' => $canSign,
            'stats' => [
                'pending' => ProcedureRequest::query()->where('status', ProcedureRequestStatus::Pendiente->value)->count(),
                'in_process' => ProcedureRequest::query()->where('status', ProcedureRequestStatus::EnProceso->value)->count(),
                'pending_signature' => ProcedureRequest::query()->where('status', ProcedureRequestStatus::PorFirmaDecano->value)->count(),
                'resolved' => ProcedureRequest::query()->whereIn('status', [ProcedureRequestStatus::Aprobado->value, ProcedureRequestStatus::Entregado->value])->count(),
            ],
        ]);
    }

    /**
     * Download the attachment uploaded by the student.
     * Descarga el soporte cargado por el estudiante.
     */
    public function downloadAttachment(ProcedureRequest $procedure): StreamedResponse
    {
        $this->authorizeProcedureView($procedure);

        abort_if($procedure->student_attachment_path === null, 404, 'El trámite no tiene un archivo adjunto.');

        return $this->downloadStored($procedure->student_attachment_path);
    }

    /**
     * EN: Download the student's payment receipt.
     * ES: Descarga el comprobante de pago del estudiante.
     */
    public function downloadPaymentReceipt(ProcedureRequest $procedure): StreamedResponse
    {
        $this->authorizeProcedureView($procedure);

        abort_if(! $procedure->hasPaymentReceipt(), 404, 'El trámite no tiene comprobante de pago.');

        return $this->downloadStored((string) $procedure->payment_receipt_path);
    }

    /**
     * Download the official response document issued by Control de Estudios.
     * Descarga el documento oficial emitido por Control de Estudios.
     */
    public function downloadResponse(ProcedureRequest $procedure): StreamedResponse
    {
        $this->authorizeProcedureView($procedure);

        abort_if($procedure->response_document_path === null, 404, 'El trámite no tiene un documento oficial.');

        return $this->downloadStored($procedure->response_document_path);
    }

    /**
     * Resolve a student procedure and notify the student.
     * Resuelve un trámite estudiantil y notifica al estudiante.
     */
    public function update(UpdateProcedureRequestRequest $request, ProcedureRequest $procedure): RedirectResponse
    {
        $validated = $request->validated();
        $admin = $request->user();
        $status = ProcedureRequestStatus::from($validated['status']);

        if ($status === ProcedureRequestStatus::PorFirmaDecano && ! $procedure->hasPaymentReceipt()) {
            return back()->with('error', 'No se puede enviar a firma: el estudiante no ha cargado el comprobante de pago.');
        }

        $previousStatus = $procedure->statusEnum();

        DB::transaction(function () use ($admin, $procedure, $validated, $status): void {
            $file = request()->file('document');
            $storedPath = $procedure->response_document_path;

            if ($file !== null) {
                $student = $procedure->student()->firstOrFail();
                $extension = strtolower($file->extension() ?: $file->getClientOriginalExtension() ?: 'pdf');
                $fileName = ProcedureRecordStorage::fileName($student, 'respuesta-'.$procedure->tracking_code, $extension);

                $storedPath = $this->documents->putFile(
                    ProcedureRecordStorage::constanciasDirectory($student),
                    $file,
                    $fileName,
                );

                if (is_string($procedure->response_document_path) && $procedure->response_document_path !== $storedPath) {
                    $this->documents->delete($procedure->response_document_path);
                }
            }

            $isResolved = in_array($status, [ProcedureRequestStatus::Rechazado], true);

            $procedure->forceFill([
                'status' => $status->value,
                'admin_notes' => $validated['admin_notes'] ?? null,
                'response_document_path' => $storedPath,
                'reviewed_by' => $admin?->id,
                'reviewed_at' => now(),
                'payment_verified_by' => $status === ProcedureRequestStatus::PorFirmaDecano ? $admin?->id : $procedure->payment_verified_by,
                'payment_verified_at' => $status === ProcedureRequestStatus::PorFirmaDecano ? now() : $procedure->payment_verified_at,
                'completed_at' => $isResolved ? now() : null,
                'student_seen_at' => null,
            ])->save();
        });

        $procedure->refresh()->loadMissing(['student.studentProfile', 'career', 'campus']);
        $student = $procedure->student;

        if ($student !== null) {
            $student->notify(new ProcedureRequestStatusChangedNotification($procedure, $status, $previousStatus));

            if (filled($student->email)) {
                Mail::to($student->email)->queue(new ProcedureRequestStatusChanged($procedure, $previousStatus, $procedure->admin_notes));
            }
        }

        // EN: When payment is verified, notify campus dean(s) for signature.
        // ES: Cuando el pago se verifica, notifica al/los decano(s) del núcleo para firmar.
        if ($status === ProcedureRequestStatus::PorFirmaDecano && $procedure->campus_id !== null) {
            $deans = User::query()
                ->where('campus_id', $procedure->campus_id)
                ->role(Role::Decano->value)
                ->get();
            if ($deans->isNotEmpty()) {
                Notification::send($deans, new ProcedurePendingDeanSignatureNotification($procedure));
            }
            CampusPortalRealtimeUpdated::dispatch((int) $procedure->campus_id);
        }

        $this->audit->log('Trámite estudiantil atendido', [
            'procedure_request_id' => $procedure->id,
            'tracking_code' => $procedure->tracking_code,
            'status' => $status->value,
            'student_id' => $procedure->student_id,
            'reviewed_by' => $admin?->id,
            'has_document' => $procedure->response_document_path !== null,
        ]);

        AdminBadgeService::flush();
        StudentBadgeService::flush();
        if ($student !== null) {
            StudentPortalRealtimeUpdated::dispatch((int) $student->id);
        }

        $message = $status === ProcedureRequestStatus::PorFirmaDecano
            ? 'Pago verificado. El trámite fue enviado a firma del Decano.'
            : 'Trámite '.$procedure->tracking_code.' actualizado.';

        return back()->with('success', $message);
    }

    /**
     * EN: Dean signs and seals the procedure, generating the official PDF.
     * ES: El Decano firma y sella el trámite, generando el PDF oficial.
     */
    public function sign(Request $request, ProcedureRequest $procedure, ProcedureCertificatePdfService $pdfService): RedirectResponse
    {
        $user = $request->user();
        abort_unless($this->canSign($user), 403);

        if ($procedure->statusEnum() !== ProcedureRequestStatus::PorFirmaDecano) {
            return back()->with('error', 'Solo se pueden firmar trámites pendientes por firma del Decano.');
        }

        $signer = $user;
        $campus = $procedure->campus()->first() ?? $procedure->student?->studentProfile?->campus;

        if (! is_string($signer?->signature_image_path) || $signer->signature_image_path === '') {
            return back()->with('error', 'Debes cargar tu firma en tu perfil antes de firmar constancias.');
        }

        if (! is_string($campus?->seal_image_path) || $campus->seal_image_path === '') {
            return back()->with('error', 'La sede no tiene un sello institucional configurado. Cárgalo en la edición de la sede.');
        }

        DB::transaction(function () use ($procedure, $signer, $pdfService): void {
            $procedure->refresh();
            $result = $pdfService->generate($procedure, $signer);

            $procedure->forceFill([
                'status' => ProcedureRequestStatus::Aprobado->value,
                'response_document_path' => $result['path'],
                'signed_by' => $signer->id,
                'signed_at' => now(),
                'verification_code' => $result['verification_code'],
                'document_hash' => $result['hash'],
                'issued_at' => $result['issued_at'],
                'completed_at' => now(),
                'reviewed_by' => $procedure->reviewed_by ?? $signer->id,
                'reviewed_at' => $procedure->reviewed_at ?? now(),
                'student_seen_at' => null,
            ])->save();
        });

        $procedure->refresh()->loadMissing(['student', 'career', 'campus', 'signer']);
        $student = $procedure->student;
        if ($student !== null) {
            $student->notify(new ProcedureRequestStatusChangedNotification($procedure, ProcedureRequestStatus::Aprobado, ProcedureRequestStatus::PorFirmaDecano));
            if (filled($student->email)) {
                Mail::to($student->email)->queue(new ProcedureRequestStatusChanged($procedure, ProcedureRequestStatus::PorFirmaDecano, $procedure->admin_notes));
            }
            StudentPortalRealtimeUpdated::dispatch((int) $student->id);
        }

        $this->audit->log('Constancia firmada y sellada por el Decano', [
            'procedure_request_id' => $procedure->id,
            'tracking_code' => $procedure->tracking_code,
            'signed_by' => $user?->id,
            'verification_code' => $procedure->verification_code,
        ]);

        AdminBadgeService::flush();
        StudentBadgeService::flush();
        if ($procedure->campus_id !== null) {
            CampusPortalRealtimeUpdated::dispatch((int) $procedure->campus_id);
        }

        return back()->with('success', 'Constancia firmada y sellada correctamente. El estudiante ya puede descargarla.');
    }

    /**
     * @return array<int, array{id: int, label: string}>
     */
    private function campusOptions(?User $user, ?Campus $currentCampus): array
    {
        $isSuperAdmin = $user?->hasRole(Role::SuperAdmin->value) ?? false;
        $seesAll = (bool) ($user?->sees_all_campuses ?? false);

        $query = Campus::query()->orderBy('name');

        if (! $isSuperAdmin && ! $seesAll) {
            $query->whereKey($currentCampus?->id ?? 0);
        }

        return $query
            ->get(['id', 'name'])
            ->map(static fn (Campus $campus): array => ['id' => $campus->id, 'label' => $campus->name])
            ->all();
    }

    private function canSign(?User $user): bool
    {
        if ($user === null) {
            return false;
        }

        return $user->hasRole(Role::Decano->value) || $user->hasRole(Role::SuperAdmin->value);
    }

    private function authorizeProcedureView(ProcedureRequest $procedure): void
    {
        $user = request()->user();
        $canManage = $user?->can(Permission::AdmissionsManage->value) ?? false;
        $canSign = $this->canSign($user);
        abort_unless($canManage || $canSign, 403);
    }

    private function downloadStored(string $path): StreamedResponse
    {
        abort_unless($this->documents->exists($path), 404, 'El archivo ya no está disponible.');

        return $this->documents->download($path, basename($path));
    }

    /**
     * @return array<string, mixed>
     */
    private function present(ProcedureRequest $procedure, bool $canManage, bool $canSign): array
    {
        $student = $procedure->student;
        $profile = $student?->studentProfile;

        return [
            'id' => $procedure->id,
            'tracking_code' => $procedure->tracking_code,
            'type' => $procedure->type,
            'type_label' => $procedure->typeLabel(),
            'reason' => $procedure->reason,
            'status' => $procedure->status,
            'status_label' => $procedure->statusLabel(),
            'status_tone' => $procedure->statusTone(),
            'admin_notes' => $procedure->admin_notes,
            'student_name' => $student?->name,
            'student_email' => $student?->email,
            'student_code' => $profile?->student_code,
            'identity_document' => $profile?->identity_document,
            'career' => $procedure->career?->name,
            'campus' => $procedure->campus?->name,
            'reviewer' => $procedure->reviewer?->name,
            'requested_at' => $procedure->created_at?->format('d/m/Y h:i A'),
            'reviewed_at' => $procedure->reviewed_at?->format('d/m/Y h:i A'),
            'completed_at' => $procedure->completed_at?->format('d/m/Y h:i A'),
            'payment_verified_at' => $procedure->payment_verified_at?->format('d/m/Y h:i A'),
            'signed_at' => $procedure->signed_at?->format('d/m/Y h:i A'),
            'verification_code' => $procedure->verification_code,
            'has_attachment' => $procedure->student_attachment_path !== null,
            'attachment_url' => $procedure->student_attachment_path !== null
                ? route('admin.procedures.attachment', ['procedure' => $procedure->id], false)
                : null,
            'has_payment_receipt' => $procedure->hasPaymentReceipt(),
            'payment_receipt_url' => $procedure->hasPaymentReceipt()
                ? route('admin.procedures.payment-receipt', ['procedure' => $procedure->id], false)
                : null,
            'response_url' => $procedure->response_document_path !== null
                ? route('admin.procedures.response', ['procedure' => $procedure->id], false)
                : null,
            'update_url' => route('admin.procedures.update', ['procedure' => $procedure->id], false),
            'sign_url' => route('admin.procedures.sign', ['procedure' => $procedure->id], false),
            'can_sign' => $canSign && $procedure->statusEnum() === ProcedureRequestStatus::PorFirmaDecano,
            'can_manage' => $canManage,
        ];
    }
}
