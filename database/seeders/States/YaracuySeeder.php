<?php

namespace Database\Seeders\States;

use Database\Seeders\Concerns\ManagesVenezuelaGeography;
use Illuminate\Database\Seeder;

/**
 * Siembra la entidad federal Yaracuy con sus municipalities y parishes (dataset INE).
 */
class YaracuySeeder extends Seeder
{
    use ManagesVenezuelaGeography;

    public function run(): void
    {
        $this->seedFederalEntity(
            codigo: 'YAR',
            nombre: 'Yaracuy',
            capital: 'San Felipe',
            municipalities: [
                [
                    'codigo' => '22-01',
                    'nombre' => 'Arístides Bastidas',
                    'parroquias' => [],
                ],
                [
                    'codigo' => '22-02',
                    'nombre' => 'Bolívar',
                    'parroquias' => [],
                ],
                [
                    'codigo' => '22-03',
                    'nombre' => 'Bruzual',
                    'parroquias' => [
                        [
                            'codigo' => '22-03-01',
                            'nombre' => 'Bruzual',
                        ],
                        [
                            'codigo' => '22-03-02',
                            'nombre' => 'Campo Elías',
                        ],
                    ],
                ],
                [
                    'codigo' => '22-04',
                    'nombre' => 'Cocorote',
                    'parroquias' => [],
                ],
                [
                    'codigo' => '22-05',
                    'nombre' => 'Independencia',
                    'parroquias' => [],
                ],
                [
                    'codigo' => '22-06',
                    'nombre' => 'José Antonio Páez',
                    'parroquias' => [],
                ],
                [
                    'codigo' => '22-07',
                    'nombre' => 'La Trinidad',
                    'parroquias' => [],
                ],
                [
                    'codigo' => '22-08',
                    'nombre' => 'Manuel Monge',
                    'parroquias' => [],
                ],
                [
                    'codigo' => '22-09',
                    'nombre' => 'Nirgua',
                    'parroquias' => [
                        [
                            'codigo' => '22-09-01',
                            'nombre' => 'Nirgua',
                        ],
                        [
                            'codigo' => '22-09-02',
                            'nombre' => 'Salom',
                        ],
                        [
                            'codigo' => '22-09-03',
                            'nombre' => 'Temerla',
                        ],
                    ],
                ],
                [
                    'codigo' => '22-10',
                    'nombre' => 'Peña',
                    'parroquias' => [
                        [
                            'codigo' => '22-10-01',
                            'nombre' => 'Peña',
                        ],
                        [
                            'codigo' => '22-10-02',
                            'nombre' => 'San Andrés',
                        ],
                    ],
                ],
                [
                    'codigo' => '22-11',
                    'nombre' => 'San Felipe',
                    'parroquias' => [
                        [
                            'codigo' => '22-11-01',
                            'nombre' => 'San Felipe',
                        ],
                        [
                            'codigo' => '22-11-02',
                            'nombre' => 'Albarico',
                        ],
                        [
                            'codigo' => '22-11-03',
                            'nombre' => 'San Javier',
                        ],
                    ],
                ],
                [
                    'codigo' => '22-12',
                    'nombre' => 'Sucre',
                    'parroquias' => [],
                ],
                [
                    'codigo' => '22-13',
                    'nombre' => 'Urachiche',
                    'parroquias' => [],
                ],
                [
                    'codigo' => '22-14',
                    'nombre' => 'Veroes',
                    'parroquias' => [
                        [
                            'codigo' => '22-14-01',
                            'nombre' => 'Veroes',
                        ],
                        [
                            'codigo' => '22-14-02',
                            'nombre' => 'El Guayabo',
                        ],
                    ],
                ],
            ],
        );
    }
}
