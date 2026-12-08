<?php

use App\Models\Career;
use App\Models\Subject;
use App\Support\CurriculumPdf;
use App\Support\StudentSchedule;
use Database\Seeders\CurriculaSeeder;

test('los pensums oficiales de las cuatro carreras suman 53 unidades y 205 créditos', function (string $careerCode, string $careerName) {
    $career = Career::factory()->create([
        'code' => $careerCode,
        'name' => $careerName,
    ]);

    $this->seed(CurriculaSeeder::class);

    $base = Subject::query()
        ->where('career_id', $career->id)
        ->curriculumBase()
        ->get();

    expect($base)->toHaveCount(53)
        ->and($base->sum('credits'))->toBe(205)
        ->and($base->where('is_elective_slot', true))->toHaveCount(14)
        ->and($base->where('type', '!=', 'UNCLE'))->toHaveCount(39);

    $slotCounts = $base
        ->where('is_elective_slot', true)
        ->groupBy('period')
        ->map->count()
        ->sortKeys()
        ->values()
        ->all();

    expect($slotCounts)->toBe([1, 1, 1, 1, 1, 3, 1, 5]);

    $periodCredits = $base
        ->groupBy('period')
        ->map->sum('credits')
        ->sortKeys()
        ->values()
        ->all();

    expect($periodCredits)->toBe([26, 26, 26, 26, 26, 26, 26, 23]);

    $this->seed(CurriculaSeeder::class);

    expect(
        Subject::query()
            ->where('career_id', $career->id)
            ->curriculumBase()
            ->count(),
    )->toBe(53);
})->with([
    'Educación Primaria' => ['EDPRI', 'Educación Primaria'],
    'Geografía e Historia' => ['GEHIS', 'Geografía e Historia'],
    'Educación Especial' => ['EDESP', 'Educación Especial'],
    'Lengua y Literatura' => ['LENLI', 'Lengua y Literatura'],
]);

test('las prelaciones oficiales de Geografía e Historia y Educación Especial quedan sembradas', function () {
    $gehis = Career::factory()->create([
        'code' => 'GEHIS',
        'name' => 'Geografía e Historia',
    ]);
    $edesp = Career::factory()->create([
        'code' => 'EDESP',
        'name' => 'Educación Especial',
    ]);

    $this->seed(CurriculaSeeder::class);

    $prerequisiteOf = static fn (Career $career, string $subject): ?string => Subject::query()
        ->where('career_id', $career->id)
        ->where('name', $subject)
        ->value('prerequisites');

    expect($prerequisiteOf($gehis, 'Análisis y Organización del Espacio Geográfico'))
        ->toBe('Interpretación de Recursos Cartográficos')
        ->and($prerequisiteOf($gehis, 'Pensamiento Bolivariano'))
        ->toBe('Historia Originaria y Colonial de Venezuela')
        ->and($prerequisiteOf($gehis, 'Ecogeografía de Venezuela'))
        ->toBe('Geografía General')
        ->and($prerequisiteOf($gehis, 'Procesos Históricos del Mundo II'))
        ->toBe('Procesos Históricos del Mundo I')
        ->and($prerequisiteOf($gehis, 'Historia Republicana de Venezuela'))
        ->toBe('Pensamiento Bolivariano')
        ->and($prerequisiteOf($gehis, 'Didáctica de la Geografía y la Historia'))
        ->toBe('Ecogeografía de Venezuela')
        ->and($prerequisiteOf($gehis, 'Procesos Históricos de América y el Caribe'))
        ->toBe('Procesos Históricos del Mundo II')
        ->and($prerequisiteOf($edesp, 'Discapacidad y Diferencia'))
        ->toBe('Legislación de la Educación Especial')
        ->and($prerequisiteOf($edesp, 'Perspectiva de la Situación de Discapacidad'))
        ->toBe('Discapacidad y Diferencia')
        ->and($prerequisiteOf($edesp, 'Neurociencia'))
        ->toBe('Psicología Evolutiva')
        ->and($prerequisiteOf($edesp, 'Adaptaciones Curriculares'))
        ->toBe('Abordaje Pedagógico de la Situación de Discapacidad en la Adolescencia y la Adultez')
        ->and($prerequisiteOf($edesp, 'Visión Socioantropológica de la Discapacidad'))
        ->toBe('Tendencias Actuales y Futuras para la Atención de la Persona en Situación de Discapacidad');

    expect(Subject::query()->where('career_id', $gehis->id)->where('name', 'Didáctica de la Geografía y la Historia')->value('component'))
        ->toBe('CFPE')
        ->and(Subject::query()->where('career_id', $edesp->id)->where('name', 'Neurociencia')->value('component'))
        ->toBe('CFPE');
});

test('el PDF oficial de las cuatro carreras refleja 53 unidades curriculares y 205 créditos', function (string $careerCode, string $careerName) {
    $career = Career::factory()->create([
        'code' => $careerCode,
        'name' => $careerName,
    ]);

    $this->seed(CurriculaSeeder::class);

    $career->load(['subjects' => static fn ($query) => $query
        ->curriculumBase()
        ->orderBy('period')
        ->orderBy('name')]);

    $pensum = $career->subjects
        ->groupBy('period')
        ->sortKeys()
        ->map(static fn ($group, int $period): array => [
            'period' => $period,
            'label' => StudentSchedule::roman($period),
            'credits' => $group->sum('credits'),
            'subjects' => $group
                ->map(static fn (Subject $subject): array => [
                    'code' => $subject->code,
                    'name' => $subject->name,
                    'credits' => $subject->credits,
                    'theory_hours' => $subject->theory_hours,
                    'practice_hours' => $subject->practice_hours,
                    'component' => $subject->component,
                    'type' => $subject->type,
                    'area' => $subject->area,
                    'level' => $subject->level,
                    'is_elective_slot' => $subject->isElectiveSlot(),
                ])
                ->values()
                ->all(),
        ])
        ->values()
        ->all();

    $pdf = CurriculumPdf::make([
        'name' => $career->name,
        'degree' => $career->degree,
        'code' => $career->code,
    ], $pensum);

    expect($pdf)
        ->toContain('(205) Tj ET')
        ->and(substr_count($pdf, '/Type /Page '))->toBe(1);
})->with([
    'Educación Primaria' => ['EDPRI', 'Educación Primaria'],
    'Geografía e Historia' => ['GEHIS', 'Geografía e Historia'],
    'Educación Especial' => ['EDESP', 'Educación Especial'],
    'Lengua y Literatura' => ['LENLI', 'Lengua y Literatura'],
]);
