<?php

namespace Database\Seeders;

use Database\Seeders\States\AmazonasSeeder;
use Database\Seeders\States\AnzoateguiSeeder;
use Database\Seeders\States\ApureSeeder;
use Database\Seeders\States\AraguaSeeder;
use Database\Seeders\States\BarinasSeeder;
use Database\Seeders\States\BolivarSeeder;
use Database\Seeders\States\CapitalDistrictSeeder;
use Database\Seeders\States\CaraboboSeeder;
use Database\Seeders\States\CojedesSeeder;
use Database\Seeders\States\DeltaAmacuroSeeder;
use Database\Seeders\States\FalconSeeder;
use Database\Seeders\States\FederalDependenciesSeeder;
use Database\Seeders\States\GuaricoSeeder;
use Database\Seeders\States\LaGuairaSeeder;
use Database\Seeders\States\LaraSeeder;
use Database\Seeders\States\MeridaSeeder;
use Database\Seeders\States\MirandaSeeder;
use Database\Seeders\States\MonagasSeeder;
use Database\Seeders\States\NuevaEspartaSeeder;
use Database\Seeders\States\PortuguesaSeeder;
use Database\Seeders\States\SucreSeeder;
use Database\Seeders\States\TachiraSeeder;
use Database\Seeders\States\TrujilloSeeder;
use Database\Seeders\States\YaracuySeeder;
use Database\Seeders\States\ZuliaSeeder;
use Illuminate\Database\Seeder;

/**
 * Orquestador geográfico: siembra las 25 entidades federales de Venezuela.
 *
 * Cada entidad vive en `Database\Seeders\States` y es idempotente.
 */
class StatesSeeder extends Seeder
{
    public function run(): void
    {
        $this->call([
            CapitalDistrictSeeder::class,
            AmazonasSeeder::class,
            AnzoateguiSeeder::class,
            ApureSeeder::class,
            AraguaSeeder::class,
            BarinasSeeder::class,
            BolivarSeeder::class,
            CaraboboSeeder::class,
            CojedesSeeder::class,
            DeltaAmacuroSeeder::class,
            FalconSeeder::class,
            GuaricoSeeder::class,
            LaraSeeder::class,
            MeridaSeeder::class,
            MirandaSeeder::class,
            MonagasSeeder::class,
            NuevaEspartaSeeder::class,
            PortuguesaSeeder::class,
            SucreSeeder::class,
            TachiraSeeder::class,
            TrujilloSeeder::class,
            YaracuySeeder::class,
            ZuliaSeeder::class,
            LaGuairaSeeder::class,
            FederalDependenciesSeeder::class,
        ]);
    }
}
