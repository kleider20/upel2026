<?php

namespace Database\Seeders\States;

use Database\Seeders\Concerns\ManagesVenezuelaGeography;
use Illuminate\Database\Seeder;

/**
 * Siembra la entidad federal Lara con sus municipalities y parishes (dataset INE).
 */
class LaraSeeder extends Seeder
{
    use ManagesVenezuelaGeography;

    public function run(): void
    {
        $this->seedFederalEntity(
            codigo: 'LAR',
            nombre: 'Lara',
            capital: 'Barquisimeto',
            municipalities: [
                [
                    'codigo' => '13-01',
                    'nombre' => 'Andrés Eloy Blanco',
                    'parroquias' => [
                        [
                            'codigo' => '13-01-01',
                            'nombre' => 'Pío Tamayo',
                        ],
                        [
                            'codigo' => '13-01-02',
                            'nombre' => 'Quebrada Honda de Guache',
                        ],
                        [
                            'codigo' => '13-01-03',
                            'nombre' => 'Yacambú',
                        ],
                    ],
                ],
                [
                    'codigo' => '13-02',
                    'nombre' => 'Crespo',
                    'parroquias' => [
                        [
                            'codigo' => '13-02-01',
                            'nombre' => 'Fréitez',
                        ],
                        [
                            'codigo' => '13-02-02',
                            'nombre' => 'José María Blanco',
                        ],
                    ],
                ],
                [
                    'codigo' => '13-03',
                    'nombre' => 'Iribarren',
                    'parroquias' => [
                        [
                            'codigo' => '13-03-01',
                            'nombre' => 'Catedral',
                        ],
                        [
                            'codigo' => '13-03-02',
                            'nombre' => 'Concepción',
                        ],
                        [
                            'codigo' => '13-03-03',
                            'nombre' => 'El Cují',
                        ],
                        [
                            'codigo' => '13-03-04',
                            'nombre' => 'Juan de Villegas',
                        ],
                        [
                            'codigo' => '13-03-05',
                            'nombre' => 'Santa Rosa',
                        ],
                        [
                            'codigo' => '13-03-06',
                            'nombre' => 'Tamaca',
                        ],
                        [
                            'codigo' => '13-03-07',
                            'nombre' => 'Unión',
                        ],
                        [
                            'codigo' => '13-03-08',
                            'nombre' => 'Aguedo Felipe Alvarado',
                        ],
                        [
                            'codigo' => '13-03-09',
                            'nombre' => 'Buena Vista',
                        ],
                        [
                            'codigo' => '13-03-10',
                            'nombre' => 'Juárez',
                        ],
                    ],
                ],
                [
                    'codigo' => '13-04',
                    'nombre' => 'Jiménez',
                    'parroquias' => [
                        [
                            'codigo' => '13-04-01',
                            'nombre' => 'Juan Bautista Rodríguez',
                        ],
                        [
                            'codigo' => '13-04-02',
                            'nombre' => 'Cuara',
                        ],
                        [
                            'codigo' => '13-04-03',
                            'nombre' => 'Diego de Lozada',
                        ],
                        [
                            'codigo' => '13-04-04',
                            'nombre' => 'Paraíso de San José',
                        ],
                        [
                            'codigo' => '13-04-05',
                            'nombre' => 'San Miguel',
                        ],
                        [
                            'codigo' => '13-04-06',
                            'nombre' => 'Tintorero',
                        ],
                        [
                            'codigo' => '13-04-07',
                            'nombre' => 'José Bernardo Dorante',
                        ],
                        [
                            'codigo' => '13-04-08',
                            'nombre' => 'Coronel Mariano Peraza',
                        ],
                    ],
                ],
                [
                    'codigo' => '13-05',
                    'nombre' => 'Morán',
                    'parroquias' => [
                        [
                            'codigo' => '13-05-01',
                            'nombre' => 'Bolívar',
                        ],
                        [
                            'codigo' => '13-05-02',
                            'nombre' => 'Anzoátegui',
                        ],
                        [
                            'codigo' => '13-05-03',
                            'nombre' => 'Guarico',
                        ],
                        [
                            'codigo' => '13-05-04',
                            'nombre' => 'Hilario Luna y Luna',
                        ],
                        [
                            'codigo' => '13-05-05',
                            'nombre' => 'Humocaro Alto',
                        ],
                        [
                            'codigo' => '13-05-06',
                            'nombre' => 'Humocaro Bajo',
                        ],
                        [
                            'codigo' => '13-05-07',
                            'nombre' => 'La Candelaria',
                        ],
                        [
                            'codigo' => '13-05-08',
                            'nombre' => 'Morán',
                        ],
                    ],
                ],
                [
                    'codigo' => '13-06',
                    'nombre' => 'Palavecino',
                    'parroquias' => [
                        [
                            'codigo' => '13-06-01',
                            'nombre' => 'Cabudare',
                        ],
                        [
                            'codigo' => '13-06-02',
                            'nombre' => 'José Gregorio Bastidas',
                        ],
                        [
                            'codigo' => '13-06-03',
                            'nombre' => 'Agua Viva',
                        ],
                    ],
                ],
                [
                    'codigo' => '13-07',
                    'nombre' => 'Simón Planas',
                    'parroquias' => [
                        [
                            'codigo' => '13-07-01',
                            'nombre' => 'Sarare',
                        ],
                        [
                            'codigo' => '13-07-02',
                            'nombre' => 'Buría',
                        ],
                        [
                            'codigo' => '13-07-03',
                            'nombre' => 'Gustavo Vegas León',
                        ],
                    ],
                ],
                [
                    'codigo' => '13-08',
                    'nombre' => 'Torres',
                    'parroquias' => [
                        [
                            'codigo' => '13-08-01',
                            'nombre' => 'Trinidad Samuel',
                        ],
                        [
                            'codigo' => '13-08-02',
                            'nombre' => 'Antonio Díaz',
                        ],
                        [
                            'codigo' => '13-08-03',
                            'nombre' => 'Camacaro',
                        ],
                        [
                            'codigo' => '13-08-04',
                            'nombre' => 'Castañeda',
                        ],
                        [
                            'codigo' => '13-08-05',
                            'nombre' => 'Cecilio Zubillaga',
                        ],
                        [
                            'codigo' => '13-08-06',
                            'nombre' => 'Chiquinquirá',
                        ],
                        [
                            'codigo' => '13-08-07',
                            'nombre' => 'El Blanco',
                        ],
                        [
                            'codigo' => '13-08-08',
                            'nombre' => 'Espinoza de los Monteros',
                        ],
                        [
                            'codigo' => '13-08-09',
                            'nombre' => 'Lara',
                        ],
                        [
                            'codigo' => '13-08-10',
                            'nombre' => 'Las Mercedes',
                        ],
                        [
                            'codigo' => '13-08-11',
                            'nombre' => 'Manuel Morillo',
                        ],
                        [
                            'codigo' => '13-08-12',
                            'nombre' => 'Montaña Verde',
                        ],
                        [
                            'codigo' => '13-08-13',
                            'nombre' => 'Montes de Oca',
                        ],
                        [
                            'codigo' => '13-08-14',
                            'nombre' => 'Torres',
                        ],
                        [
                            'codigo' => '13-08-15',
                            'nombre' => 'Heriberto Arroyo',
                        ],
                        [
                            'codigo' => '13-08-16',
                            'nombre' => 'Reyes Vargas',
                        ],
                        [
                            'codigo' => '13-08-17',
                            'nombre' => 'Altagracia',
                        ],
                    ],
                ],
                [
                    'codigo' => '13-09',
                    'nombre' => 'Urdaneta',
                    'parroquias' => [
                        [
                            'codigo' => '13-09-01',
                            'nombre' => 'Siquisique',
                        ],
                        [
                            'codigo' => '13-09-02',
                            'nombre' => 'Moroturo',
                        ],
                        [
                            'codigo' => '13-09-03',
                            'nombre' => 'San Miguel',
                        ],
                        [
                            'codigo' => '13-09-04',
                            'nombre' => 'Xaguas',
                        ],
                    ],
                ],
            ],
        );
    }
}
