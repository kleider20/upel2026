<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

/**
 * Orquesta los diplomados, cursos y talleres de formación continua.
 */
class CourseSeeder extends Seeder
{
    public function run(): void
    {
        $this->call([
            TrainingDiplomasSeeder::class,
            TrainingCoursesSeeder::class,
            TrainingWorkshopsSeeder::class,
        ]);
    }
}
