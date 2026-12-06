<?php

namespace Database\Seeders;

use Database\Seeders\Curricula\GeographyHistoryCurriculumSeeder;
use Database\Seeders\Curricula\LanguageLiteratureCurriculumSeeder;
use Database\Seeders\Curricula\PrimaryEducationCurriculumSeeder;
use Database\Seeders\Curricula\SpecialEducationCurriculumSeeder;
use Illuminate\Database\Seeder;

/**
 * Orchestrates official undergraduate curriculum seeders.
 * Orquesta la carga de los p?nsums oficiales de pregrado.
 */
class CurriculaSeeder extends Seeder
{
    public function run(): void
    {
        $this->call([
            PrimaryEducationCurriculumSeeder::class,
            SpecialEducationCurriculumSeeder::class,
            LanguageLiteratureCurriculumSeeder::class,
            GeographyHistoryCurriculumSeeder::class,
        ]);
    }
}
