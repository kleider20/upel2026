<?php

namespace Database\Seeders\States;

use Database\Seeders\Concerns\ManagesVenezuelaGeography;
use Illuminate\Database\Seeder;

/**
 * Siembra la entidad federal Cojedes con sus municipalities y parishes (dataset INE).
 */
class CojedesSeeder extends Seeder
{
    use ManagesVenezuelaGeography;

    public function run(): void
    {
        $this->seedFederalEntity(
            codigo: 'COJ',
            nombre: 'Cojedes',
            capital: 'San Carlos',
            municipalities: [
                [
                    'codigo' => '09-01',
                    'nombre' => 'Anzoátegui',
                    'parroquias' => [
                        [
                            'codigo' => '09-01-01',
                            'nombre' => 'Cojedes',
                        ],
                        [
                            'codigo' => '09-01-02',
                            'nombre' => 'Juan de Mata Suárez',
                        ],
                    ],
                ],
                [
                    'codigo' => '09-02',
                    'nombre' => 'Tinaquillo',
                    'parroquias' => [
                        [
                            'codigo' => '09-02-01',
                            'nombre' => 'Tinaquillo',
                        ],
                    ],
                ],
                [
                    'codigo' => '09-03',
                    'nombre' => 'Girardot',
                    'parroquias' => [
                        [
                            'codigo' => '09-03-01',
                            'nombre' => 'El Baúl',
                        ],
                        [
                            'codigo' => '09-03-02',
                            'nombre' => 'Sucre',
                        ],
                    ],
                ],
                [
                    'codigo' => '09-04',
                    'nombre' => 'Lima Blanco',
                    'parroquias' => [
                        [
                            'codigo' => '09-04-01',
                            'nombre' => 'Macapo',
                        ],
                        [
                            'codigo' => '09-04-02',
                            'nombre' => 'La Aguadita',
                        ],
                    ],
                ],
                [
                    'codigo' => '09-05',
                    'nombre' => 'Pao de San Juan Bautista',
                    'parroquias' => [
                        [
                            'codigo' => '09-05-01',
                            'nombre' => 'El Pao',
                        ],
                    ],
                ],
                [
                    'codigo' => '09-06',
                    'nombre' => 'Ricaurte',
                    'parroquias' => [
                        [
                            'codigo' => '09-06-01',
                            'nombre' => 'Libertad de Cojedes',
                        ],
                        [
                            'codigo' => '09-06-02',
                            'nombre' => 'El Amparo',
                        ],
                    ],
                ],
                [
                    'codigo' => '09-07',
                    'nombre' => 'Rómulo Gallegos',
                    'parroquias' => [
                        [
                            'codigo' => '09-07-01',
                            'nombre' => 'Rómulo Gallegos',
                        ],
                    ],
                ],
                [
                    'codigo' => '09-08',
                    'nombre' => 'Ezequiel Zamora',
                    'parroquias' => [
                        [
                            'codigo' => '09-08-01',
                            'nombre' => 'San Carlos de Austria',
                        ],
                        [
                            'codigo' => '09-08-02',
                            'nombre' => 'Juan Ángel Bravo',
                        ],
                        [
                            'codigo' => '09-08-03',
                            'nombre' => 'Manuel Manrique',
                        ],
                    ],
                ],
                [
                    'codigo' => '09-09',
                    'nombre' => 'Tinaco',
                    'parroquias' => [
                        [
                            'codigo' => '09-09-01',
                            'nombre' => 'G/J José Laurencio Silva',
                        ],
                    ],
                ],
            ],
        );
    }
}
