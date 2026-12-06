<?php

namespace Database\Seeders\States;

use Database\Seeders\Concerns\ManagesVenezuelaGeography;
use Illuminate\Database\Seeder;

/**
 * Siembra la entidad federal Miranda con sus municipalities y parishes (dataset INE).
 */
class MirandaSeeder extends Seeder
{
    use ManagesVenezuelaGeography;

    public function run(): void
    {
        $this->seedFederalEntity(
            codigo: 'MIR',
            nombre: 'Miranda',
            capital: 'Los Teques',
            municipalities: [
                [
                    'codigo' => '15-01',
                    'nombre' => 'Acevedo',
                    'parroquias' => [
                        [
                            'codigo' => '15-01-01',
                            'nombre' => 'Caucagua',
                        ],
                        [
                            'codigo' => '15-01-02',
                            'nombre' => 'Aragüita',
                        ],
                        [
                            'codigo' => '15-01-03',
                            'nombre' => 'Arévalo González',
                        ],
                        [
                            'codigo' => '15-01-04',
                            'nombre' => 'Capaya',
                        ],
                        [
                            'codigo' => '15-01-05',
                            'nombre' => 'El Café',
                        ],
                        [
                            'codigo' => '15-01-06',
                            'nombre' => 'Marizapa',
                        ],
                        [
                            'codigo' => '15-01-07',
                            'nombre' => 'Panaquire',
                        ],
                        [
                            'codigo' => '15-01-08',
                            'nombre' => 'Ribas',
                        ],
                    ],
                ],
                [
                    'codigo' => '15-02',
                    'nombre' => 'Andrés Bello',
                    'parroquias' => [
                        [
                            'codigo' => '15-02-01',
                            'nombre' => 'San José de Barlovento',
                        ],
                        [
                            'codigo' => '15-02-02',
                            'nombre' => 'Cumbo',
                        ],
                    ],
                ],
                [
                    'codigo' => '15-03',
                    'nombre' => 'Baruta',
                    'parroquias' => [
                        [
                            'codigo' => '15-03-01',
                            'nombre' => 'Nuestra Señora del Rosario de Baruta',
                        ],
                        [
                            'codigo' => '15-03-02',
                            'nombre' => 'El Cafetal',
                        ],
                        [
                            'codigo' => '15-03-03',
                            'nombre' => 'Las Minas de Baruta',
                        ],
                    ],
                ],
                [
                    'codigo' => '15-04',
                    'nombre' => 'Brión',
                    'parroquias' => [
                        [
                            'codigo' => '15-04-01',
                            'nombre' => 'Higuerote',
                        ],
                        [
                            'codigo' => '15-04-02',
                            'nombre' => 'Curiepe',
                        ],
                        [
                            'codigo' => '15-04-03',
                            'nombre' => 'Tacarigua',
                        ],
                    ],
                ],
                [
                    'codigo' => '15-05',
                    'nombre' => 'Buroz',
                    'parroquias' => [
                        [
                            'codigo' => '15-05-01',
                            'nombre' => 'Mamporal',
                        ],
                    ],
                ],
                [
                    'codigo' => '15-06',
                    'nombre' => 'Carrizal',
                    'parroquias' => [
                        [
                            'codigo' => '15-06-01',
                            'nombre' => 'Carrizal',
                        ],
                    ],
                ],
                [
                    'codigo' => '15-07',
                    'nombre' => 'Chacao',
                    'parroquias' => [
                        [
                            'codigo' => '15-07-01',
                            'nombre' => 'Chacao',
                        ],
                    ],
                ],
                [
                    'codigo' => '15-08',
                    'nombre' => 'Cristóbal Rojas',
                    'parroquias' => [
                        [
                            'codigo' => '15-08-01',
                            'nombre' => 'Charallave',
                        ],
                        [
                            'codigo' => '15-08-02',
                            'nombre' => 'Las Brisas',
                        ],
                    ],
                ],
                [
                    'codigo' => '15-09',
                    'nombre' => 'El Hatillo',
                    'parroquias' => [
                        [
                            'codigo' => '15-09-01',
                            'nombre' => 'El Hatillo',
                        ],
                    ],
                ],
                [
                    'codigo' => '15-10',
                    'nombre' => 'Bolivariano Guaicaipuro',
                    'parroquias' => [
                        [
                            'codigo' => '15-10-01',
                            'nombre' => 'Los Teques',
                        ],
                        [
                            'codigo' => '15-10-02',
                            'nombre' => 'Altagracia de La Montaña',
                        ],
                        [
                            'codigo' => '15-10-03',
                            'nombre' => 'Cecilio Acosta',
                        ],
                        [
                            'codigo' => '15-10-04',
                            'nombre' => 'El Jarillo',
                        ],
                        [
                            'codigo' => '15-10-05',
                            'nombre' => 'Paracotos',
                        ],
                        [
                            'codigo' => '15-10-06',
                            'nombre' => 'San Pedro',
                        ],
                        [
                            'codigo' => '15-10-07',
                            'nombre' => 'Tácata',
                        ],
                    ],
                ],
                [
                    'codigo' => '15-11',
                    'nombre' => 'Independencia',
                    'parroquias' => [
                        [
                            'codigo' => '15-11-01',
                            'nombre' => 'Santa Teresa del Tuy',
                        ],
                        [
                            'codigo' => '15-11-02',
                            'nombre' => 'El Cartanal',
                        ],
                    ],
                ],
                [
                    'codigo' => '15-12',
                    'nombre' => 'Lander',
                    'parroquias' => [
                        [
                            'codigo' => '15-12-01',
                            'nombre' => 'Ocumare del Tuy',
                        ],
                        [
                            'codigo' => '15-12-02',
                            'nombre' => 'La Democracia',
                        ],
                        [
                            'codigo' => '15-12-03',
                            'nombre' => 'Santa Bárbara',
                        ],
                    ],
                ],
                [
                    'codigo' => '15-13',
                    'nombre' => 'Los Salias',
                    'parroquias' => [
                        [
                            'codigo' => '15-13-01',
                            'nombre' => 'San Antonio de Los Altos',
                        ],
                    ],
                ],
                [
                    'codigo' => '15-14',
                    'nombre' => 'Páez',
                    'parroquias' => [
                        [
                            'codigo' => '15-14-01',
                            'nombre' => 'Río Chico',
                        ],
                        [
                            'codigo' => '15-14-02',
                            'nombre' => 'El Guapo',
                        ],
                        [
                            'codigo' => '15-14-03',
                            'nombre' => 'Tacarigua de La Laguna',
                        ],
                        [
                            'codigo' => '15-14-04',
                            'nombre' => 'Paparo',
                        ],
                        [
                            'codigo' => '15-14-05',
                            'nombre' => 'San Fernando del Guapo',
                        ],
                    ],
                ],
                [
                    'codigo' => '15-15',
                    'nombre' => 'Paz Castillo',
                    'parroquias' => [
                        [
                            'codigo' => '15-15-01',
                            'nombre' => 'Santa Lucía',
                        ],
                    ],
                ],
                [
                    'codigo' => '15-16',
                    'nombre' => 'Pedro Gual',
                    'parroquias' => [
                        [
                            'codigo' => '15-16-01',
                            'nombre' => 'Cúpira',
                        ],
                        [
                            'codigo' => '15-16-02',
                            'nombre' => 'Machurucuto',
                        ],
                    ],
                ],
                [
                    'codigo' => '15-17',
                    'nombre' => 'Plaza',
                    'parroquias' => [
                        [
                            'codigo' => '15-17-01',
                            'nombre' => 'Guarenas',
                        ],
                    ],
                ],
                [
                    'codigo' => '15-18',
                    'nombre' => 'Simón Bolívar',
                    'parroquias' => [
                        [
                            'codigo' => '15-18-01',
                            'nombre' => 'San Francisco de Yare',
                        ],
                        [
                            'codigo' => '15-18-02',
                            'nombre' => 'San Antonio de Yare',
                        ],
                    ],
                ],
                [
                    'codigo' => '15-19',
                    'nombre' => 'Sucre',
                    'parroquias' => [
                        [
                            'codigo' => '15-19-01',
                            'nombre' => 'Petare',
                        ],
                        [
                            'codigo' => '15-19-02',
                            'nombre' => 'Caucagüita',
                        ],
                        [
                            'codigo' => '15-19-03',
                            'nombre' => 'Fila de Mariche',
                        ],
                        [
                            'codigo' => '15-19-04',
                            'nombre' => 'La Dolorita',
                        ],
                        [
                            'codigo' => '15-19-05',
                            'nombre' => 'Leoncio Martínez',
                        ],
                    ],
                ],
                [
                    'codigo' => '15-20',
                    'nombre' => 'Urdaneta',
                    'parroquias' => [
                        [
                            'codigo' => '15-20-01',
                            'nombre' => 'Cúa',
                        ],
                        [
                            'codigo' => '15-20-02',
                            'nombre' => 'Nueva Cúa',
                        ],
                    ],
                ],
                [
                    'codigo' => '15-21',
                    'nombre' => 'Zamora',
                    'parroquias' => [
                        [
                            'codigo' => '15-21-01',
                            'nombre' => 'Guatire',
                        ],
                        [
                            'codigo' => '15-21-02',
                            'nombre' => 'Bolívar',
                        ],
                    ],
                ],
            ],
        );
    }
}
