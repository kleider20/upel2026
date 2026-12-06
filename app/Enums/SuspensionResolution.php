<?php

namespace App\Enums;

/**
 * Academic control decision on a detected suspension.
 * Decisión de control de estudios sobre una suspensión detectada.
 */
enum SuspensionResolution: string
{
    case Pendiente = 'pendiente';
    case Indefinida = 'indefinida';
    case HastaFecha = 'hasta_fecha';
    case Levantada = 'levantada';

    public function label(): string
    {
        return match ($this) {
            self::Pendiente => 'Por revisar',
            self::Indefinida => 'Inactividad indefinida',
            self::HastaFecha => 'Inactividad con fecha de fin',
            self::Levantada => 'Reactivado',
        };
    }

    /**
     * Decisions that keep the student inactive.
     * Decisiones que mantienen al estudiante inactivo.
     *
     * @return array<int, self>
     */
    public static function inactiveCases(): array
    {
        return [self::Pendiente, self::Indefinida, self::HastaFecha];
    }
}
