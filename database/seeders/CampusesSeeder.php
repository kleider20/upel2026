<?php

namespace Database\Seeders;

use Database\Seeders\Campuses\CampusSeeder;
use Illuminate\Database\Seeder;

/**
 * Orchestrates campus seeders.
 * Orquesta los seeders de sedes.
 */
class CampusesSeeder extends Seeder
{
    public function run(): void
    {
        $this->call([
            CampusSeeder::class,
        ]);
    }
}
