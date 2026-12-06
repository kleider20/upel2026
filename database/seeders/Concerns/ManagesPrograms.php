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
    /**
     * Creates or updates the given programs as active.
     *
     * Crea o actualiza los programas indicados como activos.
     *
     * @param  array<int, array{name: string, type: string, description: string, duration: string, modality: string}>  $programs
     */
    protected function seedPrograms(array $programs): void
    {
        foreach ($programs as $program) {
            Program::query()->updateOrCreate(
                ['name' => $program['name']],
                [...$program, 'is_active' => true],
            );
        }
    }
}
