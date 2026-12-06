<?php

namespace Database\Seeders\States;

use Database\Seeders\Concerns\ManagesVenezuelaGeography;
use Illuminate\Database\Seeder;

/**
 * Siembra la entidad federal Táchira con sus municipalities y parishes (dataset INE).
 */
class TachiraSeeder extends Seeder
{
    use ManagesVenezuelaGeography;

    public function run(): void
    {
        $this->seedFederalEntity(
            codigo: 'TAC',
            nombre: 'Táchira',
            capital: 'San Cristóbal',
            municipalities: [
                [
                    'codigo' => '20-01',
                    'nombre' => 'Andrés Bello',
                    'parroquias' => [],
                ],
                [
                    'codigo' => '20-02',
                    'nombre' => 'Antonio Rómulo Costa',
                    'parroquias' => [],
                ],
                [
                    'codigo' => '20-03',
                    'nombre' => 'Ayacucho',
                    'parroquias' => [
                        [
                            'codigo' => '20-03-01',
                            'nombre' => 'Ayacucho',
                        ],
                        [
                            'codigo' => '20-03-02',
                            'nombre' => 'Rivas Berti',
                        ],
                        [
                            'codigo' => '20-03-03',
                            'nombre' => 'San Pedro del Río',
                        ],
                    ],
                ],
                [
                    'codigo' => '20-04',
                    'nombre' => 'Bolívar',
                    'parroquias' => [
                        [
                            'codigo' => '20-04-01',
                            'nombre' => 'Bolívar',
                        ],
                        [
                            'codigo' => '20-04-02',
                            'nombre' => 'Palotal',
                        ],
                        [
                            'codigo' => '20-04-03',
                            'nombre' => 'Juan Vicente Gómez',
                        ],
                        [
                            'codigo' => '20-04-04',
                            'nombre' => 'Isaías Medina Angarita',
                        ],
                    ],
                ],
                [
                    'codigo' => '20-05',
                    'nombre' => 'Cárdenas',
                    'parroquias' => [
                        [
                            'codigo' => '20-05-01',
                            'nombre' => 'Cárdenas',
                        ],
                        [
                            'codigo' => '20-05-02',
                            'nombre' => 'Amenodoro Rangel Lamús',
                        ],
                        [
                            'codigo' => '20-05-03',
                            'nombre' => 'La Florida',
                        ],
                    ],
                ],
                [
                    'codigo' => '20-06',
                    'nombre' => 'Córdoba',
                    'parroquias' => [],
                ],
                [
                    'codigo' => '20-07',
                    'nombre' => 'Fernández Feo',
                    'parroquias' => [
                        [
                            'codigo' => '20-07-01',
                            'nombre' => 'Fernández Feo',
                        ],
                        [
                            'codigo' => '20-07-02',
                            'nombre' => 'Alberto Adriani',
                        ],
                        [
                            'codigo' => '20-07-03',
                            'nombre' => 'Santo Domingo',
                        ],
                    ],
                ],
                [
                    'codigo' => '20-08',
                    'nombre' => 'Francisco de Miranda',
                    'parroquias' => [],
                ],
                [
                    'codigo' => '20-09',
                    'nombre' => 'García de Hevia',
                    'parroquias' => [
                        [
                            'codigo' => '20-09-01',
                            'nombre' => 'García de Hevia',
                        ],
                        [
                            'codigo' => '20-09-02',
                            'nombre' => 'Boca de Grita',
                        ],
                        [
                            'codigo' => '20-09-03',
                            'nombre' => 'José Antonio Páez',
                        ],
                    ],
                ],
                [
                    'codigo' => '20-10',
                    'nombre' => 'Guásimos',
                    'parroquias' => [],
                ],
                [
                    'codigo' => '20-11',
                    'nombre' => 'Independencia',
                    'parroquias' => [
                        [
                            'codigo' => '20-11-01',
                            'nombre' => 'Independencia',
                        ],
                        [
                            'codigo' => '20-11-02',
                            'nombre' => 'Juan Germán Roscio',
                        ],
                        [
                            'codigo' => '20-11-03',
                            'nombre' => 'Román Cárdenas',
                        ],
                    ],
                ],
                [
                    'codigo' => '20-12',
                    'nombre' => 'Jáuregui',
                    'parroquias' => [
                        [
                            'codigo' => '20-12-01',
                            'nombre' => 'Jáuregui',
                        ],
                        [
                            'codigo' => '20-12-02',
                            'nombre' => 'Emilio Constantino Guerrero',
                        ],
                        [
                            'codigo' => '20-12-03',
                            'nombre' => 'Monseñor Miguel Antonio Salas',
                        ],
                    ],
                ],
                [
                    'codigo' => '20-13',
                    'nombre' => 'José María Vargas',
                    'parroquias' => [],
                ],
                [
                    'codigo' => '20-14',
                    'nombre' => 'Junín',
                    'parroquias' => [
                        [
                            'codigo' => '20-14-01',
                            'nombre' => 'Junín',
                        ],
                        [
                            'codigo' => '20-14-02',
                            'nombre' => 'La Petrólea',
                        ],
                        [
                            'codigo' => '20-14-03',
                            'nombre' => 'Quinimarí',
                        ],
                        [
                            'codigo' => '20-14-04',
                            'nombre' => 'Bramón',
                        ],
                    ],
                ],
                [
                    'codigo' => '20-15',
                    'nombre' => 'Libertad',
                    'parroquias' => [
                        [
                            'codigo' => '20-15-01',
                            'nombre' => 'Libertad',
                        ],
                        [
                            'codigo' => '20-15-02',
                            'nombre' => 'Cipriano Castro',
                        ],
                        [
                            'codigo' => '20-15-03',
                            'nombre' => 'Manuel Felipe Rugeles',
                        ],
                    ],
                ],
                [
                    'codigo' => '20-16',
                    'nombre' => 'Libertador',
                    'parroquias' => [
                        [
                            'codigo' => '20-16-01',
                            'nombre' => 'Libertador',
                        ],
                        [
                            'codigo' => '20-16-02',
                            'nombre' => 'Don Emeterio Ochoa',
                        ],
                        [
                            'codigo' => '20-16-03',
                            'nombre' => 'Doradas',
                        ],
                        [
                            'codigo' => '20-16-04',
                            'nombre' => 'San Joaquín de Navay',
                        ],
                    ],
                ],
                [
                    'codigo' => '20-17',
                    'nombre' => 'Lobatera',
                    'parroquias' => [
                        [
                            'codigo' => '20-17-01',
                            'nombre' => 'Lobatera',
                        ],
                        [
                            'codigo' => '20-17-02',
                            'nombre' => 'Constitución',
                        ],
                    ],
                ],
                [
                    'codigo' => '20-18',
                    'nombre' => 'Michelena',
                    'parroquias' => [],
                ],
                [
                    'codigo' => '20-19',
                    'nombre' => 'Panamericano',
                    'parroquias' => [
                        [
                            'codigo' => '20-19-01',
                            'nombre' => 'Panamericano',
                        ],
                        [
                            'codigo' => '20-19-02',
                            'nombre' => 'La Palmita',
                        ],
                    ],
                ],
                [
                    'codigo' => '20-20',
                    'nombre' => 'Pedro María Ureña',
                    'parroquias' => [
                        [
                            'codigo' => '20-20-01',
                            'nombre' => 'Pedro María Ureña',
                        ],
                        [
                            'codigo' => '20-20-02',
                            'nombre' => 'Nueva Arcadia',
                        ],
                    ],
                ],
                [
                    'codigo' => '20-21',
                    'nombre' => 'Rafael Urdaneta',
                    'parroquias' => [],
                ],
                [
                    'codigo' => '20-22',
                    'nombre' => 'Samuel Darío Maldonado',
                    'parroquias' => [
                        [
                            'codigo' => '20-22-01',
                            'nombre' => 'Samuel Darío Maldonado',
                        ],
                        [
                            'codigo' => '20-22-02',
                            'nombre' => 'Boconó',
                        ],
                        [
                            'codigo' => '20-22-03',
                            'nombre' => 'Hernández',
                        ],
                    ],
                ],
                [
                    'codigo' => '20-23',
                    'nombre' => 'San Cristóbal',
                    'parroquias' => [
                        [
                            'codigo' => '20-23-01',
                            'nombre' => 'La Concordia',
                        ],
                        [
                            'codigo' => '20-23-02',
                            'nombre' => 'Pedro María Morantes',
                        ],
                        [
                            'codigo' => '20-23-03',
                            'nombre' => 'San Juan Bautista',
                        ],
                        [
                            'codigo' => '20-23-04',
                            'nombre' => 'San Sebastián',
                        ],
                        [
                            'codigo' => '20-23-05',
                            'nombre' => 'Dr. Francisco Romero Lobo',
                        ],
                    ],
                ],
                [
                    'codigo' => '20-24',
                    'nombre' => 'Seboruco',
                    'parroquias' => [],
                ],
                [
                    'codigo' => '20-25',
                    'nombre' => 'Simón Rodríguez',
                    'parroquias' => [],
                ],
                [
                    'codigo' => '20-26',
                    'nombre' => 'Sucre',
                    'parroquias' => [
                        [
                            'codigo' => '20-26-01',
                            'nombre' => 'Sucre',
                        ],
                        [
                            'codigo' => '20-26-02',
                            'nombre' => 'Eleazar López Contreras',
                        ],
                        [
                            'codigo' => '20-26-03',
                            'nombre' => 'San Pablo',
                        ],
                    ],
                ],
                [
                    'codigo' => '20-27',
                    'nombre' => 'Torbes',
                    'parroquias' => [],
                ],
                [
                    'codigo' => '20-28',
                    'nombre' => 'Uribante',
                    'parroquias' => [
                        [
                            'codigo' => '20-28-01',
                            'nombre' => 'Uribante',
                        ],
                        [
                            'codigo' => '20-28-02',
                            'nombre' => 'Cárdenas',
                        ],
                        [
                            'codigo' => '20-28-03',
                            'nombre' => 'Juan Pablo Peñaloza',
                        ],
                        [
                            'codigo' => '20-28-04',
                            'nombre' => 'Potosí',
                        ],
                    ],
                ],
                [
                    'codigo' => '20-29',
                    'nombre' => 'San Judas Tadeo',
                    'parroquias' => [],
                ],
            ],
        );
    }
}
