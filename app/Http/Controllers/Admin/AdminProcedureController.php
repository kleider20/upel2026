<?php

namespace App\Http\Controllers\Admin;

use App\Enums\Permission;
use App\Enums\ProcedureRequestStatus;
use App\Enums\ProcedureRequestType;
use App\Events\StudentPortalRealtimeUpdated;
use App\Http\Controllers\Controller;
use App\Http\Requests\UpdateProcedureRequestRequest;
use App\Mail\ProcedureRequestStatusChanged;
use App\Models\Campus;
use App\Models\ProcedureRequest;
use App\Notifications\ProcedureRequestStatusChangedNotification;
use App\Services\AdminBadgeService;
use App\Services\AuditLogger;
use App\Services\CampusContextResolver;
use App\Services\OperationalDocumentStorage;
use App\Services\StudentBadgeService;
use App\Support\ProcedureRecordStorage;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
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
    public function index(Request $request): Response
    {
        $this->authorizeManage($request);

        $status = $request->string('status')->toString();
        $type = $request->string('type')->toString();
        $search = trim($request->string('search')->toString());

        $status = ProcedureRequestStatus::tryFrom($status) !== null ? $status : null;
        $type = ProcedureRequestType::tryFrom($type) !== null ? $type : null;

        // EN: The model global scope already isolates by active campus; the
        // optional filter lets matrix users narrow down a specific campus.
        // ES: El scope global del modelo ya aísla por sede activa; el filtro
        // opcional permite a usuarios matriz limitar a una sede concreta.
        $resolver = app(CampusContextResolver::class);
        $campusFilter = $resolver->seesAll() ? ($request->integer('campus_id') ?: null) : null;

        $procedures = ProcedureRequest::query()
            ->with(['student.studentProfile', 'student.admission', 'career', 'campus', 'reviewer'])
            ->ofStatus($status)
            ->ofType($type)
            ->search($search !== '' ? $search : null)
            ->when($campusFilter !== null, static fn ($query) => $query->where('campus_id', $campusFilter))
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->paginate(20)
            ->withQueryString()
            ->through(fn (ProcedureRequest $procedure): array => $this->present($procedure));

        return Inertia::render('admin/procedures/index', [
            'procedures' => $procedures,
            'filters' => [
                'status' => $status,
                'type' => $type,
                'search' => $search !== '' ? $search : null,
                'campus_id' => $campusFilter,
            ],
            'statuses' => ProcedureRequestStatus::resolutionOptions(),
            'all_statuses' => array_map(
                static fn (ProcedureRequestStatus $status): array => [
                    'value' => $status->value,
                    'label' => $status->label(),
                ],
                ProcedureRequestStatus::cases(),
            ),
            'types' => ProcedureRequestType::options(),
            'campuses' => $resolver->seesAll()
                ? Campus::query()->orderBy('code')->get(['id', 'code', 'name'])->map(static fn (Campus $campus): array => [
                    'id' => $campus->id,
                    'label' => $campus->code.' - '.$campus->name,
                ])->values()->all()
                : [],
            'can_manage' => true,
            'stats' => [
                'pending' => ProcedureRequest::query()->where('status', ProcedureRequestStatus::Pendiente->value)->count(),
                'in_process' => ProcedureRequest::query()->where('status', ProcedureRequestStatus::EnProceso->value)->count(),
                'resolved' => ProcedureRequest::query()
                    ->whereIn('status', [
                        ProcedureRequestStatus::Aprobado->value,
                        ProcedureRequestStatus::Entregado->value,
                    ])
                    ->count(),
            ],
        ]);
    }

    /**
     * Resolve a procedure request and optionally issue its official document.
     * Resuelve una solicitud y opcionalmente emite su documento oficial.
     */
    public function update(UpdateProcedureRequestRequest $request, ProcedureRequest $procedure): RedirectResponse
    {
        $this->authorizeManage($request);

        $previousStatus = $procedure->statusEnum();
        $status = ProcedureRequestStatus::from($request->string('status')->toString());
        $notes = trim($request->string('admin_notes')->toString());
        $hasNewDocument = false;

        DB::transaction(function () use ($request, $procedure, $status, $notes, &$hasNewDocument): void {
            $document = $request->file('document');
            $responsePath = $procedure->response_document_path;
            $hasNewDocument = $document !== null;

            if ($document !== null) {
                $student = $procedure->student;
                $extension = strtolower($document->extension() ?: $document->getClientOriginalExtension() ?: 'pdf');
                $fileName = ProcedureRecordStorage::fileName(
                    $student,
                    'constancia-'.$procedure->tracking_code,
                    $extension,
                );

                $responsePath = $this->documents->putFile(
                    ProcedureRecordStorage::constanciasDirectory($student),
                    $document,
                    $fileName,
                );
            }

            $procedure->update([
                'status' => $status->value,
                'admin_notes' => $notes !== '' ? $notes : null,
                'response_document_path' => $responsePath,
                'reviewed_by' => $request->user()?->id,
                'reviewed_at' => now(),
                'completed_at' => $status->isCompleted() ? now() : null,
            ]);
        });

        $procedure->refresh()->load('student');

        $this->audit->log('Trámite estudiantil resuelto por Control de Estudios', [
            'procedure_request_id' => $procedure->id,
            'tracking_code' => $procedure->tracking_code,
            'from_status' => $previousStatus->value,
            'to_status' => $procedure->status,
            'student_id' => $procedure->student_id,
            'reviewed_by' => $request->user()?->id,
            'has_response_document' => $procedure->hasResponseDocument(),
        ]);

        Mail::to($procedure->student->email)->queue(
            new ProcedureRequestStatusChanged($procedure, $previousStatus, $procedure->admin_notes),
        );

        // EN: The database notification feeds the student bell, badges and
        // timeline in real time while the email keeps the official channel.
        // ES: La notificación en base de datos alimenta la campana, las
        // insignias y la línea de tiempo del estudiante en tiempo real.
        if ($previousStatus !== $status || $hasNewDocument) {
            $procedure->student->notify(
                new ProcedureRequestStatusChangedNotification($procedure, $status, $previousStatus),
            );
        }

        // EN: Real-time push so the student's badges/timeline refresh instantly.
        // ES: Empuje en tiempo real para que insignias/línea de tiempo del
        // estudiante se refresquen al instante.
        // EN: Cached badges must reflect the new status right away on both portals.
        // ES: Las insignias cacheadas deben reflejar el nuevo estado de inmediato en ambos portales.
        AdminBadgeService::flush();
        StudentBadgeService::flush();
        StudentPortalRealtimeUpdated::dispatch((int) $procedure->student_id);

        return back()->with(
            'success',
            'El trámite '.$procedure->tracking_code.' quedó '.$procedure->statusLabel().'.',
        );
    }

    /**
     * Secure download of the attachment uploaded by the student.
     * Descarga segura del soporte cargado por el estudiante.
     */
    public function downloadAttachment(Request $request, ProcedureRequest $procedure): StreamedResponse
    {
        $this->authorizeManage($request);

        abort_if($procedure->student_attachment_path === null, 404, 'El trámite no tiene un archivo adjunto.');

        return $this->downloadStored($procedure->student_attachment_path);
    }

    /**
     * Secure download of the official response issued by Control de Estudios.
     * Descarga segura del documento oficial emitido por Control de Estudios.
     */
    public function downloadResponse(Request $request, ProcedureRequest $procedure): StreamedResponse
    {
        $this->authorizeManage($request);

        abort_unless($procedure->hasResponseDocument(), 404, 'El trámite todavía no tiene un documento oficial.');

        return $this->downloadStored((string) $procedure->response_document_path);
    }

    /**
     * Verify the administrative permission.
     * Verifica el permiso administrativo.
     */
    private function authorizeManage(Request $request): void
    {
        abort_unless(
            $request->user()?->can(Permission::AdmissionsManage->value),
            403,
            'No tienes permiso para gestionar los trámites estudiantiles.',
        );
    }

    /**
     * Stream a file from the configured document disks.
     * Sirve un archivo desde los discos de documentos configurados.
     */
    private function downloadStored(string $path): StreamedResponse
    {
        abort_unless($this->documents->exists($path), 404, 'El archivo ya no está disponible.');

        return $this->documents->download($path, basename($path));
    }

    /**
     * Presentation payload for the administrative inbox.
     * Datos de presentación para la bandeja administrativa.
     *
     * @return array<string, mixed>
     */
    private function present(ProcedureRequest $procedure): array
    {
        $student = $procedure->student;
        $profile = $student?->studentProfile;
        $admission = $student?->admission;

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
            'identity_document' => $profile?->identity_document ?? $admission?->formattedIdNumber(),
            'career' => $procedure->career?->name ?? $profile?->career?->name,
            'campus' => $procedure->campus?->name,
            'reviewer' => $procedure->reviewer?->name,
            'requested_at' => $procedure->created_at?->format('d/m/Y h:i A'),
            'reviewed_at' => $procedure->reviewed_at?->format('d/m/Y h:i A'),
            'completed_at' => $procedure->completed_at?->format('d/m/Y h:i A'),
            'has_attachment' => $procedure->student_attachment_path !== null,
            'attachment_url' => $procedure->student_attachment_path !== null
                ? route('admin.procedures.attachment', ['procedure' => $procedure->id])
                : null,
            'response_url' => $procedure->hasResponseDocument()
                ? route('admin.procedures.response', ['procedure' => $procedure->id])
                : null,
            'update_url' => route('admin.procedures.update', ['procedure' => $procedure->id]),
        ];
    }
}
