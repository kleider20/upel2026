<?php

namespace App\Support;

/**
 * Elective curricular unit (UNCLE) blocks of the base curriculum.
 *
 * Bloques de unidades curriculares de libre elección (UNCLE) del pensum base.
 *
 * The official curriculum reserves one block for every elective offered in an
 * academic period. The block is a positional placeholder: it keeps the plan's
 * credits and hours and is replaced by the concrete subject when the
 * coordination adds it to the student's schedule.
 *
 * El plan curricular oficial reserva un bloque por cada unidad de libre
 * elección que se ofertará en un período académico. El bloque es un marcador
 * de posición: conserva los créditos y horas del plan y se sustituye por la
 * materia concreta cuando la coordinación la incorpora al horario del
 * estudiante.
 *
 * The 14 generic blocks are shared by the official plans of Primary Education,
 * Geography and History, Special Education and Language and Literature: one in
 * periods I to V, three in VI, one in VII and five in VIII.
 *
 * Los 14 bloques genéricos son comunes a los planes oficiales de Educación
 * Primaria, Geografía e Historia, Educación Especial y Lengua y Literatura:
 * uno en los períodos I a V, tres en el VI, uno en el VII y cinco en el VIII.
 */
final class ElectiveSlotCatalog
{
    /**
     * Carreras que comparten los bloques genéricos del plan oficial.
     *
     * @var array<int, string>
     */
    private const CAREERS = ['EDPRI', 'GEHIS', 'EDESP', 'LENLI'];

    /**
     * Bloques genéricos de libre elección presentes en los cuatro planes.
     *
     * El código es un sufijo; el prefijo se resuelve con el código de la
     * carrera para conservar un identificador único por pensum.
     *
     * @var array<int, array{period: int, component: string, code: string, name: string, credits: int, theory_hours: int, practice_hours: int}>
     */
    private const GENERIC = [
        [
            'period' => 1,
            'component' => 'CFC',
            'code' => 'UNCLE-101',
            'name' => 'Uncle Del Componente De Formación Contextualizada',
            'credits' => 2,
            'theory_hours' => 2,
            'practice_hours' => 4,
        ],
        [
            'period' => 2,
            'component' => 'CFPE',
            'code' => 'UNCLE-201',
            'name' => 'Uncle Del Componente De Formación Profesional Específico',
            'credits' => 2,
            'theory_hours' => 2,
            'practice_hours' => 4,
        ],
        [
            'period' => 3,
            'component' => 'CFC',
            'code' => 'UNCLE-301',
            'name' => 'Uncle Del Componente De Formación Contextualizada',
            'credits' => 2,
            'theory_hours' => 2,
            'practice_hours' => 4,
        ],
        [
            'period' => 4,
            'component' => 'CFPE',
            'code' => 'UNCLE-401',
            'name' => 'Uncle Del Componente De Formación Profesional Específico',
            'credits' => 2,
            'theory_hours' => 2,
            'practice_hours' => 4,
        ],
        [
            'period' => 5,
            'component' => 'CFD',
            'code' => 'UNCLE-501',
            'name' => 'Uncle Del Componente De Formación Docente',
            'credits' => 2,
            'theory_hours' => 2,
            'practice_hours' => 4,
        ],
        [
            'period' => 6,
            'component' => 'CFPE',
            'code' => 'UNCLE-601',
            'name' => 'Uncle Del Componente De Formación Profesional Específico',
            'credits' => 2,
            'theory_hours' => 2,
            'practice_hours' => 4,
        ],
        [
            'period' => 6,
            'component' => 'CFD',
            'code' => 'UNCLE-602',
            'name' => 'Uncle Del Componente De Formación Docente',
            'credits' => 2,
            'theory_hours' => 2,
            'practice_hours' => 4,
        ],
        [
            'period' => 6,
            'component' => 'CFC',
            'code' => 'UNCLE-603',
            'name' => 'Uncle Del Componente De Formación Contextualizada',
            'credits' => 2,
            'theory_hours' => 2,
            'practice_hours' => 4,
        ],
        [
            'period' => 7,
            'component' => 'CFD',
            'code' => 'UNCLE-701',
            'name' => 'Uncle Del Componente De Formación Docente',
            'credits' => 2,
            'theory_hours' => 2,
            'practice_hours' => 4,
        ],
        [
            'period' => 8,
            'component' => 'CFPE',
            'code' => 'UNCLE-801',
            'name' => 'Uncle Del Componente De Formación Profesional Específico',
            'credits' => 3,
            'theory_hours' => 3,
            'practice_hours' => 6,
        ],
        [
            'period' => 8,
            'component' => 'CFD',
            'code' => 'UNCLE-802',
            'name' => 'Uncle Del Componente De Formación Docente',
            'credits' => 3,
            'theory_hours' => 3,
            'practice_hours' => 6,
        ],
        [
            'period' => 8,
            'component' => 'CFC',
            'code' => 'UNCLE-803',
            'name' => 'Uncle Del Componente De Formación Contextualizada',
            'credits' => 3,
            'theory_hours' => 3,
            'practice_hours' => 6,
        ],
        [
            'period' => 8,
            'component' => 'CFC',
            'code' => 'UNCLE-804',
            'name' => 'Uncle Del Componente De Formación Contextualizada',
            'credits' => 3,
            'theory_hours' => 3,
            'practice_hours' => 6,
        ],
        [
            'period' => 8,
            'component' => 'CFC',
            'code' => 'UNCLE-805',
            'name' => 'Uncle Del Componente De Formación Contextualizada',
            'credits' => 3,
            'theory_hours' => 3,
            'practice_hours' => 6,
        ],
    ];

    /**
     * Bloques de libre elección de una carrera.
     *
     * Devuelve los 14 bloques genéricos para los planes oficiales y una lista
     * vacía para cualquier otra carrera.
     *
     * @return array<int, array{period: int, component: string, code: string, name: string, credits: int, theory_hours: int, practice_hours: int}>
     */
    public static function forCareer(string $careerCode): array
    {
        $careerCode = strtoupper(trim($careerCode));

        if (! in_array($careerCode, self::CAREERS, true)) {
            return [];
        }

        return array_map(
            static fn (array $slot): array => [
                ...$slot,
                'code' => sprintf('%s-%s', $careerCode, $slot['code']),
            ],
            self::GENERIC,
        );
    }

    /**
     * Atributos del bloque para la tabla de materias.
     *
     * @param  array{period: int, component: string, code: string, name: string, credits: int, theory_hours: int, practice_hours: int}  $slot
     * @return array<string, mixed>
     */
    public static function attributes(array $slot): array
    {
        return [
            'name' => $slot['name'],
            'period' => $slot['period'],
            'modality' => $slot['component'] === 'CFC' ? 'mixta' : 'presencial',
            'component' => $slot['component'],
            'type' => SubjectCode::ELECTIVE_TYPE,
            'area' => $slot['component'],
            'level' => match (true) {
                $slot['period'] <= 2 => 'FUND',
                $slot['period'] <= 4 => 'INTEG',
                default => 'PROF',
            },
            'credits' => $slot['credits'],
            'theory_hours' => $slot['theory_hours'],
            'practice_hours' => $slot['practice_hours'],
            'prerequisites' => null,
            'is_elective_slot' => true,
            'is_active' => true,
        ];
    }
}
