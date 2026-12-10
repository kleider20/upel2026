<?php

namespace Database\Seeders\Concerns;

use App\Enums\AdmissionDocumentStatus;
use App\Enums\AdmissionDocumentType;
use App\Enums\AdmissionStatus;
use App\Models\Admission;

/**
 * Creates or updates admission applications with their documents and status history.
 *
 * Crea o actualiza solicitudes de admisión con sus documentos e historial de estados.
 */
trait ManagesAdmissions
{
    use GeneratesDummyFiles, ResolvesAcademicEntities;

    /**
     * Seeds a complete application with its documents and status history without creating physical files.
     *
     * Siembra una solicitud completa con sus documentos e historial de estados sin crear archivos físicos.
     *
     * @param  array<string, mixed>  $attributes
     * @param  array<string, AdmissionDocumentStatus>  $documents
     * @param  array<string, string>  $documentNotes
     */
    protected function seedAdmission(
        string $code,
        string $careerCode,
        array $attributes,
        array $documents = [],
        array $documentNotes = [],
        ?int $reviewerId = null,
        bool $persistFiles = false,
    ): Admission {
        // EN: Seeders must never create physical files in storage.
        // ES: Los seeders nunca deben crear archivos físicos en storage.
        $persistFiles = false;
        $admission = Admission::query()->updateOrCreate(
            ['code' => $code],
            [
                'period_year' => (int) config('admissions.period_year'),
                'career_id' => $this->getCareer($careerCode)->id,
                ...$attributes,
            ],
        );

        foreach ($documents as $type => $status) {
            $documentType = AdmissionDocumentType::from($type);
            $reviewed = $status !== AdmissionDocumentStatus::Pendiente;

            $admission->documents()->updateOrCreate(
                ['type' => $documentType->value],
                [
                    ...$this->buildDummyDocument($admission->code, $documentType),
                    'status' => $status->value,
                    'notes' => $documentNotes[$documentType->value] ?? null,
                    'reviewed_by' => $reviewed ? $reviewerId : null,
                    'reviewed_at' => $reviewed ? now() : null,
                ],
            );
        }

        $this->seedAdmissionHistory(
            $admission,
            $admission->status === AdmissionStatus::Recibida->value ? null : $reviewerId,
        );

        return $admission;
    }

    /**
     * Minimal application history: reception and, if applicable, the current status.
     *
     * Historial mínimo de la solicitud: recepción y, si aplica, el estado actual.
     */
    protected function seedAdmissionHistory(Admission $admission, ?int $adminId): void
    {
        if ($admission->statusHistories()->exists()) {
            return;
        }

        $admission->statusHistories()->create([
            'from_status' => null,
            'to_status' => AdmissionStatus::Recibida->value,
            'note' => 'Solicitud recibida desde el formulario público.',
            'changed_by' => null,
        ]);

        if ($admission->status === AdmissionStatus::Recibida->value) {
            return;
        }

        $admission->statusHistories()->create([
            'from_status' => AdmissionStatus::Recibida->value,
            'to_status' => $admission->status,
            'note' => $admission->review_notes ?? 'Solicitud revisada por el equipo de admisión.',
            'changed_by' => $adminId,
        ]);
    }
}
