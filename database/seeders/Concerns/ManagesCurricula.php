<?php

namespace Database\Seeders\Concerns;

use App\Models\Career;
use App\Models\Subject;
use App\Support\ElectiveSlotCatalog;
use App\Support\SubjectCode;
use Illuminate\Database\Seeder;

/**
 * Loads base curricular units, electives (UNCLE) and pensum blocks.
 *
 * Carga las unidades curriculares base, electivas (UNCLE) y bloques de un pensum.
 *
 * @mixin Seeder
 */
trait ManagesCurricula
{
    use ResolvesAcademicEntities;

    /**
     * Seeds a career's complete pensum from its code.
     *
     * Siembra el pensum completo de una carrera a partir de su código.
     *
     * @param  array<int, array<int, mixed>>  $subjects
     * @param  array<int, array{name: string, period: int, component: string, modality: string, credits: int, theory_hours: int, practice_hours: int}>  $electives
     */
    protected function seedCareerPensum(string $careerCode, array $subjects, array $electives = []): void
    {
        $career = $this->getCareerOrNull($careerCode);

        if ($career === null) {
            return;
        }

        $created = 0;
        $updated = 0;

        foreach ($subjects as $index => $subjectData) {
            $subjectData = array_pad($subjectData, 8, null);

            [
                $name,
                $period,
                $component,
                $type,
                $credits,
                $theoryHours,
                $practiceHours,
                $prerequisites,
            ] = $subjectData;

            $subject = Subject::query()->firstOrNew([
                'career_id' => $career->id,
                'name' => $name,
            ]);

            $subject->fill([
                'period' => $period,
                'modality' => match (true) {
                    str_contains($name, 'TIC') => 'online',
                    $component === 'ECU' => 'presencial',
                    $component === 'CFC' => 'mixta',
                    default => 'presencial',
                },
                'component' => $component ?? 'CFPE',
                'type' => $type ?? 'UNCO',
                'area' => $component ?? 'CFPE',
                'level' => match (true) {
                    $period <= 2 => 'FUND',
                    $period <= 4 => 'INTEG',
                    default => 'PROF',
                },
                'credits' => $credits ?? 4,
                'theory_hours' => $theoryHours ?? 4,
                'practice_hours' => $practiceHours ?? 8,
                'prerequisites' => $prerequisites,
                'is_active' => true,
            ]);

            if (! $subject->exists) {
                $subject->code = $this->availableSubjectCode(
                    $career,
                    sprintf('%s-%03d', $career->code, $index + 1),
                );
                $created++;
            } else {
                $updated++;
            }

            $subject->save();
        }

        foreach ($electives as $data) {
            $subject = Subject::query()->firstOrNew([
                'career_id' => $career->id,
                'name' => $data['name'],
            ]);

            $subject->fill([
                'period' => $data['period'],
                'modality' => $data['modality'],
                'component' => $data['component'],
                'type' => SubjectCode::ELECTIVE_TYPE,
                'area' => $data['component'],
                'level' => match (true) {
                    $data['period'] <= 2 => 'FUND',
                    $data['period'] <= 4 => 'INTEG',
                    default => 'PROF',
                },
                'credits' => $data['credits'],
                'theory_hours' => $data['theory_hours'],
                'practice_hours' => $data['practice_hours'],
                'prerequisites' => null,
                'is_active' => true,
            ]);

            if (! $subject->exists) {
                $subject->code = SubjectCode::generate(
                    $data['name'],
                    $data['period'],
                    $data['modality'],
                    SubjectCode::ELECTIVE_TYPE,
                );
                $created++;
            } else {
                $updated++;
            }

            $subject->save();
        }

        // Sync the 14 generic UNCLE blocks of the official plan for every career.
        // Sincroniza los 14 bloques genéricos UNCLE del plan oficial de cada carrera.
        foreach (ElectiveSlotCatalog::forCareer($career->code) as $slot) {
            $subject = Subject::query()->firstOrNew([
                'career_id' => $career->id,
                'code' => $slot['code'],
            ]);

            $subject->fill(ElectiveSlotCatalog::attributes($slot));

            if (! $subject->exists) {
                $created++;
            } else {
                $updated++;
            }

            $subject->save();
        }

        $this->command?->info(
            "Pensum {$career->code}: {$created} materias creadas, {$updated} actualizadas.",
        );
    }

    /**
     * Finds the first free code to avoid collisions when adding new subjects
     * to already-loaded pensums.
     *
     * Busca el primer código libre para evitar colisiones al agregar materias
     * nuevas a pensum ya cargados.
     */
    private function availableSubjectCode(Career $career, string $preferred): string
    {
        $suffix = (int) substr($preferred, strrpos($preferred, '-') + 1);
        $code = $preferred;

        while (
            Subject::query()
                ->where('career_id', $career->id)
                ->where('code', $code)
                ->exists()
        ) {
            $suffix++;
            $code = sprintf('%s-%03d', $career->code, $suffix);
        }

        return $code;
    }
}
