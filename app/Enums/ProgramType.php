<?php

namespace App\Enums;

/**
 * Academic program type a career belongs to.
 * Tipo de programa académico al que pertenece una carrera.
 *
 * It is printed on the evaluation sheet as "Programa" and allows separating
 * undergraduate, graduate, courses and workshops.
 * Se imprime en la planilla de evaluación como «Programa» y permite separar
 * pregrado, postgrado, cursos y talleres.
 */
enum ProgramType: string
{
    case Pregrado = 'pregrado';
    case Postgrado = 'postgrado';
    case Curso = 'curso';
    case Taller = 'taller';

    /**
     * Human-readable label for the interface.
     * Etiqueta legible para la interfaz.
     */
    public function label(): string
    {
        return match ($this) {
            self::Pregrado => 'Pregrado',
            self::Postgrado => 'Postgrado',
            self::Curso => 'Curso',
            self::Taller => 'Taller',
        };
    }

    /**
     * Human-readable label of a stored value.
     * Etiqueta legible de un valor almacenado.
     */
    public static function labelFor(?string $value): string
    {
        return self::tryFrom((string) $value)?->label() ?? self::Pregrado->label();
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
            static fn (self $case): string => $case->value,
            self::cases(),
        );
    }

    /**
     * Options for forms.
     * Opciones para los formularios.
     *
     * @return array<int, array{value: string, label: string}>
     */
    public static function options(): array
    {
        return array_map(
            static fn (self $case): array => [
                'value' => $case->value,
                'label' => $case->label(),
            ],
            self::cases(),
        );
    }
}
