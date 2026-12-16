<?php

namespace App\Http\Controllers\Student;

use App\Enums\ProcedureRequestType;
use App\Events\CampusPortalRealtimeUpdated;
use App\Http\Controllers\Controller;
use App\Http\Requests\StoreProcedureRequest;
use App\Models\ProcedureRequest;
use App\Models\User;
use App\Services\AdminBadgeService;
use App\Services\AuditLogger;
use App\Services\OperationalDocumentStorage;
use App\Services\StudentBadgeService;
use App\Support\ProcedureRecordStorage;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

class StudentProcedureController extends Controller
{
    public function __construct(
        private readonly AuditLogger $audit,
        private readonly OperationalDocumentStorage $documents,
    ) {}

    /**
     * Student procedures page with the persisted history.
     * Página de trámites del estudiante con el historial persistido.
     */
    public function index(Request $request): Response
    {
        $student = $request->user();

        // EN: Opening the module clears the "new resolution" badge without
        // touching the notification bell, so each counter keeps its own state.
        // ES: Abrir el módulo limpia la insignia de "resolución nueva" sin tocar
        // la campana, para que cada contador conserve su propio estado.
        ProcedureRequest::query()
            ->where('student_id', $student?->id)
            ->whereNull('student_seen_at')
            ->update(['student_seen_at' => now()]);

        // EN: Seen resolutions changed the badge source data; refresh the cache.
        // ES: Las resoluciones marcadas como vistas cambiaron los datos de la insignia; refresca la caché.
        StudentBadgeService::flush();

        $procedures = ProcedureRequest::query()
            ->where('student_id', $student?->id)
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->get()
            ->map(fn (ProcedureRequest $procedure): array => $this->present($procedure))
            ->values()
            ->all();

        return Inertia::render('student/procedures/index', [
            'procedures' => $procedures,
            'procedure_types' => ProcedureRequestType::options(),
            'store_url' => route('student.procedures.store', absolute: false),
        ]);
    }

    /**
     * Persist a new procedure request and its optional attachment.
     * Persiste una nueva solicitud de trámite y su soporte opcional.
     */
    public function store(StoreProcedureRequest $request): RedirectResponse
    {
        $student = $request->user();
        abort_unless($student instanceof User, 403);

        $validated = $request->validated();
        $file = $request->file('attachment');
        $paymentReceipt = $request->file('payment_receipt');

        $procedure = DB::transaction(function () use ($student, $validated, $file, $paymentReceipt): ProcedureRequest {
            $profile = $student->studentProfile()->first();
            $trackingCode = ProcedureRequest::nextTrackingCode();

            $procedure = ProcedureRequest::query()->create([
                'tracking_code' => $trackingCode,
                'student_id' => $student->id,
                'user_id' => $student->id,
                'campus_id' => $profile?->campus_id ?? $student->campus_id,
                'career_id' => $profile?->career_id,
                'type' => $validated['type'],
                'reason' => $validated['reason'],
                'status' => 'pendiente',
            ]);

            if ($file !== null) {
                $extension = strtolower($file->extension() ?: $file->getClientOriginalExtension() ?: 'pdf');
                $fileName = ProcedureRecordStorage::fileName(
                    $student,
                    'solicitud-'.$trackingCode,
                    $extension,
                );

                $procedure->update([
                    'student_attachment_path' => $this->documents->putFile(
                        ProcedureRecordStorage::requestsDirectory($student),
                        $file,
                        $fileName,
                    ),
                ]);
            }

            if ($paymentReceipt !== null) {
                $extension = strtolower($paymentReceipt->extension() ?: $paymentReceipt->getClientOriginalExtension() ?: 'pdf');
                $fileName = ProcedureRecordStorage::fileName($student, 'pago-'.$trackingCode, $extension);
                $procedure->update([
                    'payment_receipt_path' => $this->documents->putFile(
                        ProcedureRecordStorage::requestsDirectory($student),
                        $paymentReceipt,
                        $fileName,
                    ),
                ]);
            }

            return $procedure;
        });

        $this->audit->log('Solicitud de trámite estudiantil registrada', [
            'procedure_request_id' => $procedure->id,
            'tracking_code' => $procedure->tracking_code,
            'type' => $procedure->type,
            'student_id' => $student->id,
            'has_attachment' => $procedure->student_attachment_path !== null,
            'has_payment_receipt' => $procedure->payment_receipt_path !== null,
            'actor_id' => $student->id,
        ]);

        // EN: New pending procedure; refresh the cached badges on both portals.
        // ES: Nuevo trámite pendiente; refresca las insignias cacheadas en ambos portales.
        AdminBadgeService::flush();
        StudentBadgeService::flush();
        if ($procedure->campus_id !== null) {
            CampusPortalRealtimeUpdated::dispatch((int) $procedure->campus_id);
        }

        return back()->with(
            'success',
            'Solicitud '.$procedure->tracking_code.' registrada. Control de Estudios la atenderá en breve.',
        );
    }

    /**
     * Secure download of the attachment uploaded by the student.
     * Descarga segura del soporte cargado por el estudiante.
     */
    public function downloadAttachment(Request $request, ProcedureRequest $procedure): StreamedResponse
    {
        $this->ensureOwned($request, $procedure);

        abort_if($procedure->student_attachment_path === null, 404, 'El trámite no tiene un archivo adjunto.');

        return $this->downloadStored($procedure->student_attachment_path);
    }

    /**
     * Secure download of the official response issued by Control de Estudios.
     * Descarga segura del documento oficial emitido por Control de Estudios.
     */
    public function downloadResponse(Request $request, ProcedureRequest $procedure): StreamedResponse
    {
        $this->ensureOwned($request, $procedure);

        // EN: Student can download only when the certificate is signed/approved.
        // ES: El estudiante solo puede descargar cuando la constancia está firmada/aprobada.
        abort_unless($procedure->isDownloadableByStudent(), 404, 'La constancia aún no está disponible para descarga.');

        $path = (string) $procedure->response_document_path;
        abort_unless($this->documents->exists($path), 404, 'El archivo ya no está disponible.');

        if ($request->boolean('inline')) {
            return $this->documents->response($path, basename($path), ['Content-Type' => 'application/pdf']);
        }

        return $this->documents->download($path, basename($path));
    }

    /**
     * Ensure the procedure belongs to the authenticated student.
     * Verifica que el trámite pertenezca al estudiante autenticado.
     */
    private function ensureOwned(Request $request, ProcedureRequest $procedure): void
    {
        abort_unless((int) $procedure->student_id === (int) $request->user()?->id, 404);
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
     * Presentation payload for the student interface.
     * Datos de presentación para la interfaz del estudiante.
     *
     * @return array<string, mixed>
     */
    private function present(ProcedureRequest $procedure): array
    {
        $downloadable = $procedure->isDownloadableByStudent();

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
            'requested_at' => $procedure->created_at?->format('d/m/Y h:i A'),
            'reviewed_at' => $procedure->reviewed_at?->format('d/m/Y h:i A'),
            'completed_at' => $procedure->completed_at?->format('d/m/Y h:i A'),
            'has_attachment' => $procedure->student_attachment_path !== null,
            'attachment_url' => $procedure->student_attachment_path !== null
                ? route('student.procedures.attachment', ['procedure' => $procedure->id], false)
                : null,
            'has_payment_receipt' => $procedure->hasPaymentReceipt(),
            'payment_verified_at' => $procedure->payment_verified_at?->format('d/m/Y h:i A'),
            'signed_at' => $procedure->signed_at?->format('d/m/Y h:i A'),
            'verification_code' => $procedure->verification_code,
            'response_url' => $downloadable
                ? route('student.procedures.response', ['procedure' => $procedure->id], false)
                : null,
            'print_url' => $downloadable
                ? route('student.procedures.response', ['procedure' => $procedure->id, 'inline' => 1], false)
                : null,
        ];
    }
}
