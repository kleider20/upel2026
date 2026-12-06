<?php

namespace Database\Seeders\States;

use Database\Seeders\Concerns\ManagesVenezuelaGeography;
use Illuminate\Database\Seeder;

/**
 * Siembra la entidad federal Dependencias Federales con sus municipalities y parishes (dataset INE).
 */
class FederalDependenciesSeeder extends Seeder
{
    use ManagesVenezuelaGeography;

    public function run(): void
    {
        $this->seedFederalEntity(
            codigo: 'DPF',
            nombre: 'Dependencias Federales',
            capital: '',
            municipalities: [],
        );
    }
}
