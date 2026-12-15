<?php

namespace App\Enums;

/**
 * Catalog of academic procedures a student can request.
 * Catálogo de trámites académicos que puede solicitar un estudiante.
 */
enum ProcedureRequestType: string
{
    case ConstanciaEstudios = 'constancia_estudios';
    case ConstanciaNotas = 'constancia_notas';
    case SolvenciaAdministrativa = 'solvencia_administrativa';
    case RetiroAsignatura = 'retiro_asignatura';
    case Reincorporacion = 'reincorporacion';
    case CambioEspecialidad = 'cambio_especialidad';
    case CambioNucleo = 'cambio_nucleo';
    case PostulacionGrado = 'postulacion_grado';
    case Otro = 'otro';

    /**
     * Human-readable label for the interface.
     * Etiqueta legible para la interfaz.
     */
    public function label(): string
    {
        return match ($this) {
            self::ConstanciaEstudios => 'Constancia de estudios',
            self::ConstanciaNotas => 'Constancia de notas',
            self::SolvenciaAdministrativa => 'Solvencia administrativa',
            self::RetiroAsignatura => 'Retiro de asignatura',
            self::Reincorporacion => 'Reincorporación',
            self::CambioEspecialidad => 'Cambio de especialidad',
            self::CambioNucleo => 'Cambio de núcleo',
            self::PostulacionGrado => 'Postulación a grado',
            self::Otro => 'Otro trámite',
        };
    }

    /**
     * Whether the procedure usually requires the student to attach evidence.
     * Indica si el trámite normalmente exige que el estudiante adjunte soportes.
     */
    public function suggestsAttachment(): bool
    {
        return in_array($this, [
            self::RetiroAsignatura,
            self::CambioEspecialidad,
            self::CambioNucleo,
            self::PostulacionGrado,
        ], true);
    }

    /**
     * Options for selects and filters.
     * Opciones para selectores y filtros.
     *
     * @return array<int, array{value: string, label: string, suggests_attachment: bool}>
     */
    public static function options(): array
    {
        return array_map(
            static fn (self $type): array => [
                'value' => $type->value,
                'label' => $type->label(),
                'suggests_attachment' => $type->suggestsAttachment(),
            ],
            self::cases(),
        );
    }

    /**
     * Valid values for validation rules.
     * Valores válidos para las reglas de validación.
     *
     * @return array<int, string>
     */
    public static function values(): array
    {
        return array_map(
            static fn (self $type): string => $type->value,
            self::cases(),
        );
    }
}
