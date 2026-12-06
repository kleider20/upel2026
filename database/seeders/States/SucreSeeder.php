<?php

namespace Database\Seeders\States;

use Database\Seeders\Concerns\ManagesVenezuelaGeography;
use Illuminate\Database\Seeder;

/**
 * Siembra la entidad federal Sucre con sus municipalities y parishes (dataset INE).
 */
class SucreSeeder extends Seeder
{
    use ManagesVenezuelaGeography;

    public function run(): void
    {
        $this->seedFederalEntity(
            codigo: 'SUC',
            nombre: 'Sucre',
            capital: 'Cumaná',
            municipalities: [
                [
                    'codigo' => '19-01',
                    'nombre' => 'Andrés Eloy Blanco',
                    'parroquias' => [
                        [
                            'codigo' => '19-01-01',
                            'nombre' => 'Mariño',
                        ],
                        [
                            'codigo' => '19-01-02',
                            'nombre' => 'Rómulo Gallegos',
                        ],
                    ],
                ],
                [
                    'codigo' => '19-02',
                    'nombre' => 'Andrés Mata',
                    'parroquias' => [
                        [
                            'codigo' => '19-02-01',
                            'nombre' => 'San José de Aerocuar',
                        ],
                        [
                            'codigo' => '19-02-02',
                            'nombre' => 'Tavera Acosta',
                        ],
                    ],
                ],
                [
                    'codigo' => '19-03',
                    'nombre' => 'Arismendi',
                    'parroquias' => [
                        [
                            'codigo' => '19-03-01',
                            'nombre' => 'Río Caribe',
                        ],
                        [
                            'codigo' => '19-03-02',
                            'nombre' => 'Antonio José de Sucre',
                        ],
                        [
                            'codigo' => '19-03-03',
                            'nombre' => 'El Morro de Puerto Santo',
                        ],
                        [
                            'codigo' => '19-03-04',
                            'nombre' => 'Puerto Santo',
                        ],
                        [
                            'codigo' => '19-03-05',
                            'nombre' => 'San Juan de Las Galdonas',
                        ],
                    ],
                ],
                [
                    'codigo' => '19-04',
                    'nombre' => 'Benítez',
                    'parroquias' => [
                        [
                            'codigo' => '19-04-01',
                            'nombre' => 'El Pilar',
                        ],
                        [
                            'codigo' => '19-04-02',
                            'nombre' => 'El Rincón',
                        ],
                        [
                            'codigo' => '19-04-03',
                            'nombre' => 'General Francisco Antonio Vásquez',
                        ],
                        [
                            'codigo' => '19-04-04',
                            'nombre' => 'Guaraúnos',
                        ],
                        [
                            'codigo' => '19-04-05',
                            'nombre' => 'Tunapuicito',
                        ],
                        [
                            'codigo' => '19-04-06',
                            'nombre' => 'Unión',
                        ],
                    ],
                ],
                [
                    'codigo' => '19-05',
                    'nombre' => 'Bermúdez',
                    'parroquias' => [
                        [
                            'codigo' => '19-05-01',
                            'nombre' => 'Bolívar',
                        ],
                        [
                            'codigo' => '19-05-02',
                            'nombre' => 'Macarapana',
                        ],
                        [
                            'codigo' => '19-05-03',
                            'nombre' => 'Santa Catalina',
                        ],
                        [
                            'codigo' => '19-05-04',
                            'nombre' => 'Santa Rosa',
                        ],
                        [
                            'codigo' => '19-05-05',
                            'nombre' => 'Santa Teresa',
                        ],
                    ],
                ],
                [
                    'codigo' => '19-06',
                    'nombre' => 'Bolívar',
                    'parroquias' => [],
                ],
                [
                    'codigo' => '19-07',
                    'nombre' => 'Cajigal',
                    'parroquias' => [
                        [
                            'codigo' => '19-07-01',
                            'nombre' => 'Yaguaraparo',
                        ],
                        [
                            'codigo' => '19-07-02',
                            'nombre' => 'El Paujil',
                        ],
                        [
                            'codigo' => '19-07-03',
                            'nombre' => 'Libertad',
                        ],
                    ],
                ],
                [
                    'codigo' => '19-08',
                    'nombre' => 'Cruz Salmerón Acosta',
                    'parroquias' => [
                        [
                            'codigo' => '19-08-01',
                            'nombre' => 'Araya',
                        ],
                        [
                            'codigo' => '19-08-02',
                            'nombre' => 'Chacopata',
                        ],
                        [
                            'codigo' => '19-08-03',
                            'nombre' => 'Manicuare',
                        ],
                    ],
                ],
                [
                    'codigo' => '19-09',
                    'nombre' => 'Libertador',
                    'parroquias' => [
                        [
                            'codigo' => '19-09-01',
                            'nombre' => 'Tunapuy',
                        ],
                        [
                            'codigo' => '19-09-02',
                            'nombre' => 'Campo Elías',
                        ],
                    ],
                ],
                [
                    'codigo' => '19-10',
                    'nombre' => 'Mariño',
                    'parroquias' => [
                        [
                            'codigo' => '19-10-01',
                            'nombre' => 'Irapa',
                        ],
                        [
                            'codigo' => '19-10-02',
                            'nombre' => 'Campo Claro',
                        ],
                        [
                            'codigo' => '19-10-03',
                            'nombre' => 'Marabal',
                        ],
                        [
                            'codigo' => '19-10-04',
                            'nombre' => 'San Antonio de Irapa',
                        ],
                        [
                            'codigo' => '19-10-05',
                            'nombre' => 'Soro',
                        ],
                    ],
                ],
                [
                    'codigo' => '19-11',
                    'nombre' => 'Mejía',
                    'parroquias' => [],
                ],
                [
                    'codigo' => '19-12',
                    'nombre' => 'Montes',
                    'parroquias' => [
                        [
                            'codigo' => '19-12-01',
                            'nombre' => 'Cumanacoa',
                        ],
                        [
                            'codigo' => '19-12-02',
                            'nombre' => 'Arenas',
                        ],
                        [
                            'codigo' => '19-12-03',
                            'nombre' => 'Aricagua',
                        ],
                        [
                            'codigo' => '19-12-04',
                            'nombre' => 'Cocollar',
                        ],
                        [
                            'codigo' => '19-12-05',
                            'nombre' => 'San Fernando',
                        ],
                        [
                            'codigo' => '19-12-06',
                            'nombre' => 'San Lorenzo',
                        ],
                    ],
                ],
                [
                    'codigo' => '19-13',
                    'nombre' => 'Ribero',
                    'parroquias' => [
                        [
                            'codigo' => '19-13-01',
                            'nombre' => 'Cariaco',
                        ],
                        [
                            'codigo' => '19-13-02',
                            'nombre' => 'Catuaro',
                        ],
                        [
                            'codigo' => '19-13-03',
                            'nombre' => 'Rendón Villa',
                        ],
                        [
                            'codigo' => '19-13-04',
                            'nombre' => 'Santa Cruz',
                        ],
                        [
                            'codigo' => '19-13-05',
                            'nombre' => 'Santa María',
                        ],
                    ],
                ],
                [
                    'codigo' => '19-14',
                    'nombre' => 'Sucre',
                    'parroquias' => [
                        [
                            'codigo' => '19-14-01',
                            'nombre' => 'Altagracia',
                        ],
                        [
                            'codigo' => '19-14-02',
                            'nombre' => 'Ayacucho',
                        ],
                        [
                            'codigo' => '19-14-03',
                            'nombre' => 'Santa Inés',
                        ],
                        [
                            'codigo' => '19-14-04',
                            'nombre' => 'Valentín Valiente',
                        ],
                        [
                            'codigo' => '19-14-05',
                            'nombre' => 'San Juan',
                        ],
                        [
                            'codigo' => '19-14-06',
                            'nombre' => 'Raúl Leoni',
                        ],
                        [
                            'codigo' => '19-14-07',
                            'nombre' => 'Gran Mariscal',
                        ],
                    ],
                ],
                [
                    'codigo' => '19-15',
                    'nombre' => 'Valdez',
                    'parroquias' => [
                        [
                            'codigo' => '19-15-01',
                            'nombre' => 'Güiria',
                        ],
                        [
                            'codigo' => '19-15-02',
                            'nombre' => 'Bideau',
                        ],
                        [
                            'codigo' => '19-15-03',
                            'nombre' => 'Cristóbal Colón',
                        ],
                        [
                            'codigo' => '19-15-04',
                            'nombre' => 'Punta de Piedras',
                        ],
                    ],
                ],
            ],
        );
    }
}
