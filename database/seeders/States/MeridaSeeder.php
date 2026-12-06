<?php

namespace Database\Seeders\States;

use Database\Seeders\Concerns\ManagesVenezuelaGeography;
use Illuminate\Database\Seeder;

/**
 * Siembra la entidad federal Mérida con sus municipalities y parishes (dataset INE).
 */
class MeridaSeeder extends Seeder
{
    use ManagesVenezuelaGeography;

    public function run(): void
    {
        $this->seedFederalEntity(
            codigo: 'MER',
            nombre: 'Mérida',
            capital: 'Mérida',
            municipalities: [
                [
                    'codigo' => '14-01',
                    'nombre' => 'Alberto Adriani',
                    'parroquias' => [
                        [
                            'codigo' => '14-01-01',
                            'nombre' => 'Presidente Betancourt',
                        ],
                        [
                            'codigo' => '14-01-02',
                            'nombre' => 'Presidente Páez',
                        ],
                        [
                            'codigo' => '14-01-03',
                            'nombre' => 'Presidente Rómulo Gallegos',
                        ],
                        [
                            'codigo' => '14-01-04',
                            'nombre' => 'Gabriel Picón González',
                        ],
                        [
                            'codigo' => '14-01-05',
                            'nombre' => 'Héctor Amable Mora',
                        ],
                        [
                            'codigo' => '14-01-06',
                            'nombre' => 'José Nucete Sardi',
                        ],
                        [
                            'codigo' => '14-01-07',
                            'nombre' => 'Pulido Méndez',
                        ],
                    ],
                ],
                [
                    'codigo' => '14-02',
                    'nombre' => 'Andrés Bello',
                    'parroquias' => [],
                ],
                [
                    'codigo' => '14-03',
                    'nombre' => 'Antonio Pinto Salinas',
                    'parroquias' => [
                        [
                            'codigo' => '14-03-01',
                            'nombre' => 'Capital Antonio Pinto Salinas',
                        ],
                        [
                            'codigo' => '14-03-02',
                            'nombre' => 'Mesa Bolívar',
                        ],
                        [
                            'codigo' => '14-03-03',
                            'nombre' => 'Mesa de Las Palmas',
                        ],
                    ],
                ],
                [
                    'codigo' => '14-04',
                    'nombre' => 'Aricagua',
                    'parroquias' => [
                        [
                            'codigo' => '14-04-01',
                            'nombre' => 'Aricagua',
                        ],
                        [
                            'codigo' => '14-04-02',
                            'nombre' => 'San Antonio',
                        ],
                    ],
                ],
                [
                    'codigo' => '14-05',
                    'nombre' => 'Arzobispo Chacón',
                    'parroquias' => [
                        [
                            'codigo' => '14-05-01',
                            'nombre' => 'Arzobispo Chacón',
                        ],
                        [
                            'codigo' => '14-05-02',
                            'nombre' => 'Capurí',
                        ],
                        [
                            'codigo' => '14-05-03',
                            'nombre' => 'Chacantá',
                        ],
                        [
                            'codigo' => '14-05-04',
                            'nombre' => 'El Molino',
                        ],
                        [
                            'codigo' => '14-05-05',
                            'nombre' => 'Guaimaral',
                        ],
                        [
                            'codigo' => '14-05-06',
                            'nombre' => 'Mucutuy',
                        ],
                        [
                            'codigo' => '14-05-07',
                            'nombre' => 'Mucuchachí',
                        ],
                    ],
                ],
                [
                    'codigo' => '14-06',
                    'nombre' => 'Campo Elías',
                    'parroquias' => [
                        [
                            'codigo' => '14-06-01',
                            'nombre' => 'Fernández Peña',
                        ],
                        [
                            'codigo' => '14-06-02',
                            'nombre' => 'Matriz',
                        ],
                        [
                            'codigo' => '14-06-03',
                            'nombre' => 'Montalbán',
                        ],
                        [
                            'codigo' => '14-06-04',
                            'nombre' => 'Acequias',
                        ],
                        [
                            'codigo' => '14-06-05',
                            'nombre' => 'Jají',
                        ],
                        [
                            'codigo' => '14-06-06',
                            'nombre' => 'La Mesa',
                        ],
                        [
                            'codigo' => '14-06-07',
                            'nombre' => 'San José del Sur',
                        ],
                    ],
                ],
                [
                    'codigo' => '14-07',
                    'nombre' => 'Caracciolo Parra Olmedo',
                    'parroquias' => [
                        [
                            'codigo' => '14-07-01',
                            'nombre' => 'Caracciolo Parra Olmedo',
                        ],
                        [
                            'codigo' => '14-07-02',
                            'nombre' => 'Florencio Ramírez',
                        ],
                    ],
                ],
                [
                    'codigo' => '14-08',
                    'nombre' => 'Cardenal Quintero',
                    'parroquias' => [
                        [
                            'codigo' => '14-08-01',
                            'nombre' => 'Cardenal Quintero',
                        ],
                        [
                            'codigo' => '14-08-02',
                            'nombre' => 'Las Piedras',
                        ],
                    ],
                ],
                [
                    'codigo' => '14-09',
                    'nombre' => 'Guaraque',
                    'parroquias' => [
                        [
                            'codigo' => '14-09-01',
                            'nombre' => 'Guaraque',
                        ],
                        [
                            'codigo' => '14-09-02',
                            'nombre' => 'Mesa de Quintero',
                        ],
                        [
                            'codigo' => '14-09-03',
                            'nombre' => 'Río Negro',
                        ],
                    ],
                ],
                [
                    'codigo' => '14-10',
                    'nombre' => 'Julio César Salas',
                    'parroquias' => [
                        [
                            'codigo' => '14-10-01',
                            'nombre' => 'Julio César Salas',
                        ],
                        [
                            'codigo' => '14-10-02',
                            'nombre' => 'Palmira',
                        ],
                    ],
                ],
                [
                    'codigo' => '14-11',
                    'nombre' => 'Justo Briceño',
                    'parroquias' => [
                        [
                            'codigo' => '14-11-01',
                            'nombre' => 'Justo Briceño',
                        ],
                        [
                            'codigo' => '14-11-02',
                            'nombre' => 'San Cristóbal de Torondoy',
                        ],
                    ],
                ],
                [
                    'codigo' => '14-12',
                    'nombre' => 'Libertador',
                    'parroquias' => [
                        [
                            'codigo' => '14-12-01',
                            'nombre' => 'Antonio Spinetti Dini',
                        ],
                        [
                            'codigo' => '14-12-02',
                            'nombre' => 'Arias',
                        ],
                        [
                            'codigo' => '14-12-03',
                            'nombre' => 'Caracciolo Parra Pérez',
                        ],
                        [
                            'codigo' => '14-12-04',
                            'nombre' => 'Domingo Peña',
                        ],
                        [
                            'codigo' => '14-12-05',
                            'nombre' => 'El Llano',
                        ],
                        [
                            'codigo' => '14-12-06',
                            'nombre' => 'Gonzalo Picón Febres',
                        ],
                        [
                            'codigo' => '14-12-07',
                            'nombre' => 'Jacinto Plaza',
                        ],
                        [
                            'codigo' => '14-12-08',
                            'nombre' => 'Juan Rodríguez Suárez',
                        ],
                        [
                            'codigo' => '14-12-09',
                            'nombre' => 'Lasso de la Vega',
                        ],
                        [
                            'codigo' => '14-12-10',
                            'nombre' => 'Mariano Picón Salas',
                        ],
                        [
                            'codigo' => '14-12-11',
                            'nombre' => 'Milla',
                        ],
                        [
                            'codigo' => '14-12-12',
                            'nombre' => 'Osuna Rodríguez',
                        ],
                        [
                            'codigo' => '14-12-13',
                            'nombre' => 'Sagrario',
                        ],
                        [
                            'codigo' => '14-12-14',
                            'nombre' => 'El Morro',
                        ],
                        [
                            'codigo' => '14-12-15',
                            'nombre' => 'Los Nevados',
                        ],
                    ],
                ],
                [
                    'codigo' => '14-13',
                    'nombre' => 'Miranda',
                    'parroquias' => [
                        [
                            'codigo' => '14-13-01',
                            'nombre' => 'Miranda',
                        ],
                        [
                            'codigo' => '14-13-02',
                            'nombre' => 'Andrés Eloy Blanco',
                        ],
                        [
                            'codigo' => '14-13-03',
                            'nombre' => 'La Venta',
                        ],
                        [
                            'codigo' => '14-13-04',
                            'nombre' => 'Piñango',
                        ],
                    ],
                ],
                [
                    'codigo' => '14-14',
                    'nombre' => 'Obispo Ramos de Lora',
                    'parroquias' => [
                        [
                            'codigo' => '14-14-01',
                            'nombre' => 'Obispo Ramos de Lora',
                        ],
                        [
                            'codigo' => '14-14-02',
                            'nombre' => 'Eloy Paredes',
                        ],
                        [
                            'codigo' => '14-14-03',
                            'nombre' => 'San Rafael de Alcázar',
                        ],
                    ],
                ],
                [
                    'codigo' => '14-15',
                    'nombre' => 'Padre Noguera',
                    'parroquias' => [],
                ],
                [
                    'codigo' => '14-16',
                    'nombre' => 'Pueblo Llano',
                    'parroquias' => [],
                ],
                [
                    'codigo' => '14-17',
                    'nombre' => 'Rangel',
                    'parroquias' => [
                        [
                            'codigo' => '14-17-01',
                            'nombre' => 'Rangel',
                        ],
                        [
                            'codigo' => '14-17-02',
                            'nombre' => 'Cacute',
                        ],
                        [
                            'codigo' => '14-17-03',
                            'nombre' => 'La Toma',
                        ],
                        [
                            'codigo' => '14-17-04',
                            'nombre' => 'Mucurubá',
                        ],
                        [
                            'codigo' => '14-17-05',
                            'nombre' => 'San Rafael',
                        ],
                    ],
                ],
                [
                    'codigo' => '14-18',
                    'nombre' => 'Rivas Dávila',
                    'parroquias' => [
                        [
                            'codigo' => '14-18-01',
                            'nombre' => 'Rivas Dávila',
                        ],
                        [
                            'codigo' => '14-18-02',
                            'nombre' => 'Gerónimo Maldonado',
                        ],
                    ],
                ],
                [
                    'codigo' => '14-19',
                    'nombre' => 'Santos Marquina',
                    'parroquias' => [],
                ],
                [
                    'codigo' => '14-20',
                    'nombre' => 'Sucre',
                    'parroquias' => [
                        [
                            'codigo' => '14-20-01',
                            'nombre' => 'Sucre',
                        ],
                        [
                            'codigo' => '14-20-02',
                            'nombre' => 'Chiguará',
                        ],
                        [
                            'codigo' => '14-20-03',
                            'nombre' => 'Estánques',
                        ],
                        [
                            'codigo' => '14-20-04',
                            'nombre' => 'La Trampa',
                        ],
                        [
                            'codigo' => '14-20-05',
                            'nombre' => 'Pueblo Nuevo del Sur',
                        ],
                        [
                            'codigo' => '14-20-06',
                            'nombre' => 'San Juan',
                        ],
                    ],
                ],
                [
                    'codigo' => '14-21',
                    'nombre' => 'Tovar',
                    'parroquias' => [
                        [
                            'codigo' => '14-21-01',
                            'nombre' => 'El Amparo',
                        ],
                        [
                            'codigo' => '14-21-02',
                            'nombre' => 'El Llano',
                        ],
                        [
                            'codigo' => '14-21-03',
                            'nombre' => 'San Francisco',
                        ],
                        [
                            'codigo' => '14-21-04',
                            'nombre' => 'Tovar',
                        ],
                    ],
                ],
                [
                    'codigo' => '14-22',
                    'nombre' => 'Tulio Febres Cordero',
                    'parroquias' => [
                        [
                            'codigo' => '14-22-01',
                            'nombre' => 'Tulio Febres Cordero',
                        ],
                        [
                            'codigo' => '14-22-02',
                            'nombre' => 'Independencia Palmarito',
                        ],
                        [
                            'codigo' => '14-22-03',
                            'nombre' => 'María de la Concep. Palacios Blanco',
                        ],
                        [
                            'codigo' => '14-22-04',
                            'nombre' => 'Santa Apolonia',
                        ],
                    ],
                ],
                [
                    'codigo' => '14-23',
                    'nombre' => 'Zea',
                    'parroquias' => [
                        [
                            'codigo' => '14-23-01',
                            'nombre' => 'Zea',
                        ],
                        [
                            'codigo' => '14-23-02',
                            'nombre' => 'Caño El Tigre',
                        ],
                    ],
                ],
            ],
        );
    }
}
