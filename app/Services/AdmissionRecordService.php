<?php

namespace App\Services;

use App\Enums\AdmissionDocumentStatus;
use App\Enums\AdmissionDocumentType;
use App\Models\Admission;
use App\Models\AdmissionDocument;
use App\Support\AdmissionCertificatePdf;
use App\Support\AdmissionRecordStorage;
use Illuminate\Contracts\Filesystem\Filesystem;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use RuntimeException;

/**
 * Handles admission record lifecycle on disk.
 * Maneja el ciclo de vida del expediente de admisión en disco.
 *
 * EN: Approval moves the individual admission folder into the student record
 * (`expediente/` + `constancias/`) and generates the official admission certificate.
 * Rejection deletes only the applicant's individual folder.
 * ES: La aprobación mueve la carpeta individual de admisión al expediente estudiantil
 * (`expediente/` + `constancias/`) y genera la constancia oficial de admisión.
 * El rechazo elimina solo la carpeta individual del aspirante.
 */
class AdmissionRecordService
{
    public function __construct(private readonly AuditLogger $audit) {}

    /**
     * Storage disk for records.
     * Disco de almacenamiento de expedientes.
     */
    public function disk(): Filesystem
    {
        return Storage::disk((string) config('admissions.documents.disk'));
    }

    /**
     * Handle side effects when an admission is approved.
     * Maneja efectos secundarios cuando una admisión es aprobada.
     */
    public function handleApproved(Admission $admission, ?int $actorId = null): void
    {
        $admission->loadMissing('documents');

        $disk = $this->disk();
        $admissionDir = AdmissionRecordStorage::admissionDirectory($admission);
        $studentDir = AdmissionRecordStorage::studentDirectory($admission);
        $expedienteDir = AdmissionRecordStorage::studentExpedienteDirectory($admission);
        $constanciasDir = AdmissionRecordStorage::studentConstanciasDirectory($admission);

        $disk->makeDirectory($expedienteDir);
        $disk->makeDirectory($constanciasDir);

        DB::transaction(function () use ($admission, $disk, $expedienteDir, $constanciasDir, $actorId): void {
            foreach ($admission->documents as $document) {
                if ($document->type === AdmissionDocumentType::ConstanciaAdmision->value) {
                    continue;
                }

                $type = AdmissionDocumentType::tryFrom((string) $document->type);
                $docKey = $type?->value ?? (string) $document->type;
                $extension = pathinfo((string) $document->original_name, PATHINFO_EXTENSION) ?: pathinfo((string) $document->path, PATHINFO_EXTENSION) ?: 'bin';
                $fileName = AdmissionRecordStorage::studentFileName($admission, $docKey, $extension);
                $destination = $expedienteDir.'/'.$fileName;

                if ($disk->exists((string) $document->path) && $document->path !== $destination) {
                    $disk->makeDirectory(dirname($destination));
                    if (! $disk->move((string) $document->path, $destination)) {
                        // Fallback copy+delete for drivers without move support.
                        // Respaldo copiar+borrar para discos sin soporte de move.
                        $disk->put($destination, $disk->get((string) $document->path));
                        $disk->delete((string) $document->path);
                    }
                }

                $document->forceFill([
                    'path' => $destination,
                    'original_name' => $fileName,
                ])->save();
            }

            $this->storeAdmissionCertificate($admission, $constanciasDir, $actorId);
        });

        // EN: Delete only the applicant's individual admission folder; keep campus parent folder.
        // ES: Elimina solo la subcarpeta individual del aspirante; conserva la carpeta padre de la sede.
        $this->deleteDirectoryIfExists($disk, $admissionDir);

        $this->audit->log('Admission approved and record moved to student folder', [
            'actor_id' => $actorId,
            'admission_id' => $admission->id,
            'admission_folder' => $admissionDir,
            'student_folder' => $studentDir,
        ]);
    }

    /**
     * Handle side effects when an admission is rejected.
     * Maneja efectos secundarios cuando una admisión es rechazada.
     */
    public function handleRejected(Admission $admission, ?int $actorId = null): void
    {
        $disk = $this->disk();
        $admissionDir = AdmissionRecordStorage::admissionDirectory($admission);

        // EN: Delete only the individual applicant folder; keep admissions/sede/{campus_id}/ intact.
        // ES: Elimina solo la carpeta individual del aspirante; deja intacta admisiones/sede/{campus_id}/.
        $this->deleteDirectoryIfExists($disk, $admissionDir);

        $this->audit->log('Rejected admission folder deleted', [
            'actor_id' => $actorId,
            'admission_id' => $admission->id,
            'folder' => $admissionDir,
        ]);
    }

    /**
     * Generate and store the official admission certificate PDF.
     * Genera y guarda el PDF oficial de constancia de admisión.
     */
    public function storeAdmissionCertificate(Admission $admission, ?string $constanciasDir = null, ?int $actorId = null): AdmissionDocument
    {
        $disk = $this->disk();
        $constanciasDir ??= AdmissionRecordStorage::studentConstanciasDirectory($admission);
        $disk->makeDirectory($constanciasDir);

        $fileName = AdmissionRecordStorage::studentFileName($admission, AdmissionDocumentType::ConstanciaAdmision->value, 'pdf');
        $path = $constanciasDir.'/'.$fileName;

        $existing = AdmissionDocument::query()
            ->where('admission_id', $admission->id)
            ->where('type', AdmissionDocumentType::ConstanciaAdmision->value)
            ->first();

        $pdf = AdmissionCertificatePdf::make(
            $admission->loadMissing('career', 'campus.state', 'campus.municipality', 'reviewer'),
            $existing?->created_at ?? now(),
        );

        $disk->put($path, $pdf);

        $document = AdmissionDocument::query()->updateOrCreate(
            [
                'admission_id' => $admission->id,
                'type' => AdmissionDocumentType::ConstanciaAdmision->value,
            ],
            [
                'status' => AdmissionDocumentStatus::Validado->value,
                'original_name' => $fileName,
                'path' => $path,
                'mime_type' => 'application/pdf',
                'size' => strlen($pdf),
                'notes' => 'Constancia generada automáticamente por el sistema al aprobar la admisión.',
                'reviewed_by' => $actorId,
                'reviewed_at' => now(),
            ],
        );

        return $document;
    }

    /**
     * Delete a directory only when it exists.
     * Elimina un directorio solo cuando existe.
     */
    private function deleteDirectoryIfExists(Filesystem $disk, string $directory): void
    {
        if (! $disk->exists($directory)) {
            return;
        }

        if (! $disk->deleteDirectory($directory)) {
            throw new RuntimeException('No se pudo eliminar la carpeta del expediente: '.$directory);
        }
    }
}
