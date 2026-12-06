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
    /**
     * Seeds a list of continuing-education offerings preserving their relative order.
     *
     * Siembra una lista de ofertas de formación continua manteniendo su orden relativo.
     *
     * @param  array<int, array<string, mixed>>  $courses
     */
    protected function seedCourses(array $courses, int $orderOffset = 0): void
    {
        foreach ($courses as $index => $course) {
            Course::query()->updateOrCreate(
                ['name' => $course['name']],
                [
                    ...$course,
                    'created_at' => now()->subMinutes($orderOffset + $index),
                ],
            );
        }
    }
}
