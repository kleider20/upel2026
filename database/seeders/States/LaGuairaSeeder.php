<?php

namespace Database\Seeders\States;

use Database\Seeders\Concerns\ManagesVenezuelaGeography;
use Illuminate\Database\Seeder;

/**
 * Siembra la entidad federal La Guaira con sus municipalities y parishes (dataset INE).
 */
class LaGuairaSeeder extends Seeder
{
    use ManagesVenezuelaGeography;

    public function run(): void
    {
        $this->seedFederalEntity(
            codigo: 'LG',
            nombre: 'La Guaira',
            capital: 'La Guaira',
            municipalities: [
                [
                    'codigo' => '24-01',
                    'nombre' => 'Vargas',
                    'parroquias' => [
                        [
                            'codigo' => '24-01-01',
                            'nombre' => 'Caraballeda',
                        ],
                        [
                            'codigo' => '24-01-02',
                            'nombre' => 'Carayaca',
                        ],
                        [
                            'codigo' => '24-01-03',
                            'nombre' => 'Caruao',
                        ],
                        [
                            'codigo' => '24-01-04',
                            'nombre' => 'Catia La Mar',
                        ],
                        [
                            'codigo' => '24-01-05',
                            'nombre' => 'El Junko',
                        ],
                        [
                            'codigo' => '24-01-06',
                            'nombre' => 'La Guaira',
                        ],
                        [
                            'codigo' => '24-01-07',
                            'nombre' => 'Macuto',
                        ],
                        [
                            'codigo' => '24-01-08',
                            'nombre' => 'Maiquetía',
                        ],
                        [
                            'codigo' => '24-01-09',
                            'nombre' => 'Naiguatá',
                        ],
                        [
                            'codigo' => '24-01-10',
                            'nombre' => 'Urimare',
                        ],
                        [
                            'codigo' => '24-01-11',
                            'nombre' => 'Carlos Soublette',
                        ],
                    ],
                ],
            ],
        );
    }
}
