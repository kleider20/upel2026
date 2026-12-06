<?php

namespace Database\Seeders\States;

use Database\Seeders\Concerns\ManagesVenezuelaGeography;
use Illuminate\Database\Seeder;

/**
 * Siembra la entidad federal Carabobo con sus municipalities y parishes (dataset INE).
 */
class CaraboboSeeder extends Seeder
{
    use ManagesVenezuelaGeography;

    public function run(): void
    {
        $this->seedFederalEntity(
            codigo: 'CAR',
            nombre: 'Carabobo',
            capital: 'Valencia',
            municipalities: [
                [
                    'codigo' => '08-01',
                    'nombre' => 'Bejuma',
                    'parroquias' => [
                        [
                            'codigo' => '08-01-01',
                            'nombre' => 'Bejuma',
                        ],
                        [
                            'codigo' => '08-01-02',
                            'nombre' => 'Canoabo',
                        ],
                        [
                            'codigo' => '08-01-03',
                            'nombre' => 'Simón Bolívar',
                        ],
                    ],
                ],
                [
                    'codigo' => '08-02',
                    'nombre' => 'Carlos Arvelo',
                    'parroquias' => [
                        [
                            'codigo' => '08-02-01',
                            'nombre' => 'Güigüe',
                        ],
                        [
                            'codigo' => '08-02-02',
                            'nombre' => 'Belén',
                        ],
                        [
                            'codigo' => '08-02-03',
                            'nombre' => 'Tacarigua Central',
                        ],
                    ],
                ],
                [
                    'codigo' => '08-03',
                    'nombre' => 'Diego Ibarra',
                    'parroquias' => [
                        [
                            'codigo' => '08-03-01',
                            'nombre' => 'Aguas Calientes',
                        ],
                        [
                            'codigo' => '08-03-02',
                            'nombre' => 'Mariara',
                        ],
                    ],
                ],
                [
                    'codigo' => '08-04',
                    'nombre' => 'Guacara',
                    'parroquias' => [
                        [
                            'codigo' => '08-04-01',
                            'nombre' => 'Ciudad Alianza',
                        ],
                        [
                            'codigo' => '08-04-02',
                            'nombre' => 'Guacara',
                        ],
                        [
                            'codigo' => '08-04-03',
                            'nombre' => 'Yagua',
                        ],
                    ],
                ],
                [
                    'codigo' => '08-05',
                    'nombre' => 'Juan José Mora',
                    'parroquias' => [
                        [
                            'codigo' => '08-05-01',
                            'nombre' => 'Morón',
                        ],
                        [
                            'codigo' => '08-05-02',
                            'nombre' => 'Urama',
                        ],
                    ],
                ],
                [
                    'codigo' => '08-06',
                    'nombre' => 'Libertador',
                    'parroquias' => [
                        [
                            'codigo' => '08-06-01',
                            'nombre' => 'Tocuyito',
                        ],
                        [
                            'codigo' => '08-06-02',
                            'nombre' => 'Independencia',
                        ],
                    ],
                ],
                [
                    'codigo' => '08-07',
                    'nombre' => 'Los Guayos',
                    'parroquias' => [
                        [
                            'codigo' => '08-07-01',
                            'nombre' => 'Los Guayos',
                        ],
                    ],
                ],
                [
                    'codigo' => '08-08',
                    'nombre' => 'Miranda',
                    'parroquias' => [
                        [
                            'codigo' => '08-08-01',
                            'nombre' => 'Miranda',
                        ],
                    ],
                ],
                [
                    'codigo' => '08-09',
                    'nombre' => 'Montalbán',
                    'parroquias' => [
                        [
                            'codigo' => '08-09-01',
                            'nombre' => 'Montalbán',
                        ],
                    ],
                ],
                [
                    'codigo' => '08-10',
                    'nombre' => 'Naguanagua',
                    'parroquias' => [
                        [
                            'codigo' => '08-10-01',
                            'nombre' => 'Naguanagua',
                        ],
                    ],
                ],
                [
                    'codigo' => '08-11',
                    'nombre' => 'Puerto Cabello',
                    'parroquias' => [
                        [
                            'codigo' => '08-11-01',
                            'nombre' => 'Bartolomé Salom',
                        ],
                        [
                            'codigo' => '08-11-02',
                            'nombre' => 'Democracia',
                        ],
                        [
                            'codigo' => '08-11-03',
                            'nombre' => 'Fraternidad',
                        ],
                        [
                            'codigo' => '08-11-04',
                            'nombre' => 'Goaigoaza',
                        ],
                        [
                            'codigo' => '08-11-05',
                            'nombre' => 'Juan José Flores',
                        ],
                        [
                            'codigo' => '08-11-06',
                            'nombre' => 'Unión',
                        ],
                        [
                            'codigo' => '08-11-07',
                            'nombre' => 'Borburata',
                        ],
                        [
                            'codigo' => '08-11-08',
                            'nombre' => 'Patanemo',
                        ],
                    ],
                ],
                [
                    'codigo' => '08-12',
                    'nombre' => 'San Diego',
                    'parroquias' => [
                        [
                            'codigo' => '08-12-01',
                            'nombre' => 'San Diego',
                        ],
                    ],
                ],
                [
                    'codigo' => '08-13',
                    'nombre' => 'San Joaquín',
                    'parroquias' => [
                        [
                            'codigo' => '08-13-01',
                            'nombre' => 'San Joaquín',
                        ],
                    ],
                ],
                [
                    'codigo' => '08-14',
                    'nombre' => 'Valencia',
                    'parroquias' => [
                        [
                            'codigo' => '08-14-01',
                            'nombre' => 'Candelaria',
                        ],
                        [
                            'codigo' => '08-14-02',
                            'nombre' => 'Catedral',
                        ],
                        [
                            'codigo' => '08-14-03',
                            'nombre' => 'El Socorro',
                        ],
                        [
                            'codigo' => '08-14-04',
                            'nombre' => 'Miguel Peña',
                        ],
                        [
                            'codigo' => '08-14-05',
                            'nombre' => 'Rafael Urdaneta',
                        ],
                        [
                            'codigo' => '08-14-06',
                            'nombre' => 'San Blas',
                        ],
                        [
                            'codigo' => '08-14-07',
                            'nombre' => 'San José',
                        ],
                        [
                            'codigo' => '08-14-08',
                            'nombre' => 'Santa Rosa',
                        ],
                        [
                            'codigo' => '08-14-09',
                            'nombre' => 'Negro Primero',
                        ],
                    ],
                ],
            ],
        );
    }
}
