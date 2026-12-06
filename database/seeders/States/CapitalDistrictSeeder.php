<?php

namespace Database\Seeders\States;

use Database\Seeders\Concerns\ManagesVenezuelaGeography;
use Illuminate\Database\Seeder;

/**
 * Siembra la entidad federal Distrito Capital con sus municipalities y parishes (dataset INE).
 */
class CapitalDistrictSeeder extends Seeder
{
    use ManagesVenezuelaGeography;

    public function run(): void
    {
        $this->seedFederalEntity(
            codigo: 'DC',
            nombre: 'Distrito Capital',
            capital: 'Caracas',
            municipalities: [
                [
                    'codigo' => '01-01',
                    'nombre' => 'Bolivariano Libertador',
                    'parroquias' => [
                        [
                            'codigo' => '01-01-01',
                            'nombre' => 'Altagracia',
                        ],
                        [
                            'codigo' => '01-01-02',
                            'nombre' => 'Antímano',
                        ],
                        [
                            'codigo' => '01-01-03',
                            'nombre' => 'Candelaria',
                        ],
                        [
                            'codigo' => '01-01-04',
                            'nombre' => 'Caricuao',
                        ],
                        [
                            'codigo' => '01-01-05',
                            'nombre' => 'Catedral',
                        ],
                        [
                            'codigo' => '01-01-06',
                            'nombre' => 'Coche',
                        ],
                        [
                            'codigo' => '01-01-07',
                            'nombre' => 'El Junquito',
                        ],
                        [
                            'codigo' => '01-01-08',
                            'nombre' => 'El Paraíso',
                        ],
                        [
                            'codigo' => '01-01-09',
                            'nombre' => 'El Recreo',
                        ],
                        [
                            'codigo' => '01-01-10',
                            'nombre' => 'El Valle',
                        ],
                        [
                            'codigo' => '01-01-11',
                            'nombre' => 'La Pastora',
                        ],
                        [
                            'codigo' => '01-01-12',
                            'nombre' => 'La Vega',
                        ],
                        [
                            'codigo' => '01-01-13',
                            'nombre' => 'Macarao',
                        ],
                        [
                            'codigo' => '01-01-14',
                            'nombre' => 'San Agustín',
                        ],
                        [
                            'codigo' => '01-01-15',
                            'nombre' => 'San Bernardino',
                        ],
                        [
                            'codigo' => '01-01-16',
                            'nombre' => 'San José',
                        ],
                        [
                            'codigo' => '01-01-17',
                            'nombre' => 'San Juan',
                        ],
                        [
                            'codigo' => '01-01-18',
                            'nombre' => 'San Pedro',
                        ],
                        [
                            'codigo' => '01-01-19',
                            'nombre' => 'Santa Rosalía',
                        ],
                        [
                            'codigo' => '01-01-20',
                            'nombre' => 'Santa Teresa',
                        ],
                        [
                            'codigo' => '01-01-21',
                            'nombre' => 'Sucre',
                        ],
                        [
                            'codigo' => '01-01-22',
                            'nombre' => '23 de Enero',
                        ],
                    ],
                ],
            ],
        );
    }
}
