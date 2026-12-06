<?php

namespace Database\Seeders\States;

use Database\Seeders\Concerns\ManagesVenezuelaGeography;
use Illuminate\Database\Seeder;

/**
 * Siembra la entidad federal Barinas con sus municipalities y parishes (dataset INE).
 */
class BarinasSeeder extends Seeder
{
    use ManagesVenezuelaGeography;

    public function run(): void
    {
        $this->seedFederalEntity(
            codigo: 'BAR',
            nombre: 'Barinas',
            capital: 'Barinas',
            municipalities: [
                [
                    'codigo' => '06-01',
                    'nombre' => 'Alberto Arvelo Torrealba',
                    'parroquias' => [
                        [
                            'codigo' => '06-01-01',
                            'nombre' => 'Parish Sabaneta',
                        ],
                        [
                            'codigo' => '06-01-02',
                            'nombre' => 'Parish Rodríguez Domínguez',
                        ],
                    ],
                ],
                [
                    'codigo' => '06-02',
                    'nombre' => 'Antonio José de Sucre',
                    'parroquias' => [
                        [
                            'codigo' => '06-02-01',
                            'nombre' => 'Ticoporo',
                        ],
                        [
                            'codigo' => '06-02-02',
                            'nombre' => 'Andrés Bello',
                        ],
                        [
                            'codigo' => '06-02-03',
                            'nombre' => 'Nicolás Pulido',
                        ],
                    ],
                ],
                [
                    'codigo' => '06-03',
                    'nombre' => 'Arismendi',
                    'parroquias' => [
                        [
                            'codigo' => '06-03-01',
                            'nombre' => 'Arismendi',
                        ],
                        [
                            'codigo' => '06-03-02',
                            'nombre' => 'Guadarrama',
                        ],
                        [
                            'codigo' => '06-03-03',
                            'nombre' => 'La Unión',
                        ],
                        [
                            'codigo' => '06-03-04',
                            'nombre' => 'San Antonio',
                        ],
                    ],
                ],
                [
                    'codigo' => '06-04',
                    'nombre' => 'Barinas',
                    'parroquias' => [
                        [
                            'codigo' => '06-04-01',
                            'nombre' => 'Barinas',
                        ],
                        [
                            'codigo' => '06-04-02',
                            'nombre' => 'Alfredo Arvelo Larriva',
                        ],
                        [
                            'codigo' => '06-04-03',
                            'nombre' => 'San Silvestre',
                        ],
                        [
                            'codigo' => '06-04-04',
                            'nombre' => 'Santa Inés',
                        ],
                        [
                            'codigo' => '06-04-05',
                            'nombre' => 'Santa Lucía',
                        ],
                        [
                            'codigo' => '06-04-06',
                            'nombre' => 'Torunos',
                        ],
                        [
                            'codigo' => '06-04-07',
                            'nombre' => 'El Carmen',
                        ],
                        [
                            'codigo' => '06-04-08',
                            'nombre' => 'Don Rómulo Betancourt',
                        ],
                        [
                            'codigo' => '06-04-09',
                            'nombre' => 'Corazón de Jesús',
                        ],
                        [
                            'codigo' => '06-04-10',
                            'nombre' => 'Ramón Ignacio Méndez',
                        ],
                        [
                            'codigo' => '06-04-11',
                            'nombre' => 'Alto Barinas',
                        ],
                        [
                            'codigo' => '06-04-12',
                            'nombre' => 'Manuel Palacio Fajardo',
                        ],
                        [
                            'codigo' => '06-04-13',
                            'nombre' => 'Juan Antonio Rodríguez Domínguez',
                        ],
                        [
                            'codigo' => '06-04-14',
                            'nombre' => 'Dominga Ortiz de Páez',
                        ],
                    ],
                ],
                [
                    'codigo' => '06-05',
                    'nombre' => 'Bolívar',
                    'parroquias' => [
                        [
                            'codigo' => '06-05-01',
                            'nombre' => 'Barinitas',
                        ],
                        [
                            'codigo' => '06-05-02',
                            'nombre' => 'Altamira',
                        ],
                        [
                            'codigo' => '06-05-03',
                            'nombre' => 'Calderas',
                        ],
                    ],
                ],
                [
                    'codigo' => '06-06',
                    'nombre' => 'Cruz Paredes',
                    'parroquias' => [
                        [
                            'codigo' => '06-06-01',
                            'nombre' => 'Barrancas',
                        ],
                        [
                            'codigo' => '06-06-02',
                            'nombre' => 'El Socorro',
                        ],
                        [
                            'codigo' => '06-06-03',
                            'nombre' => 'Masparrito',
                        ],
                    ],
                ],
                [
                    'codigo' => '06-07',
                    'nombre' => 'Ezequiel Zamora',
                    'parroquias' => [
                        [
                            'codigo' => '06-07-01',
                            'nombre' => 'Santa Bárbara',
                        ],
                        [
                            'codigo' => '06-07-02',
                            'nombre' => 'José Ignacio del Pumar',
                        ],
                        [
                            'codigo' => '06-07-03',
                            'nombre' => 'Pedro Briceño Méndez',
                        ],
                        [
                            'codigo' => '06-07-04',
                            'nombre' => 'Ramón Ignacio Méndez',
                        ],
                    ],
                ],
                [
                    'codigo' => '06-08',
                    'nombre' => 'Obispos',
                    'parroquias' => [
                        [
                            'codigo' => '06-08-01',
                            'nombre' => 'Obispos',
                        ],
                        [
                            'codigo' => '06-08-02',
                            'nombre' => 'El Real',
                        ],
                        [
                            'codigo' => '06-08-03',
                            'nombre' => 'La Luz',
                        ],
                        [
                            'codigo' => '06-08-04',
                            'nombre' => 'Los Guasimitos',
                        ],
                    ],
                ],
                [
                    'codigo' => '06-09',
                    'nombre' => 'Pedraza',
                    'parroquias' => [
                        [
                            'codigo' => '06-09-01',
                            'nombre' => 'Ciudad Bolivia',
                        ],
                        [
                            'codigo' => '06-09-02',
                            'nombre' => 'Ignacio Briceño',
                        ],
                        [
                            'codigo' => '06-09-03',
                            'nombre' => 'José Félix Ribas',
                        ],
                        [
                            'codigo' => '06-09-04',
                            'nombre' => 'Páez',
                        ],
                    ],
                ],
                [
                    'codigo' => '06-10',
                    'nombre' => 'Rojas',
                    'parroquias' => [
                        [
                            'codigo' => '06-10-01',
                            'nombre' => 'Libertad',
                        ],
                        [
                            'codigo' => '06-10-02',
                            'nombre' => 'Dolores',
                        ],
                        [
                            'codigo' => '06-10-03',
                            'nombre' => 'Palacios Fajardo',
                        ],
                        [
                            'codigo' => '06-10-04',
                            'nombre' => 'Santa Rosa',
                        ],
                        [
                            'codigo' => '06-10-05',
                            'nombre' => 'Simón Rodríguez',
                        ],
                    ],
                ],
                [
                    'codigo' => '06-11',
                    'nombre' => 'Sosa',
                    'parroquias' => [
                        [
                            'codigo' => '06-11-01',
                            'nombre' => 'Ciudad de Nutrias',
                        ],
                        [
                            'codigo' => '06-11-02',
                            'nombre' => 'El Regalo',
                        ],
                        [
                            'codigo' => '06-11-03',
                            'nombre' => 'Puerto de Nutrias',
                        ],
                        [
                            'codigo' => '06-11-04',
                            'nombre' => 'Santa Catalina',
                        ],
                        [
                            'codigo' => '06-11-05',
                            'nombre' => 'Simón Bolívar',
                        ],
                    ],
                ],
                [
                    'codigo' => '06-12',
                    'nombre' => 'Andrés Eloy Blanco',
                    'parroquias' => [
                        [
                            'codigo' => '06-12-01',
                            'nombre' => 'El Cantón',
                        ],
                        [
                            'codigo' => '06-12-02',
                            'nombre' => 'Santa Cruz de Guacas',
                        ],
                        [
                            'codigo' => '06-12-03',
                            'nombre' => 'Puerto Vivas',
                        ],
                    ],
                ],
            ],
        );
    }
}
