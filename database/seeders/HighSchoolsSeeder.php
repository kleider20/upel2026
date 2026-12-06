<?php

namespace Database\Seeders;

use Database\Seeders\HighSchools\HighSchoolSeeder;
use Illuminate\Database\Seeder;

/**
 * Orquesta la creación de los liceos de bachillerato.
 */
class HighSchoolsSeeder extends Seeder
{
    public function run(): void
    {
        $this->call([
            HighSchoolSeeder::class,
        ]);
    }
}
