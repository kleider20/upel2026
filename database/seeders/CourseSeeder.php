<?php

namespace Database\Seeders;

use Database\Seeders\Courses\TrainingCoursesSeeder;
use Database\Seeders\Diplomas\TrainingDiplomasSeeder;
use Database\Seeders\Workshops\TrainingWorkshopsSeeder;
use Illuminate\Database\Seeder;

/**
 * Orchestrates the continuing-education diplomas, courses and workshops.
 *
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
