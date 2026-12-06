<?php

namespace Database\Seeders\States;

use Database\Seeders\Concerns\ManagesVenezuelaGeography;
use Illuminate\Database\Seeder;

/**
 * Siembra la entidad federal Portuguesa con sus municipalities y parishes (dataset INE).
 */
class PortuguesaSeeder extends Seeder
{
    use ManagesVenezuelaGeography;

    public function run(): void
    {
        $this->seedFederalEntity(
            codigo: 'POR',
            nombre: 'Portuguesa',
            capital: 'Guanare',
            municipalities: [
                [
                    'codigo' => '18-01',
                    'nombre' => 'Agua Blanca',
                    'parroquias' => [],
                ],
                [
                    'codigo' => '18-02',
                    'nombre' => 'Araure',
                    'parroquias' => [
                        [
                            'codigo' => '18-02-01',
                            'nombre' => 'Araure',
                        ],
                        [
                            'codigo' => '18-02-02',
                            'nombre' => 'Río Acarigua',
                        ],
                    ],
                ],
                [
                    'codigo' => '18-03',
                    'nombre' => 'Esteller',
                    'parroquias' => [
                        [
                            'codigo' => '18-03-01',
                            'nombre' => 'Esteller',
                        ],
                        [
                            'codigo' => '18-03-02',
                            'nombre' => 'Uveral',
                        ],
                    ],
                ],
                [
                    'codigo' => '18-04',
                    'nombre' => 'Guanare',
                    'parroquias' => [
                        [
                            'codigo' => '18-04-01',
                            'nombre' => 'Guanare',
                        ],
                        [
                            'codigo' => '18-04-02',
                            'nombre' => 'Córdoba',
                        ],
                        [
                            'codigo' => '18-04-03',
                            'nombre' => 'San José de la Montaña',
                        ],
                        [
                            'codigo' => '18-04-04',
                            'nombre' => 'San Juan de Guanaguanare',
                        ],
                        [
                            'codigo' => '18-04-05',
                            'nombre' => 'Virgen de la Coromoto',
                        ],
                    ],
                ],
                [
                    'codigo' => '18-05',
                    'nombre' => 'Guanarito',
                    'parroquias' => [
                        [
                            'codigo' => '18-05-01',
                            'nombre' => 'Guanarito',
                        ],
                        [
                            'codigo' => '18-05-02',
                            'nombre' => 'Trinidad de la Capilla',
                        ],
                        [
                            'codigo' => '18-05-03',
                            'nombre' => 'Divina Pastora',
                        ],
                    ],
                ],
                [
                    'codigo' => '18-06',
                    'nombre' => 'Monseñor José Vicente de Unda',
                    'parroquias' => [
                        [
                            'codigo' => '18-06-01',
                            'nombre' => 'Mons. José Vicente de Unda',
                        ],
                        [
                            'codigo' => '18-06-02',
                            'nombre' => 'Peña Blanca',
                        ],
                    ],
                ],
                [
                    'codigo' => '18-07',
                    'nombre' => 'Ospino',
                    'parroquias' => [
                        [
                            'codigo' => '18-07-01',
                            'nombre' => 'Ospino',
                        ],
                        [
                            'codigo' => '18-07-02',
                            'nombre' => 'Aparición',
                        ],
                        [
                            'codigo' => '18-07-03',
                            'nombre' => 'La Estación',
                        ],
                    ],
                ],
                [
                    'codigo' => '18-08',
                    'nombre' => 'Páez',
                    'parroquias' => [
                        [
                            'codigo' => '18-08-01',
                            'nombre' => 'Páez',
                        ],
                        [
                            'codigo' => '18-08-02',
                            'nombre' => 'Payara',
                        ],
                        [
                            'codigo' => '18-08-03',
                            'nombre' => 'Pimpinela',
                        ],
                        [
                            'codigo' => '18-08-04',
                            'nombre' => 'Ramón Peraza',
                        ],
                    ],
                ],
                [
                    'codigo' => '18-09',
                    'nombre' => 'Papelón',
                    'parroquias' => [
                        [
                            'codigo' => '18-09-01',
                            'nombre' => 'Papelón',
                        ],
                        [
                            'codigo' => '18-09-02',
                            'nombre' => 'Caño Delgadito',
                        ],
                    ],
                ],
                [
                    'codigo' => '18-10',
                    'nombre' => 'San Genaro de Boconoito',
                    'parroquias' => [
                        [
                            'codigo' => '18-10-01',
                            'nombre' => 'San Genaro de Boconoito',
                        ],
                        [
                            'codigo' => '18-10-02',
                            'nombre' => 'Antolín Tovar',
                        ],
                    ],
                ],
                [
                    'codigo' => '18-11',
                    'nombre' => 'San Rafael de Onoto',
                    'parroquias' => [
                        [
                            'codigo' => '18-11-01',
                            'nombre' => 'San Rafael de Onoto',
                        ],
                        [
                            'codigo' => '18-11-02',
                            'nombre' => 'Santa Fe',
                        ],
                        [
                            'codigo' => '18-11-03',
                            'nombre' => 'Thermo Morles',
                        ],
                    ],
                ],
                [
                    'codigo' => '18-12',
                    'nombre' => 'Santa Rosalía',
                    'parroquias' => [
                        [
                            'codigo' => '18-12-01',
                            'nombre' => 'Santa Rosalía',
                        ],
                        [
                            'codigo' => '18-12-02',
                            'nombre' => 'Florida',
                        ],
                    ],
                ],
                [
                    'codigo' => '18-13',
                    'nombre' => 'Sucre',
                    'parroquias' => [
                        [
                            'codigo' => '18-13-01',
                            'nombre' => 'Sucre',
                        ],
                        [
                            'codigo' => '18-13-02',
                            'nombre' => 'Concepción',
                        ],
                        [
                            'codigo' => '18-13-03',
                            'nombre' => 'San Rafael de Palo Alzado',
                        ],
                        [
                            'codigo' => '18-13-04',
                            'nombre' => 'Uvencio Antonio Velásquez',
                        ],
                        [
                            'codigo' => '18-13-05',
                            'nombre' => 'San José de Saguaz',
                        ],
                        [
                            'codigo' => '18-13-06',
                            'nombre' => 'Villa Rosa',
                        ],
                    ],
                ],
                [
                    'codigo' => '18-14',
                    'nombre' => 'Turén',
                    'parroquias' => [
                        [
                            'codigo' => '18-14-01',
                            'nombre' => 'Turén',
                        ],
                        [
                            'codigo' => '18-14-02',
                            'nombre' => 'Canelones',
                        ],
                        [
                            'codigo' => '18-14-03',
                            'nombre' => 'Santa Cruz',
                        ],
                        [
                            'codigo' => '18-14-04',
                            'nombre' => 'San Isidro Labrador',
                        ],
                    ],
                ],
            ],
        );
    }
}
