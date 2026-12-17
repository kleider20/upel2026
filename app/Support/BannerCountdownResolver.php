<?php

namespace App\Support;

use App\Models\BannerSlide;
use App\Services\StudentEnrollmentStatusService;
use Carbon\CarbonInterface;

/**
 * EN: Resolves banner countdown dates and dynamic date placeholders from official windows.
 * ES: Resuelve fechas de cuenta regresiva y placeholders dinámicos de fecha desde las ventanas oficiales.
 */
final class BannerCountdownResolver
{
    public function __construct(
        private readonly AdmissionWindow $admissionWindow,
        private readonly StudentEnrollmentStatusService $enrollmentStatus,
    ) {}

    /**
     * EN: Resolve countdown ISO date according to source.
     * ES: Resuelve la fecha ISO de la cuenta regresiva según el origen.
     */
    public function resolveCountdownAt(BannerSlide $slide): ?string
    {
        return match ($slide->countdown_source) {
            BannerSlide::COUNTDOWN_SOURCE_PRE_ENROLLMENT => $this->admissionWindow->opensAt()->toIso8601String(),
            BannerSlide::COUNTDOWN_SOURCE_ENROLLMENT => $this->enrollmentStatus->windowOpensAtIso(),
            default => $slide->countdown_at,
        };
    }

    /**
     * EN: Human-readable pre-enrollment date for placeholders. / ES: Fecha legible de preinscripción para placeholders.
     */
    public function preEnrollmentDateLabel(): string
    {
        return $this->formatDate($this->admissionWindow->opensAt());
    }

    /**
     * EN: Human-readable enrollment date for placeholders. / ES: Fecha legible de inscripción para placeholders.
     */
    public function enrollmentDateLabel(): string
    {
        return $this->formatDate($this->admissionWindow->enrollmentOpensAt());
    }

    /**
     * EN: Replace dynamic date placeholders in text. / ES: Reemplaza placeholders dinámicos de fecha en texto.
     */
    public function replaceDatePlaceholders(?string $text): ?string
    {
        if ($text === null || $text === '') {
            return $text;
        }

        return str_replace(
            ['{{fecha_preinscripcion}}', '{{fecha_inscripcion}}'],
            [$this->preEnrollmentDateLabel(), $this->enrollmentDateLabel()],
            $text,
        );
    }

    /**
     * EN: Payload for admin editor preview/options. / ES: Payload para vista previa/opciones del editor admin.
     *
     * @return array{pre_enrollment_at: string, enrollment_at: string, pre_enrollment_label: string, enrollment_label: string}
     */
    public function editorPayload(): array
    {
        return [
            'pre_enrollment_at' => $this->admissionWindow->opensAt()->toIso8601String(),
            'enrollment_at' => $this->enrollmentStatus->windowOpensAtIso(),
            'pre_enrollment_label' => $this->preEnrollmentDateLabel(),
            'enrollment_label' => $this->enrollmentDateLabel(),
        ];
    }

    private function formatDate(CarbonInterface $date): string
    {
        return $date->copy()->locale('es')->translatedFormat('d \d\e F \d\e Y');
    }
}
