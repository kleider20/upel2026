<?php

namespace Database\Seeders\States;

use Database\Seeders\Concerns\ManagesVenezuelaGeography;
use Illuminate\Database\Seeder;

/**
 * Siembra la entidad federal Guárico con sus municipalities y parishes (dataset INE).
 */
class GuaricoSeeder extends Seeder
{
    use ManagesVenezuelaGeography;

    public function run(): void
    {
        $this->seedFederalEntity(
            codigo: 'GUA',
            nombre: 'Guárico',
            capital: 'San Juan de Los Morros',
            municipalities: [
                [
                    'codigo' => '12-01',
                    'nombre' => 'Camaguán',
                    'parroquias' => [
                        [
                            'codigo' => '12-01-01',
                            'nombre' => 'Camaguán',
                        ],
                        [
                            'codigo' => '12-01-02',
                            'nombre' => 'Puerto Miranda',
                        ],
                        [
                            'codigo' => '12-01-03',
                            'nombre' => 'Uverito',
                        ],
                    ],
                ],
                [
                    'codigo' => '12-02',
                    'nombre' => 'Chaguaramas',
                    'parroquias' => [
                        [
                            'codigo' => '12-02-01',
                            'nombre' => 'Chaguaramas',
                        ],
                    ],
                ],
                [
                    'codigo' => '12-03',
                    'nombre' => 'El Socorro',
                    'parroquias' => [
                        [
                            'codigo' => '12-03-01',
                            'nombre' => 'El Socorro',
                        ],
                    ],
                ],
                [
                    'codigo' => '12-04',
                    'nombre' => 'San Gerónimo de Guayabal',
                    'parroquias' => [
                        [
                            'codigo' => '12-04-01',
                            'nombre' => 'San Gerónimo de Guayabal',
                        ],
                        [
                            'codigo' => '12-04-02',
                            'nombre' => 'Cazorla',
                        ],
                    ],
                ],
                [
                    'codigo' => '12-05',
                    'nombre' => 'Leonardo Infante',
                    'parroquias' => [
                        [
                            'codigo' => '12-05-01',
                            'nombre' => 'Capital Valle de La Pascua',
                        ],
                        [
                            'codigo' => '12-05-02',
                            'nombre' => 'Espino',
                        ],
                    ],
                ],
                [
                    'codigo' => '12-06',
                    'nombre' => 'Las Mercedes',
                    'parroquias' => [
                        [
                            'codigo' => '12-06-01',
                            'nombre' => 'Las Mercedes',
                        ],
                        [
                            'codigo' => '12-06-02',
                            'nombre' => 'Cabruta',
                        ],
                        [
                            'codigo' => '12-06-03',
                            'nombre' => 'Santa Rita de Manapire',
                        ],
                    ],
                ],
                [
                    'codigo' => '12-07',
                    'nombre' => 'Julián Mellado',
                    'parroquias' => [
                        [
                            'codigo' => '12-07-01',
                            'nombre' => 'El Sombrero',
                        ],
                        [
                            'codigo' => '12-07-02',
                            'nombre' => 'Sosa',
                        ],
                    ],
                ],
                [
                    'codigo' => '12-08',
                    'nombre' => 'Francisco de Miranda',
                    'parroquias' => [
                        [
                            'codigo' => '12-08-01',
                            'nombre' => 'Calabozo',
                        ],
                        [
                            'codigo' => '12-08-02',
                            'nombre' => 'El Calvario',
                        ],
                        [
                            'codigo' => '12-08-03',
                            'nombre' => 'El Rastro',
                        ],
                        [
                            'codigo' => '12-08-04',
                            'nombre' => 'Guardatinajas',
                        ],
                    ],
                ],
                [
                    'codigo' => '12-09',
                    'nombre' => 'José Tadeo Monagas',
                    'parroquias' => [
                        [
                            'codigo' => '12-09-01',
                            'nombre' => 'Altagracia de Orituco',
                        ],
                        [
                            'codigo' => '12-09-02',
                            'nombre' => 'Lezama',
                        ],
                        [
                            'codigo' => '12-09-03',
                            'nombre' => 'Libertad de Orituco',
                        ],
                        [
                            'codigo' => '12-09-04',
                            'nombre' => 'Paso Real de Macaira',
                        ],
                        [
                            'codigo' => '12-09-05',
                            'nombre' => 'San Francisco de Macaira',
                        ],
                        [
                            'codigo' => '12-09-06',
                            'nombre' => 'San Rafael de Orituco',
                        ],
                        [
                            'codigo' => '12-09-07',
                            'nombre' => 'Soublette',
                        ],
                    ],
                ],
                [
                    'codigo' => '12-10',
                    'nombre' => 'Ortiz',
                    'parroquias' => [
                        [
                            'codigo' => '12-10-01',
                            'nombre' => 'Ortiz',
                        ],
                        [
                            'codigo' => '12-10-02',
                            'nombre' => 'San Francisco de Tiznado',
                        ],
                        [
                            'codigo' => '12-10-03',
                            'nombre' => 'San José de Tiznado',
                        ],
                        [
                            'codigo' => '12-10-04',
                            'nombre' => 'San Lorenzo de Tiznado',
                        ],
                    ],
                ],
                [
                    'codigo' => '12-11',
                    'nombre' => 'José Félix Ribas',
                    'parroquias' => [
                        [
                            'codigo' => '12-11-01',
                            'nombre' => 'Tucupido',
                        ],
                        [
                            'codigo' => '12-11-02',
                            'nombre' => 'San Rafael de Laya',
                        ],
                    ],
                ],
                [
                    'codigo' => '12-12',
                    'nombre' => 'Juan Germán Roscio',
                    'parroquias' => [
                        [
                            'codigo' => '12-12-01',
                            'nombre' => 'San Juan de Los Morros',
                        ],
                        [
                            'codigo' => '12-12-02',
                            'nombre' => 'Cantagallo',
                        ],
                        [
                            'codigo' => '12-12-03',
                            'nombre' => 'Parapara',
                        ],
                    ],
                ],
                [
                    'codigo' => '12-13',
                    'nombre' => 'San José de Guaribe',
                    'parroquias' => [
                        [
                            'codigo' => '12-13-01',
                            'nombre' => 'San José de Guaribe',
                        ],
                    ],
                ],
                [
                    'codigo' => '12-14',
                    'nombre' => 'Santa María de Ipire',
                    'parroquias' => [
                        [
                            'codigo' => '12-14-01',
                            'nombre' => 'Santa María de Ipire',
                        ],
                        [
                            'codigo' => '12-14-02',
                            'nombre' => 'Altamira',
                        ],
                    ],
                ],
                [
                    'codigo' => '12-15',
                    'nombre' => 'Pedro Zaraza',
                    'parroquias' => [
                        [
                            'codigo' => '12-15-01',
                            'nombre' => 'Zaraza',
                        ],
                        [
                            'codigo' => '12-15-02',
                            'nombre' => 'San José de Unare',
                        ],
                    ],
                ],
            ],
        );
    }
}
