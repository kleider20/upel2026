<?php

namespace Database\Seeders\States;

use Database\Seeders\Concerns\ManagesVenezuelaGeography;
use Illuminate\Database\Seeder;

/**
 * Siembra la entidad federal Apure con sus municipalities y parishes (dataset INE).
 */
class ApureSeeder extends Seeder
{
    use ManagesVenezuelaGeography;

    public function run(): void
    {
        $this->seedFederalEntity(
            codigo: 'APU',
            nombre: 'Apure',
            capital: 'San Fernando',
            municipalities: [
                [
                    'codigo' => '04-01',
                    'nombre' => 'Achaguas',
                    'parroquias' => [
                        [
                            'codigo' => '04-01-01',
                            'nombre' => 'Urbana',
                        ],
                        [
                            'codigo' => '04-01-02',
                            'nombre' => 'Apurito',
                        ],
                        [
                            'codigo' => '04-01-03',
                            'nombre' => 'El Yagual',
                        ],
                        [
                            'codigo' => '04-01-04',
                            'nombre' => 'Guachara',
                        ],
                        [
                            'codigo' => '04-01-05',
                            'nombre' => 'Mucuritas',
                        ],
                        [
                            'codigo' => '04-01-06',
                            'nombre' => 'Queseras del Medio',
                        ],
                    ],
                ],
                [
                    'codigo' => '04-02',
                    'nombre' => 'Biruaca',
                    'parroquias' => [
                        [
                            'codigo' => '04-02-01',
                            'nombre' => 'Urbana Biruaca',
                        ],
                    ],
                ],
                [
                    'codigo' => '04-03',
                    'nombre' => 'Muñoz',
                    'parroquias' => [
                        [
                            'codigo' => '04-03-01',
                            'nombre' => 'Urbana',
                        ],
                        [
                            'codigo' => '04-03-02',
                            'nombre' => 'Mantecal',
                        ],
                        [
                            'codigo' => '04-03-03',
                            'nombre' => 'Quintero',
                        ],
                        [
                            'codigo' => '04-03-04',
                            'nombre' => 'Rincón Hondo',
                        ],
                        [
                            'codigo' => '04-03-05',
                            'nombre' => 'San Vicente',
                        ],
                    ],
                ],
                [
                    'codigo' => '04-04',
                    'nombre' => 'Páez',
                    'parroquias' => [
                        [
                            'codigo' => '04-04-01',
                            'nombre' => 'Urbana',
                        ],
                        [
                            'codigo' => '04-04-02',
                            'nombre' => 'Aramendi',
                        ],
                        [
                            'codigo' => '04-04-03',
                            'nombre' => 'El Amparo',
                        ],
                        [
                            'codigo' => '04-04-04',
                            'nombre' => 'San Camilo',
                        ],
                        [
                            'codigo' => '04-04-05',
                            'nombre' => 'Urdaneta',
                        ],
                    ],
                ],
                [
                    'codigo' => '04-05',
                    'nombre' => 'Pedro Camejo',
                    'parroquias' => [
                        [
                            'codigo' => '04-05-01',
                            'nombre' => 'San Juan de Payara',
                        ],
                        [
                            'codigo' => '04-05-02',
                            'nombre' => 'Codazzi',
                        ],
                        [
                            'codigo' => '04-05-03',
                            'nombre' => 'Cunaviche',
                        ],
                    ],
                ],
                [
                    'codigo' => '04-06',
                    'nombre' => 'Rómulo Gallegos',
                    'parroquias' => [
                        [
                            'codigo' => '04-06-01',
                            'nombre' => 'Urbana',
                        ],
                        [
                            'codigo' => '04-06-02',
                            'nombre' => 'La Trinidad',
                        ],
                    ],
                ],
                [
                    'codigo' => '04-07',
                    'nombre' => 'San Fernando de Apure',
                    'parroquias' => [
                        [
                            'codigo' => '04-07-01',
                            'nombre' => 'San Fernando',
                        ],
                        [
                            'codigo' => '04-07-02',
                            'nombre' => 'El Recreo',
                        ],
                        [
                            'codigo' => '04-07-03',
                            'nombre' => 'Peñalver',
                        ],
                        [
                            'codigo' => '04-07-04',
                            'nombre' => 'San Rafael de Atamaica',
                        ],
                    ],
                ],
            ],
        );
    }
}
