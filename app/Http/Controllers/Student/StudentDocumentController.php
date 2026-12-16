<?php

namespace App\Http\Controllers\Student;

use App\Enums\AdmissionDocumentStatus;
use App\Enums\AdmissionDocumentType;
use App\Events\CampusPortalRealtimeUpdated;
use App\Http\Controllers\Controller;
use App\Http\Requests\StoreAdmissionDocumentRequest;
use App\Models\Admission;
use App\Models\AdmissionDocument;
use App\Services\AdminBadgeService;
use App\Services\AuditLogger;
use App\Services\OperationalDocumentStorage;
use App\Support\AdmissionRecordStorage;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpFoundation\StreamedResponse;

class StudentDocumentController extends Controller
{
    public function __construct(
        private readonly OperationalDocumentStorage $documents,
        private readonly AuditLogger $audit,
    ) {}

    /**
     * Carga o reemplaza un documento del expediente del estudiante autenticado.
     *
     * Los documentos se guardan en la ruta canónica del expediente estudiantil
     * y cada reemplazo queda pendiente de revisión por Control de Estudios.
     */
    public function store(StoreAdmissionDocumentRequest $request): RedirectResponse
    {
        $admission = $this->admission($request);

        $type = AdmissionDocumentType::from($request->string('type')->toString());
        abort_unless($type->isUploadableByApplicant(), 422, 'Este tipo de documento no puede cargarse desde el portal estudiantil.');

        $existing = AdmissionDocument::withTrashed()
            ->where('admission_id', $admission->id)
            ->where('type', $type->value)
            ->first();

        if ($existing !== null && ! $existing->trashed() && $existing->status === AdmissionDocumentStatus::Validado->value) {
            return back()->withErrors([
                'document' => 'Este documento ya fue validado por Control de Estudios. Si necesitas actualizarlo, solicita la reapertura de revisión.',
            ]);
        }

        $file = $request->file('document');
        abort_if($file === null, 422, 'No se recibió ningún archivo.');

        $extension = strtolower((string) ($file->getClientOriginalExtension() ?: $file->extension() ?: 'pdf'));
        $fileName = AdmissionRecordStorage::studentFileName($admission, $type->value, $extension);
        $directory = AdmissionRecordStorage::studentExpedienteDirectory($admission);
        $path = $this->documents->putFile($directory, $file, $fileName);
        $oldPath = $existing?->path;

        $document = DB::transaction(function () use ($admission, $type, $file, $path, $existing, $request, $fileName): AdmissionDocument {
            $document = $existing ?? new AdmissionDocument([
                'admission_id' => $admission->id,
                'type' => $type->value,
            ]);

            if ($document->exists && method_exists($document, 'trashed') && $document->trashed()) {
                $document->restore();
            }

            $document->fill([
                'admission_id' => $admission->id,
                'type' => $type->value,
                'status' => AdmissionDocumentStatus::Pendiente->value,
                'original_name' => $fileName,
                'path' => $path,
                'mime_type' => $file->getClientMimeType(),
                'size' => (int) $file->getSize(),
                'notes' => null,
                'reviewed_by' => null,
                'reviewed_at' => null,
                'review_requested_at' => now(),
                'trash_original_path' => null,
            ]);
            $document->deleted_at = null;
            $document->save();

            $admission->statusHistories()->create([
                'from_status' => $admission->status,
                'to_status' => $admission->status,
                'note' => $existing !== null
                    ? 'Actualizaste tu '.$type->label().' y solicitaste una nueva revisión.'
                    : 'Cargaste tu '.$type->label().' y solicitaste su revisión.',
                'changed_by' => $request->user()?->id,
            ]);

            $this->audit->log(
                'El estudiante cargó/actualizó un documento de su expediente.',
                [
                    'action' => 'subio_documento_estudiante',
                    'user_id' => $request->user()?->id,
                    'admission_id' => $admission->id,
                    'document_id' => $document->id,
                    'type' => $type->value,
                    'path' => $path,
                    'replaced' => $existing !== null,
                ],
            );

            return $document;
        });

        if (is_string($oldPath) && $oldPath !== '' && $oldPath !== $document->path) {
            $this->documents->delete($oldPath);
        }

        // EN: Real-time push so campus admins see the new pending document badge.
        // ES: Empuje en tiempo real para que los admins de la sede vean la
        // insignia del nuevo documento pendiente.
        // EN: New pending document; refresh the cached admin badges.
        // ES: Nuevo documento pendiente; refresca las insignias administrativas cacheadas.
        AdminBadgeService::flush();
        if ($admission->campus_id !== null) {
            CampusPortalRealtimeUpdated::dispatch((int) $admission->campus_id);
        }

        return back()->with('success', $type->label().' cargado correctamente. Queda pendiente de revisión por Control de Estudios.');
    }

    /**
     * Muestra un documento del expediente propio en el navegador.
     */
    public function preview(Request $request, AdmissionDocument $document): StreamedResponse
    {
        $this->authorizeOwnership($request, $document);

        abort_unless($document->isPreviewable(), 404);

        abort_unless($this->documents->exists($document->path), 404, 'El archivo ya no está disponible.');

        return $this->documents->response($document->path, $document->original_name, [
            'Cache-Control' => 'private, max-age=600',
        ]);
    }

    /**
     * Descarga un documento del expediente propio.
     */
    public function download(Request $request, AdmissionDocument $document): StreamedResponse
    {
        $this->authorizeOwnership($request, $document);

        abort_unless($this->documents->exists($document->path), 404, 'El archivo ya no está disponible.');

        return $this->documents->download($document->path, $document->original_name);
    }

    /**
     * Solicitud de admisión vinculada al estudiante autenticado.
     */
    private function admission(Request $request): Admission
    {
        $admission = Admission::query()
            ->where('converted_user_id', $request->user()?->id)
            ->latest()
            ->first();

        abort_if($admission === null, 404, 'No tienes una solicitud de admisión vinculada.');

        return $admission;
    }

    /**
     * Impide que un estudiante acceda a documentos de otro expediente.
     */
    private function authorizeOwnership(Request $request, AdmissionDocument $document): void
    {
        $document->loadMissing('admission');

        abort_unless(
            $document->admission?->converted_user_id === $request->user()?->id,
            404,
        );
    }
}
