<?php

namespace Database\Seeders\Concerns;

use App\Models\Program;

/**
 * Creates or updates academic programs, courses and workshops in the catalog.
 *
 * Crea o actualiza programas académicos, cursos y talleres en el catálogo.
 */
trait ManagesPrograms
{
    use ResolvesDemoCampus;

    /**
     * Creates or updates the given programs as active.
     *
     * Crea o actualiza los programas indicados como activos.
     *
     * Demo programs are assigned to La Guaira (LG-01) unless the payload
     * already defines a campus.
     *
     * Los programas de demostración se asignan a La Guaira (LG-01) salvo que
     * el arreglo ya defina una sede.
     *
     * @param  array<int, array{name: string, type: string, description: string, duration: string, modality: string}>  $programs
     */
    protected function seedPrograms(array $programs): void
    {
        $campusId = $this->demoCampusId();

        foreach ($programs as $program) {
            Program::query()->updateOrCreate(
                ['name' => $program['name']],
                [
                    ...$program,
                    'campus_id' => $program['campus_id'] ?? $campusId,
                    'is_active' => true,
                ],
            );
        }
    }
}
