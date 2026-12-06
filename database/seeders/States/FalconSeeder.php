<?php

namespace Database\Seeders\States;

use Database\Seeders\Concerns\ManagesVenezuelaGeography;
use Illuminate\Database\Seeder;

/**
 * Siembra la entidad federal Falcón con sus municipalities y parishes (dataset INE).
 */
class FalconSeeder extends Seeder
{
    use ManagesVenezuelaGeography;

    public function run(): void
    {
        $this->seedFederalEntity(
            codigo: 'FAL',
            nombre: 'Falcón',
            capital: 'Santa Ana de Coro',
            municipalities: [
                [
                    'codigo' => '11-01',
                    'nombre' => 'Acosta',
                    'parroquias' => [
                        [
                            'codigo' => '11-01-01',
                            'nombre' => 'San Juan de los Cayos',
                        ],
                        [
                            'codigo' => '11-01-02',
                            'nombre' => 'Capadare',
                        ],
                        [
                            'codigo' => '11-01-03',
                            'nombre' => 'La Pastora',
                        ],
                        [
                            'codigo' => '11-01-04',
                            'nombre' => 'Libertador',
                        ],
                    ],
                ],
                [
                    'codigo' => '11-02',
                    'nombre' => 'Bolívar',
                    'parroquias' => [
                        [
                            'codigo' => '11-02-01',
                            'nombre' => 'San Luis',
                        ],
                        [
                            'codigo' => '11-02-02',
                            'nombre' => 'Aracua',
                        ],
                        [
                            'codigo' => '11-02-03',
                            'nombre' => 'La Peña',
                        ],
                    ],
                ],
                [
                    'codigo' => '11-03',
                    'nombre' => 'Buchivacoa',
                    'parroquias' => [
                        [
                            'codigo' => '11-03-01',
                            'nombre' => 'Capatárida',
                        ],
                        [
                            'codigo' => '11-03-02',
                            'nombre' => 'Bariro',
                        ],
                        [
                            'codigo' => '11-03-03',
                            'nombre' => 'Borojó',
                        ],
                        [
                            'codigo' => '11-03-04',
                            'nombre' => 'Guajiro',
                        ],
                        [
                            'codigo' => '11-03-05',
                            'nombre' => 'Seque',
                        ],
                        [
                            'codigo' => '11-03-06',
                            'nombre' => 'Zazárida',
                        ],
                    ],
                ],
                [
                    'codigo' => '11-04',
                    'nombre' => 'Cacique Manaure',
                    'parroquias' => [],
                ],
                [
                    'codigo' => '11-05',
                    'nombre' => 'Carirubana',
                    'parroquias' => [
                        [
                            'codigo' => '11-05-01',
                            'nombre' => 'Carirubana',
                        ],
                        [
                            'codigo' => '11-05-02',
                            'nombre' => 'Norte',
                        ],
                        [
                            'codigo' => '11-05-03',
                            'nombre' => 'Punta Cardón',
                        ],
                        [
                            'codigo' => '11-05-04',
                            'nombre' => 'Santa Ana',
                        ],
                    ],
                ],
                [
                    'codigo' => '11-06',
                    'nombre' => 'Colina',
                    'parroquias' => [
                        [
                            'codigo' => '11-06-01',
                            'nombre' => 'La Vela de Coro',
                        ],
                        [
                            'codigo' => '11-06-02',
                            'nombre' => 'Acurigua',
                        ],
                        [
                            'codigo' => '11-06-03',
                            'nombre' => 'Guaibacoa',
                        ],
                        [
                            'codigo' => '11-06-04',
                            'nombre' => 'Las Calderas',
                        ],
                        [
                            'codigo' => '11-06-05',
                            'nombre' => 'Macoruca',
                        ],
                    ],
                ],
                [
                    'codigo' => '11-07',
                    'nombre' => 'Dabajuro',
                    'parroquias' => [],
                ],
                [
                    'codigo' => '11-08',
                    'nombre' => 'Democracia',
                    'parroquias' => [
                        [
                            'codigo' => '11-08-01',
                            'nombre' => 'Pedregal',
                        ],
                        [
                            'codigo' => '11-08-02',
                            'nombre' => 'Agua Clara',
                        ],
                        [
                            'codigo' => '11-08-03',
                            'nombre' => 'Avaria',
                        ],
                        [
                            'codigo' => '11-08-04',
                            'nombre' => 'Piedra Grande',
                        ],
                        [
                            'codigo' => '11-08-05',
                            'nombre' => 'Purureche',
                        ],
                    ],
                ],
                [
                    'codigo' => '11-09',
                    'nombre' => 'Falcón',
                    'parroquias' => [
                        [
                            'codigo' => '11-09-01',
                            'nombre' => 'Pueblo Nuevo',
                        ],
                        [
                            'codigo' => '11-09-02',
                            'nombre' => 'Adícora',
                        ],
                        [
                            'codigo' => '11-09-03',
                            'nombre' => 'Baraived',
                        ],
                        [
                            'codigo' => '11-09-04',
                            'nombre' => 'Buena Vista',
                        ],
                        [
                            'codigo' => '11-09-05',
                            'nombre' => 'Jadacaquiva',
                        ],
                        [
                            'codigo' => '11-09-06',
                            'nombre' => 'Moruy',
                        ],
                        [
                            'codigo' => '11-09-07',
                            'nombre' => 'Adaure',
                        ],
                        [
                            'codigo' => '11-09-08',
                            'nombre' => 'El Hato',
                        ],
                        [
                            'codigo' => '11-09-09',
                            'nombre' => 'El Vínculo',
                        ],
                    ],
                ],
                [
                    'codigo' => '11-10',
                    'nombre' => 'Federación',
                    'parroquias' => [
                        [
                            'codigo' => '11-10-01',
                            'nombre' => 'Churuguara',
                        ],
                        [
                            'codigo' => '11-10-02',
                            'nombre' => 'Agua Larga',
                        ],
                        [
                            'codigo' => '11-10-03',
                            'nombre' => 'El Paují',
                        ],
                        [
                            'codigo' => '11-10-04',
                            'nombre' => 'Independencia',
                        ],
                        [
                            'codigo' => '11-10-05',
                            'nombre' => 'Mapararí',
                        ],
                    ],
                ],
                [
                    'codigo' => '11-11',
                    'nombre' => 'Jacura',
                    'parroquias' => [
                        [
                            'codigo' => '11-11-01',
                            'nombre' => 'Jacura',
                        ],
                        [
                            'codigo' => '11-11-02',
                            'nombre' => 'Agua Linda',
                        ],
                        [
                            'codigo' => '11-11-03',
                            'nombre' => 'Araurima',
                        ],
                    ],
                ],
                [
                    'codigo' => '11-12',
                    'nombre' => 'Los Taques',
                    'parroquias' => [
                        [
                            'codigo' => '11-12-01',
                            'nombre' => 'Los Taques',
                        ],
                        [
                            'codigo' => '11-12-02',
                            'nombre' => 'Judibana',
                        ],
                    ],
                ],
                [
                    'codigo' => '11-13',
                    'nombre' => 'Mauroa',
                    'parroquias' => [
                        [
                            'codigo' => '11-13-01',
                            'nombre' => 'Mene de Mauroa',
                        ],
                        [
                            'codigo' => '11-13-02',
                            'nombre' => 'Casigua',
                        ],
                        [
                            'codigo' => '11-13-03',
                            'nombre' => 'San Félix',
                        ],
                    ],
                ],
                [
                    'codigo' => '11-14',
                    'nombre' => 'Miranda',
                    'parroquias' => [
                        [
                            'codigo' => '11-14-01',
                            'nombre' => 'San Antonio',
                        ],
                        [
                            'codigo' => '11-14-02',
                            'nombre' => 'San Gabriel',
                        ],
                        [
                            'codigo' => '11-14-03',
                            'nombre' => 'Santa Ana',
                        ],
                        [
                            'codigo' => '11-14-04',
                            'nombre' => 'Guzmán Guillermo',
                        ],
                        [
                            'codigo' => '11-14-05',
                            'nombre' => 'Mitare',
                        ],
                        [
                            'codigo' => '11-14-06',
                            'nombre' => 'Río Seco',
                        ],
                        [
                            'codigo' => '11-14-07',
                            'nombre' => 'Sabaneta',
                        ],
                    ],
                ],
                [
                    'codigo' => '11-15',
                    'nombre' => 'Monseñor Iturriza',
                    'parroquias' => [
                        [
                            'codigo' => '11-15-01',
                            'nombre' => 'Chichiriviche',
                        ],
                        [
                            'codigo' => '11-15-02',
                            'nombre' => 'Boca de Tocuyo',
                        ],
                        [
                            'codigo' => '11-15-03',
                            'nombre' => 'Tocuyo de la Costa',
                        ],
                    ],
                ],
                [
                    'codigo' => '11-16',
                    'nombre' => 'Palmasola',
                    'parroquias' => [],
                ],
                [
                    'codigo' => '11-17',
                    'nombre' => 'Petit',
                    'parroquias' => [
                        [
                            'codigo' => '11-17-01',
                            'nombre' => 'Cabure',
                        ],
                        [
                            'codigo' => '11-17-02',
                            'nombre' => 'Colina',
                        ],
                        [
                            'codigo' => '11-17-03',
                            'nombre' => 'Curimagua',
                        ],
                    ],
                ],
                [
                    'codigo' => '11-18',
                    'nombre' => 'Píritu',
                    'parroquias' => [
                        [
                            'codigo' => '11-18-01',
                            'nombre' => 'Píritu',
                        ],
                        [
                            'codigo' => '11-18-02',
                            'nombre' => 'San José de la Costa',
                        ],
                    ],
                ],
                [
                    'codigo' => '11-19',
                    'nombre' => 'San Francisco',
                    'parroquias' => [],
                ],
                [
                    'codigo' => '11-20',
                    'nombre' => 'Silva',
                    'parroquias' => [
                        [
                            'codigo' => '11-20-01',
                            'nombre' => 'Tucacas',
                        ],
                        [
                            'codigo' => '11-20-02',
                            'nombre' => 'Boca de Aroa',
                        ],
                    ],
                ],
                [
                    'codigo' => '11-21',
                    'nombre' => 'Sucre',
                    'parroquias' => [
                        [
                            'codigo' => '11-21-01',
                            'nombre' => 'Sucre',
                        ],
                        [
                            'codigo' => '11-21-02',
                            'nombre' => 'Pecaya',
                        ],
                    ],
                ],
                [
                    'codigo' => '11-22',
                    'nombre' => 'Tocópero',
                    'parroquias' => [],
                ],
                [
                    'codigo' => '11-23',
                    'nombre' => 'Unión',
                    'parroquias' => [
                        [
                            'codigo' => '11-23-01',
                            'nombre' => 'Santa Cruz de Bucaral',
                        ],
                        [
                            'codigo' => '11-23-02',
                            'nombre' => 'El Charal',
                        ],
                        [
                            'codigo' => '11-23-03',
                            'nombre' => 'Las Vegas del Tuy',
                        ],
                    ],
                ],
                [
                    'codigo' => '11-24',
                    'nombre' => 'Urumaco',
                    'parroquias' => [
                        [
                            'codigo' => '11-24-01',
                            'nombre' => 'Urumaco',
                        ],
                        [
                            'codigo' => '11-24-02',
                            'nombre' => 'Bruzual',
                        ],
                    ],
                ],
                [
                    'codigo' => '11-25',
                    'nombre' => 'Zamora',
                    'parroquias' => [
                        [
                            'codigo' => '11-25-01',
                            'nombre' => 'Puerto Cumarebo',
                        ],
                        [
                            'codigo' => '11-25-02',
                            'nombre' => 'La Ciénaga',
                        ],
                        [
                            'codigo' => '11-25-03',
                            'nombre' => 'La Soledad',
                        ],
                        [
                            'codigo' => '11-25-04',
                            'nombre' => 'Pueblo Cumarebo',
                        ],
                        [
                            'codigo' => '11-25-05',
                            'nombre' => 'Zazárida',
                        ],
                    ],
                ],
            ],
        );
    }
}
