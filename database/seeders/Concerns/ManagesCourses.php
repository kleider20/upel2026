<?php

namespace Database\Seeders\Concerns;

use App\Models\Course;

/**
 * Creates or updates continuing-education courses, workshops and diplomas (`courses` table).
 *
 * Crea o actualiza cursos, talleres y diplomados de formación continua (tabla `courses`).
 */
trait ManagesCourses
{
    use ResolvesDemoCampus;

    /**
     * Seeds a list of continuing-education offerings preserving their relative order.
     *
     * Siembra una lista de ofertas de formación continua manteniendo su orden relativo.
     *
     * Demo offerings are assigned to La Guaira (LG-01) unless the payload
     * already defines a campus.
     *
     * Las ofertas de demostración se asignan a La Guaira (LG-01) salvo que el
     * arreglo ya defina una sede.
     *
     * @param  array<int, array<string, mixed>>  $courses
     */
    protected function seedCourses(array $courses, int $orderOffset = 0): void
    {
        $campusId = $this->demoCampusId();

        foreach ($courses as $index => $course) {
            Course::query()->updateOrCreate(
                ['name' => $course['name']],
                [
                    ...$course,
                    'campus_id' => $course['campus_id'] ?? $campusId,
                    'created_at' => now()->subMinutes($orderOffset + $index),
                ],
            );
        }
    }
}
