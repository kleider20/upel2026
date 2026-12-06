<?php

namespace Database\Seeders\States;

use Database\Seeders\Concerns\ManagesVenezuelaGeography;
use Illuminate\Database\Seeder;

/**
 * Siembra la entidad federal Delta Amacuro con sus municipalities y parishes (dataset INE).
 */
class DeltaAmacuroSeeder extends Seeder
{
    use ManagesVenezuelaGeography;

    public function run(): void
    {
        $this->seedFederalEntity(
            codigo: 'DEL',
            nombre: 'Delta Amacuro',
            capital: 'Tucupita',
            municipalities: [
                [
                    'codigo' => '10-01',
                    'nombre' => 'Antonio Díaz',
                    'parroquias' => [
                        [
                            'codigo' => '10-01-01',
                            'nombre' => 'Curiapo',
                        ],
                        [
                            'codigo' => '10-01-02',
                            'nombre' => 'Almirante Luis Brión',
                        ],
                        [
                            'codigo' => '10-01-03',
                            'nombre' => 'Francisco Aniceto Lugo',
                        ],
                        [
                            'codigo' => '10-01-04',
                            'nombre' => 'Manuel Renaud',
                        ],
                        [
                            'codigo' => '10-01-05',
                            'nombre' => 'Padre Barral',
                        ],
                        [
                            'codigo' => '10-01-06',
                            'nombre' => 'Santos de Abelgas',
                        ],
                    ],
                ],
                [
                    'codigo' => '10-02',
                    'nombre' => 'Casacoima',
                    'parroquias' => [
                        [
                            'codigo' => '10-02-01',
                            'nombre' => 'Imataca',
                        ],
                        [
                            'codigo' => '10-02-02',
                            'nombre' => 'Cinco de Julio',
                        ],
                        [
                            'codigo' => '10-02-03',
                            'nombre' => 'Juan Bautista Arismendi',
                        ],
                        [
                            'codigo' => '10-02-04',
                            'nombre' => 'Manuel Piar',
                        ],
                        [
                            'codigo' => '10-02-05',
                            'nombre' => 'Rómulo Gallegos',
                        ],
                    ],
                ],
                [
                    'codigo' => '10-03',
                    'nombre' => 'Pedernales',
                    'parroquias' => [
                        [
                            'codigo' => '10-03-01',
                            'nombre' => 'Pedernales',
                        ],
                        [
                            'codigo' => '10-03-02',
                            'nombre' => 'Luis Beltrán Prieto',
                        ],
                    ],
                ],
                [
                    'codigo' => '10-04',
                    'nombre' => 'Tucupita',
                    'parroquias' => [
                        [
                            'codigo' => '10-04-01',
                            'nombre' => 'San José',
                        ],
                        [
                            'codigo' => '10-04-02',
                            'nombre' => 'José Vidal Marcano',
                        ],
                        [
                            'codigo' => '10-04-03',
                            'nombre' => 'Juan Millán',
                        ],
                        [
                            'codigo' => '10-04-04',
                            'nombre' => 'Leonardo Ruíz Pineda',
                        ],
                        [
                            'codigo' => '10-04-05',
                            'nombre' => 'Mariscal Antonio José de Sucre',
                        ],
                        [
                            'codigo' => '10-04-06',
                            'nombre' => 'Monseñor Argimiro García',
                        ],
                        [
                            'codigo' => '10-04-07',
                            'nombre' => 'San Rafael',
                        ],
                        [
                            'codigo' => '10-04-08',
                            'nombre' => 'Virgen del Valle',
                        ],
                    ],
                ],
            ],
        );
    }
}
