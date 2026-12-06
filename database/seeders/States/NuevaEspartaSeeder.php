<?php

namespace Database\Seeders\States;

use Database\Seeders\Concerns\ManagesVenezuelaGeography;
use Illuminate\Database\Seeder;

/**
 * Siembra la entidad federal Nueva Esparta con sus municipalities y parishes (dataset INE).
 */
class NuevaEspartaSeeder extends Seeder
{
    use ManagesVenezuelaGeography;

    public function run(): void
    {
        $this->seedFederalEntity(
            codigo: 'NUE',
            nombre: 'Nueva Esparta',
            capital: 'La Asunción',
            municipalities: [
                [
                    'codigo' => '17-01',
                    'nombre' => 'Antolín del Campo',
                    'parroquias' => [],
                ],
                [
                    'codigo' => '17-02',
                    'nombre' => 'Arismendi',
                    'parroquias' => [],
                ],
                [
                    'codigo' => '17-03',
                    'nombre' => 'Díaz',
                    'parroquias' => [
                        [
                            'codigo' => '17-03-01',
                            'nombre' => 'Díaz',
                        ],
                        [
                            'codigo' => '17-03-02',
                            'nombre' => 'Zabala',
                        ],
                    ],
                ],
                [
                    'codigo' => '17-04',
                    'nombre' => 'García',
                    'parroquias' => [
                        [
                            'codigo' => '17-04-01',
                            'nombre' => 'García',
                        ],
                        [
                            'codigo' => '17-04-02',
                            'nombre' => 'Francisco Fajardo',
                        ],
                    ],
                ],
                [
                    'codigo' => '17-05',
                    'nombre' => 'Gómez',
                    'parroquias' => [
                        [
                            'codigo' => '17-05-01',
                            'nombre' => 'Gómez',
                        ],
                        [
                            'codigo' => '17-05-02',
                            'nombre' => 'Bolívar',
                        ],
                        [
                            'codigo' => '17-05-03',
                            'nombre' => 'Guevara',
                        ],
                        [
                            'codigo' => '17-05-04',
                            'nombre' => 'Matasiete',
                        ],
                        [
                            'codigo' => '17-05-05',
                            'nombre' => 'Sucre',
                        ],
                    ],
                ],
                [
                    'codigo' => '17-06',
                    'nombre' => 'Maneiro',
                    'parroquias' => [
                        [
                            'codigo' => '17-06-01',
                            'nombre' => 'Maneiro',
                        ],
                        [
                            'codigo' => '17-06-02',
                            'nombre' => 'Aguirre',
                        ],
                    ],
                ],
                [
                    'codigo' => '17-07',
                    'nombre' => 'Marcano',
                    'parroquias' => [
                        [
                            'codigo' => '17-07-01',
                            'nombre' => 'Marcano',
                        ],
                        [
                            'codigo' => '17-07-02',
                            'nombre' => 'Adrián',
                        ],
                    ],
                ],
                [
                    'codigo' => '17-08',
                    'nombre' => 'Mariño',
                    'parroquias' => [],
                ],
                [
                    'codigo' => '17-09',
                    'nombre' => 'Península de Macanao',
                    'parroquias' => [
                        [
                            'codigo' => '17-09-01',
                            'nombre' => 'Península de Macanao',
                        ],
                        [
                            'codigo' => '17-09-02',
                            'nombre' => 'San Francisco',
                        ],
                    ],
                ],
                [
                    'codigo' => '17-10',
                    'nombre' => 'Tubores',
                    'parroquias' => [
                        [
                            'codigo' => '17-10-01',
                            'nombre' => 'Tubores',
                        ],
                        [
                            'codigo' => '17-10-02',
                            'nombre' => 'Los Barales',
                        ],
                    ],
                ],
                [
                    'codigo' => '17-11',
                    'nombre' => 'Villalba',
                    'parroquias' => [
                        [
                            'codigo' => '17-11-01',
                            'nombre' => 'Villalba',
                        ],
                        [
                            'codigo' => '17-11-02',
                            'nombre' => 'Vicente Fuentes',
                        ],
                    ],
                ],
            ],
        );
    }
}
