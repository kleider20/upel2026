<?php

namespace Database\Seeders;

use Database\Seeders\Students\GeographyHistoryStudentsSeeder;
use Database\Seeders\Students\LanguageLiteratureStudentsSeeder;
use Database\Seeders\Students\PrimaryEducationStudentsSeeder;
use Illuminate\Database\Seeder;

/**
 * Orchestrates demo student seeders.
 * Orquesta los seeders de estudiantes de demostraci?n.
 */
class StudentsSeeder extends Seeder
{
    public function run(): void
    {
        $this->call([
            PrimaryEducationStudentsSeeder::class,
            LanguageLiteratureStudentsSeeder::class,
            GeographyHistoryStudentsSeeder::class,
        ]);
    }
}
