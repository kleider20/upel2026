<?php

namespace Database\Seeders\States;

use Database\Seeders\Concerns\ManagesVenezuelaGeography;
use Illuminate\Database\Seeder;

/**
 * Siembra la entidad federal Aragua con sus municipalities y parishes (dataset INE).
 */
class AraguaSeeder extends Seeder
{
    use ManagesVenezuelaGeography;

    public function run(): void
    {
        $this->seedFederalEntity(
            codigo: 'ARA',
            nombre: 'Aragua',
            capital: 'Maracay',
            municipalities: [
                [
                    'codigo' => '05-01',
                    'nombre' => 'Bolívar',
                    'parroquias' => [],
                ],
                [
                    'codigo' => '05-02',
                    'nombre' => 'Camatagua',
                    'parroquias' => [
                        [
                            'codigo' => '05-02-01',
                            'nombre' => 'Camatagua',
                        ],
                        [
                            'codigo' => '05-02-02',
                            'nombre' => 'Carmen de Cura',
                        ],
                    ],
                ],
                [
                    'codigo' => '05-03',
                    'nombre' => 'Girardot',
                    'parroquias' => [
                        [
                            'codigo' => '05-03-02',
                            'nombre' => 'Choroní',
                        ],
                        [
                            'codigo' => '05-03-03',
                            'nombre' => 'Las Delicias',
                        ],
                        [
                            'codigo' => '05-03-04',
                            'nombre' => 'Madre María de San José',
                        ],
                        [
                            'codigo' => '05-03-05',
                            'nombre' => 'Joaquín Crespo',
                        ],
                        [
                            'codigo' => '05-03-06',
                            'nombre' => 'Pedro José Ovalles',
                        ],
                        [
                            'codigo' => '05-03-07',
                            'nombre' => 'José Casanova Godoy',
                        ],
                        [
                            'codigo' => '05-03-08',
                            'nombre' => 'Andrés Eloy Blanco',
                        ],
                        [
                            'codigo' => '05-03-09',
                            'nombre' => 'Los Tacariguas',
                        ],
                    ],
                ],
                [
                    'codigo' => '05-04',
                    'nombre' => 'José Ángel Lamas',
                    'parroquias' => [],
                ],
                [
                    'codigo' => '05-05',
                    'nombre' => 'José Félix Ribas',
                    'parroquias' => [
                        [
                            'codigo' => '05-05-01',
                            'nombre' => 'Juan Vicente Bolívar y Ponte',
                        ],
                        [
                            'codigo' => '05-05-02',
                            'nombre' => 'Castor Nieves Ríos',
                        ],
                        [
                            'codigo' => '05-05-03',
                            'nombre' => 'Las Guacamayas',
                        ],
                        [
                            'codigo' => '05-05-04',
                            'nombre' => 'Pao de Zárate',
                        ],
                        [
                            'codigo' => '05-05-05',
                            'nombre' => 'Zuata',
                        ],
                    ],
                ],
                [
                    'codigo' => '05-06',
                    'nombre' => 'José Rafael Revenga',
                    'parroquias' => [],
                ],
                [
                    'codigo' => '05-07',
                    'nombre' => 'Libertador',
                    'parroquias' => [
                        [
                            'codigo' => '05-07-01',
                            'nombre' => 'Libertador',
                        ],
                        [
                            'codigo' => '05-07-02',
                            'nombre' => 'San Martín de Porres',
                        ],
                    ],
                ],
                [
                    'codigo' => '05-08',
                    'nombre' => 'Mario Briceño Iragorry',
                    'parroquias' => [
                        [
                            'codigo' => '05-08-01',
                            'nombre' => 'Mario Briceño Iragorry',
                        ],
                        [
                            'codigo' => '05-08-02',
                            'nombre' => 'Caña de Azúcar',
                        ],
                    ],
                ],
                [
                    'codigo' => '05-09',
                    'nombre' => 'San Casimiro',
                    'parroquias' => [
                        [
                            'codigo' => '05-09-01',
                            'nombre' => 'San Casimiro',
                        ],
                        [
                            'codigo' => '05-09-02',
                            'nombre' => 'Güiripa',
                        ],
                        [
                            'codigo' => '05-09-03',
                            'nombre' => 'Ollas de Caramacate',
                        ],
                        [
                            'codigo' => '05-09-04',
                            'nombre' => 'Valle Morín',
                        ],
                    ],
                ],
                [
                    'codigo' => '05-10',
                    'nombre' => 'San Sebastián',
                    'parroquias' => [],
                ],
                [
                    'codigo' => '05-11',
                    'nombre' => 'Santiago Mariño',
                    'parroquias' => [
                        [
                            'codigo' => '05-11-01',
                            'nombre' => 'Santiago Mariño',
                        ],
                        [
                            'codigo' => '05-11-02',
                            'nombre' => 'Arévalo Aponte',
                        ],
                        [
                            'codigo' => '05-11-03',
                            'nombre' => 'Chuao',
                        ],
                        [
                            'codigo' => '05-11-04',
                            'nombre' => 'Samán de Güere',
                        ],
                        [
                            'codigo' => '05-11-05',
                            'nombre' => 'Alfredo Pacheco Miranda',
                        ],
                    ],
                ],
                [
                    'codigo' => '05-12',
                    'nombre' => 'Santos Michelena',
                    'parroquias' => [
                        [
                            'codigo' => '05-12-01',
                            'nombre' => 'Santos Michelena',
                        ],
                        [
                            'codigo' => '05-12-02',
                            'nombre' => 'Tiara',
                        ],
                    ],
                ],
                [
                    'codigo' => '05-13',
                    'nombre' => 'Sucre',
                    'parroquias' => [
                        [
                            'codigo' => '05-13-01',
                            'nombre' => 'Sucre',
                        ],
                        [
                            'codigo' => '05-13-02',
                            'nombre' => 'Bella Vista',
                        ],
                    ],
                ],
                [
                    'codigo' => '05-14',
                    'nombre' => 'Tovar',
                    'parroquias' => [],
                ],
                [
                    'codigo' => '05-15',
                    'nombre' => 'Urdaneta',
                    'parroquias' => [
                        [
                            'codigo' => '05-15-01',
                            'nombre' => 'Urdaneta',
                        ],
                        [
                            'codigo' => '05-15-02',
                            'nombre' => 'Las Peñitas',
                        ],
                        [
                            'codigo' => '05-15-03',
                            'nombre' => 'San Francisco de Cara',
                        ],
                        [
                            'codigo' => '05-15-04',
                            'nombre' => 'Taguay',
                        ],
                    ],
                ],
                [
                    'codigo' => '05-16',
                    'nombre' => 'Zamora',
                    'parroquias' => [
                        [
                            'codigo' => '05-16-01',
                            'nombre' => 'Zamora',
                        ],
                        [
                            'codigo' => '05-16-02',
                            'nombre' => 'Magdaleno',
                        ],
                        [
                            'codigo' => '05-16-03',
                            'nombre' => 'San Francisco de Asís',
                        ],
                        [
                            'codigo' => '05-16-04',
                            'nombre' => 'Valles de Tucutunemo',
                        ],
                        [
                            'codigo' => '05-16-05',
                            'nombre' => 'Augusto Mijares',
                        ],
                    ],
                ],
                [
                    'codigo' => '05-17',
                    'nombre' => 'Francisco Linares Alcántara',
                    'parroquias' => [
                        [
                            'codigo' => '05-17-01',
                            'nombre' => 'Francisco Linares Alcántara',
                        ],
                        [
                            'codigo' => '05-17-02',
                            'nombre' => 'Francisco de Miranda',
                        ],
                        [
                            'codigo' => '05-17-03',
                            'nombre' => 'Monseñor Feliciano González',
                        ],
                    ],
                ],
                [
                    'codigo' => '05-18',
                    'nombre' => 'Ocumare de La Costa de Oro',
                    'parroquias' => [],
                ],
            ],
        );
    }
}
