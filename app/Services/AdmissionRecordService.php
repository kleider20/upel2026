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
    public function __construct(
        private readonly AuditLogger $audit,
        private readonly OperationalDocumentStorage $documents,
    ) {}

    /**
     * Storage disk for records.
     * Disco de almacenamiento de expedientes.
     */
    public function disk(): Filesystem
    {
        return Storage::disk($this->documents->defaultDisk());
    }

    /**
     * Handle side effects when an admission is approved.
     * Maneja efectos secundarios cuando una admisión es aprobada.
     */
    public function handleApproved(Admission $admission, ?int $actorId = null): void
    {
        $admission->loadMissing('documents');

        $admissionDir = AdmissionRecordStorage::admissionDirectory($admission);
        $studentDir = AdmissionRecordStorage::studentDirectory($admission);
        $expedienteDir = AdmissionRecordStorage::studentExpedienteDirectory($admission);
        $constanciasDir = AdmissionRecordStorage::studentConstanciasDirectory($admission);

        $this->documents->makeDirectory($expedienteDir);
        $this->documents->makeDirectory($constanciasDir);

        DB::transaction(function () use ($admission, $expedienteDir, $actorId): void {
            foreach ($admission->documents as $document) {
                if ($document->type === AdmissionDocumentType::ConstanciaAdmision->value) {
                    continue;
                }

                $type = AdmissionDocumentType::tryFrom((string) $document->type);
                $docKey = $type?->value ?? (string) $document->type;
                $extension = pathinfo((string) $document->original_name, PATHINFO_EXTENSION) ?: pathinfo((string) $document->path, PATHINFO_EXTENSION) ?: 'bin';
                $fileName = AdmissionRecordStorage::studentFileName($admission, $docKey, $extension);
                $destination = $expedienteDir.'/'.$fileName;

                if ($this->documents->exists((string) $document->path) && $document->path !== $destination) {
                    $this->documents->move((string) $document->path, $destination);
                }

                $document->forceFill([
                    'path' => $destination,
                    'original_name' => $fileName,
                ])->save();
            }

            $this->storeAdmissionCertificate($admission, AdmissionRecordStorage::studentConstanciasDirectory($admission), $actorId);
        });

        // EN: Delete only the applicant's individual admission folder; keep campus parent folder.
        // ES: Elimina solo la subcarpeta individual del aspirante; conserva la carpeta padre de la sede.
        $this->documents->deleteDirectory($admissionDir);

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
        $admissionDir = AdmissionRecordStorage::admissionDirectory($admission);

        // EN: Delete only the individual applicant folder; keep admissions/sede/{campus_id}/ intact.
        // ES: Elimina solo la carpeta individual del aspirante; deja intacta admisiones/sede/{campus_id}/.
        $this->documents->deleteDirectory($admissionDir);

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
        $constanciasDir ??= AdmissionRecordStorage::studentConstanciasDirectory($admission);
        $this->documents->makeDirectory($constanciasDir);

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

        $this->documents->put($path, $pdf);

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
}
