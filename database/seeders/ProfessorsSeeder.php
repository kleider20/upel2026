<?php

namespace Database\Seeders;

use Database\Seeders\Professors\AmadaPrimSeeder;
use Database\Seeders\Professors\BenildeFigueroaSeeder;
use Database\Seeders\Professors\ChristianAlviarezSeeder;
use Database\Seeders\Professors\EdiliaDiazSeeder;
use Database\Seeders\Professors\JosePenalozaSeeder;
use Database\Seeders\Professors\LeonardoDiazSeeder;
use Database\Seeders\Professors\MariaDeAbreuSeeder;
use Illuminate\Database\Seeder;

/**
 * Orquesta la carga de los profesores de `database/seeders/Profesores`.
 */
class ProfessorsSeeder extends Seeder
{
    public function run(): void
    {
        $this->call([
            AmadaPrimSeeder::class,
            EdiliaDiazSeeder::class,
            MariaDeAbreuSeeder::class,
            BenildeFigueroaSeeder::class,
            LeonardoDiazSeeder::class,
            JosePenalozaSeeder::class,
            ChristianAlviarezSeeder::class,
        ]);
    }
}
