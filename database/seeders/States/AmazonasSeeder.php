<?php

namespace Database\Seeders\States;

use Database\Seeders\Concerns\ManagesVenezuelaGeography;
use Illuminate\Database\Seeder;

/**
 * Siembra la entidad federal Amazonas con sus municipalities y parishes (dataset INE).
 */
class AmazonasSeeder extends Seeder
{
    use ManagesVenezuelaGeography;

    public function run(): void
    {
        $this->seedFederalEntity(
            codigo: 'AMA',
            nombre: 'Amazonas',
            capital: 'Puerto Ayacucho',
            municipalities: [
                [
                    'codigo' => '02-01',
                    'nombre' => 'Autónomo Alto Orinoco',
                    'parroquias' => [
                        [
                            'codigo' => '02-01-01',
                            'nombre' => 'Huachamacare',
                        ],
                        [
                            'codigo' => '02-01-02',
                            'nombre' => 'Marawaka',
                        ],
                        [
                            'codigo' => '02-01-03',
                            'nombre' => 'Mavaca',
                        ],
                        [
                            'codigo' => '02-01-04',
                            'nombre' => 'Sierra Parima',
                        ],
                    ],
                ],
                [
                    'codigo' => '02-02',
                    'nombre' => 'Autónomo Atabapo',
                    'parroquias' => [
                        [
                            'codigo' => '02-02-01',
                            'nombre' => 'Ucata',
                        ],
                        [
                            'codigo' => '02-02-02',
                            'nombre' => 'Yapacana',
                        ],
                        [
                            'codigo' => '02-02-03',
                            'nombre' => 'Caname',
                        ],
                    ],
                ],
                [
                    'codigo' => '02-03',
                    'nombre' => 'Autónomo Atures',
                    'parroquias' => [
                        [
                            'codigo' => '02-03-01',
                            'nombre' => 'Fernando Girón Tovar',
                        ],
                        [
                            'codigo' => '02-03-02',
                            'nombre' => 'Luis Alberto Gómez',
                        ],
                        [
                            'codigo' => '02-03-03',
                            'nombre' => 'Parhueña',
                        ],
                        [
                            'codigo' => '02-03-04',
                            'nombre' => 'Platanillal',
                        ],
                    ],
                ],
                [
                    'codigo' => '02-04',
                    'nombre' => 'Autónomo Autana',
                    'parroquias' => [
                        [
                            'codigo' => '02-04-01',
                            'nombre' => 'Samariapo',
                        ],
                        [
                            'codigo' => '02-04-02',
                            'nombre' => 'Sipapo',
                        ],
                        [
                            'codigo' => '02-04-03',
                            'nombre' => 'Munduapo',
                        ],
                        [
                            'codigo' => '02-04-04',
                            'nombre' => 'Guayapo',
                        ],
                    ],
                ],
                [
                    'codigo' => '02-05',
                    'nombre' => 'Autónomo Maroa',
                    'parroquias' => [
                        [
                            'codigo' => '02-05-01',
                            'nombre' => 'Victorino',
                        ],
                        [
                            'codigo' => '02-05-02',
                            'nombre' => 'Comunidad',
                        ],
                    ],
                ],
                [
                    'codigo' => '02-06',
                    'nombre' => 'Autónomo Manapiare',
                    'parroquias' => [
                        [
                            'codigo' => '02-06-01',
                            'nombre' => 'Alto Ventuari',
                        ],
                        [
                            'codigo' => '02-06-02',
                            'nombre' => 'Medio Ventuari',
                        ],
                        [
                            'codigo' => '02-06-03',
                            'nombre' => 'Bajo Ventuari',
                        ],
                    ],
                ],
                [
                    'codigo' => '02-07',
                    'nombre' => 'Autónomo Río Negro',
                    'parroquias' => [
                        [
                            'codigo' => '02-07-01',
                            'nombre' => 'Solano',
                        ],
                        [
                            'codigo' => '02-07-02',
                            'nombre' => 'Casiquiare',
                        ],
                        [
                            'codigo' => '02-07-03',
                            'nombre' => 'Cocuy',
                        ],
                    ],
                ],
            ],
        );
    }
}
