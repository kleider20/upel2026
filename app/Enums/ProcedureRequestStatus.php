<?php

namespace App\Enums;

/**
 * Lifecycle of a student procedure request.
 * Ciclo de vida de una solicitud de trámite estudiantil.
 */
enum ProcedureRequestStatus: string
{
    case Pendiente = 'pendiente';
    case EnProceso = 'en_proceso';
    case PorFirmaDecano = 'por_firma_decano';
    case Aprobado = 'aprobado';
    case Rechazado = 'rechazado';
    case Entregado = 'entregado';

    /**
     * Human-readable label for the interface.
     * Etiqueta legible para la interfaz.
     */
    public function label(): string
    {
        return match ($this) {
            self::Pendiente => 'Pendiente',
            self::EnProceso => 'En proceso',
            self::PorFirmaDecano => 'Pendiente por firma del Decano',
            self::Aprobado => 'Aprobado',
            self::Rechazado => 'Rechazado',
            self::Entregado => 'Entregado',
        };
    }

    /**
     * Traffic-light tone used by badges and timeline dots.
     * Tono de semáforo usado por insignias y puntos de la línea de tiempo.
     */
    public function tone(): string
    {
        return match ($this) {
            self::Pendiente, self::EnProceso => 'amber',
            self::PorFirmaDecano => 'blue',
            self::Aprobado, self::Entregado => 'green',
            self::Rechazado => 'red',
        };
    }

    /**
     * Verb used in the student timeline and notifications.
     * Verbo usado en la línea de tiempo y las notificaciones del estudiante.
     *
     * EN: "Control de Estudios {verb} tu solicitud ..." keeps one wording for
     * both the recent activity timeline and the in-app notification.
     * ES: «Control de Estudios {verbo} tu solicitud ...» mantiene una sola
     * redacción para la actividad reciente y la notificación interna.
     */
    public function actionVerb(): string
    {
        return match ($this) {
            self::Pendiente => 'actualizó',
            self::EnProceso => 'puso en proceso',
            self::PorFirmaDecano => 'envió a firma del Decano',
            self::Aprobado => 'aprobó',
            self::Rechazado => 'rechazó',
            self::Entregado => 'entregó',
        };
    }

    /**
     * Whether the request reached an outcome that closes the attention cycle.
     * Indica si la solicitud alcanzó un resultado que cierra el ciclo de atención.
     */
    public function isCompleted(): bool
    {
        return in_array($this, [self::Aprobado, self::Entregado], true);
    }

    /**
     * Whether the administration must justify the decision.
     * Indica si la administración debe justificar la decisión.
     */
    public function requiresNotes(): bool
    {
        return $this === self::Rechazado;
    }

    /**
     * Statuses available to Control de Estudios when resolving a request.
     * Estados disponibles para Control de Estudios al resolver una solicitud.
     *
     * @return array<int, array{value: string, label: string}>
     */
    public static function resolutionOptions(): array
    {
        return array_map(
            static fn (self $status): array => [
                'value' => $status->value,
                'label' => $status->label(),
            ],
            [self::EnProceso, self::PorFirmaDecano, self::Rechazado],
        );
    }
}
