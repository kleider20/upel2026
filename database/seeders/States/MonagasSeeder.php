<?php

namespace Database\Seeders\States;

use Database\Seeders\Concerns\ManagesVenezuelaGeography;
use Illuminate\Database\Seeder;

/**
 * Siembra la entidad federal Monagas con sus municipalities y parishes (dataset INE).
 */
class MonagasSeeder extends Seeder
{
    use ManagesVenezuelaGeography;

    public function run(): void
    {
        $this->seedFederalEntity(
            codigo: 'MON',
            nombre: 'Monagas',
            capital: 'Maturín',
            municipalities: [
                [
                    'codigo' => '16-01',
                    'nombre' => 'Acosta',
                    'parroquias' => [
                        [
                            'codigo' => '16-01-01',
                            'nombre' => 'Acosta',
                        ],
                        [
                            'codigo' => '16-01-02',
                            'nombre' => 'San Francisco',
                        ],
                    ],
                ],
                [
                    'codigo' => '16-02',
                    'nombre' => 'Aguasay',
                    'parroquias' => [],
                ],
                [
                    'codigo' => '16-03',
                    'nombre' => 'Bolívar',
                    'parroquias' => [],
                ],
                [
                    'codigo' => '16-04',
                    'nombre' => 'Caripe',
                    'parroquias' => [
                        [
                            'codigo' => '16-04-01',
                            'nombre' => 'Caripe',
                        ],
                        [
                            'codigo' => '16-04-02',
                            'nombre' => 'El Guácharo',
                        ],
                        [
                            'codigo' => '16-04-03',
                            'nombre' => 'La Guanota',
                        ],
                        [
                            'codigo' => '16-04-04',
                            'nombre' => 'Sabana de Piedra',
                        ],
                        [
                            'codigo' => '16-04-05',
                            'nombre' => 'San Agustín',
                        ],
                        [
                            'codigo' => '16-04-06',
                            'nombre' => 'Teresén',
                        ],
                    ],
                ],
                [
                    'codigo' => '16-05',
                    'nombre' => 'Cedeño',
                    'parroquias' => [
                        [
                            'codigo' => '16-05-01',
                            'nombre' => 'Cedeño',
                        ],
                        [
                            'codigo' => '16-05-02',
                            'nombre' => 'Areo',
                        ],
                        [
                            'codigo' => '16-05-03',
                            'nombre' => 'San Félix',
                        ],
                        [
                            'codigo' => '16-05-04',
                            'nombre' => 'Viento Fresco',
                        ],
                    ],
                ],
                [
                    'codigo' => '16-06',
                    'nombre' => 'Ezequiel Zamora',
                    'parroquias' => [
                        [
                            'codigo' => '16-06-01',
                            'nombre' => 'Ezequiel Zamora',
                        ],
                        [
                            'codigo' => '16-06-02',
                            'nombre' => 'El Tejero',
                        ],
                    ],
                ],
                [
                    'codigo' => '16-07',
                    'nombre' => 'Libertador',
                    'parroquias' => [
                        [
                            'codigo' => '16-07-01',
                            'nombre' => 'Libertador',
                        ],
                        [
                            'codigo' => '16-07-02',
                            'nombre' => 'Chaguaramas',
                        ],
                        [
                            'codigo' => '16-07-03',
                            'nombre' => 'Las Alhuacas',
                        ],
                        [
                            'codigo' => '16-07-04',
                            'nombre' => 'Tabasca',
                        ],
                    ],
                ],
                [
                    'codigo' => '16-08',
                    'nombre' => 'Maturín',
                    'parroquias' => [
                        [
                            'codigo' => '16-08-01',
                            'nombre' => 'Maturín',
                        ],
                        [
                            'codigo' => '16-08-02',
                            'nombre' => 'Alto de los Godos',
                        ],
                        [
                            'codigo' => '16-08-03',
                            'nombre' => 'Boquerón',
                        ],
                        [
                            'codigo' => '16-08-04',
                            'nombre' => 'Las Cocuizas',
                        ],
                        [
                            'codigo' => '16-08-05',
                            'nombre' => 'San Simón',
                        ],
                        [
                            'codigo' => '16-08-06',
                            'nombre' => 'Santa Cruz',
                        ],
                        [
                            'codigo' => '16-08-07',
                            'nombre' => 'El Corozo',
                        ],
                        [
                            'codigo' => '16-08-08',
                            'nombre' => 'El Furrial',
                        ],
                        [
                            'codigo' => '16-08-09',
                            'nombre' => 'Jusepín',
                        ],
                        [
                            'codigo' => '16-08-10',
                            'nombre' => 'La Pica',
                        ],
                        [
                            'codigo' => '16-08-11',
                            'nombre' => 'San Vicente',
                        ],
                    ],
                ],
                [
                    'codigo' => '16-09',
                    'nombre' => 'Piar',
                    'parroquias' => [
                        [
                            'codigo' => '16-09-01',
                            'nombre' => 'Piar',
                        ],
                        [
                            'codigo' => '16-09-02',
                            'nombre' => 'Aparicio',
                        ],
                        [
                            'codigo' => '16-09-03',
                            'nombre' => 'Chaguaramal',
                        ],
                        [
                            'codigo' => '16-09-04',
                            'nombre' => 'El Pinto',
                        ],
                        [
                            'codigo' => '16-09-05',
                            'nombre' => 'Guanaguana',
                        ],
                        [
                            'codigo' => '16-09-06',
                            'nombre' => 'La Toscana',
                        ],
                        [
                            'codigo' => '16-09-07',
                            'nombre' => 'Taguaya',
                        ],
                    ],
                ],
                [
                    'codigo' => '16-10',
                    'nombre' => 'Punceres',
                    'parroquias' => [
                        [
                            'codigo' => '16-10-01',
                            'nombre' => 'Punceres',
                        ],
                        [
                            'codigo' => '16-10-02',
                            'nombre' => 'Cachipo',
                        ],
                    ],
                ],
                [
                    'codigo' => '16-11',
                    'nombre' => 'Santa Bárbara',
                    'parroquias' => [],
                ],
                [
                    'codigo' => '16-12',
                    'nombre' => 'Sotillo',
                    'parroquias' => [
                        [
                            'codigo' => '16-12-01',
                            'nombre' => 'Sotillo',
                        ],
                        [
                            'codigo' => '16-12-02',
                            'nombre' => 'Los Barrancos de Fajardo',
                        ],
                    ],
                ],
                [
                    'codigo' => '16-13',
                    'nombre' => 'Uracoa',
                    'parroquias' => [],
                ],
            ],
        );
    }
}
