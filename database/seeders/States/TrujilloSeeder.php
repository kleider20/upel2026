<?php

namespace Database\Seeders\States;

use Database\Seeders\Concerns\ManagesVenezuelaGeography;
use Illuminate\Database\Seeder;

/**
 * Siembra la entidad federal Trujillo con sus municipalities y parishes (dataset INE).
 */
class TrujilloSeeder extends Seeder
{
    use ManagesVenezuelaGeography;

    public function run(): void
    {
        $this->seedFederalEntity(
            codigo: 'TRU',
            nombre: 'Trujillo',
            capital: 'Trujillo',
            municipalities: [
                [
                    'codigo' => '21-01',
                    'nombre' => 'Andrés Bello',
                    'parroquias' => [
                        [
                            'codigo' => '21-01-01',
                            'nombre' => 'Santa Isabel',
                        ],
                        [
                            'codigo' => '21-01-02',
                            'nombre' => 'Araguaney',
                        ],
                        [
                            'codigo' => '21-01-03',
                            'nombre' => 'El Jagüito',
                        ],
                        [
                            'codigo' => '21-01-04',
                            'nombre' => 'La Esperanza',
                        ],
                    ],
                ],
                [
                    'codigo' => '21-02',
                    'nombre' => 'Boconó',
                    'parroquias' => [
                        [
                            'codigo' => '21-02-01',
                            'nombre' => 'Boconó',
                        ],
                        [
                            'codigo' => '21-02-02',
                            'nombre' => 'El Carmen',
                        ],
                        [
                            'codigo' => '21-02-03',
                            'nombre' => 'Mosquey',
                        ],
                        [
                            'codigo' => '21-02-04',
                            'nombre' => 'Ayacucho',
                        ],
                        [
                            'codigo' => '21-02-05',
                            'nombre' => 'Burbusay',
                        ],
                        [
                            'codigo' => '21-02-06',
                            'nombre' => 'General Rivas',
                        ],
                        [
                            'codigo' => '21-02-07',
                            'nombre' => 'Guaramacal',
                        ],
                        [
                            'codigo' => '21-02-08',
                            'nombre' => 'Vega de Guaramacal',
                        ],
                        [
                            'codigo' => '21-02-09',
                            'nombre' => 'Monseñor Jáuregui',
                        ],
                        [
                            'codigo' => '21-02-10',
                            'nombre' => 'Rafael Rangel',
                        ],
                        [
                            'codigo' => '21-02-11',
                            'nombre' => 'San Miguel',
                        ],
                        [
                            'codigo' => '21-02-12',
                            'nombre' => 'San José',
                        ],
                    ],
                ],
                [
                    'codigo' => '21-03',
                    'nombre' => 'Bolívar',
                    'parroquias' => [
                        [
                            'codigo' => '21-03-01',
                            'nombre' => 'Sabana Grande',
                        ],
                        [
                            'codigo' => '21-03-02',
                            'nombre' => 'Cheregüé',
                        ],
                        [
                            'codigo' => '21-03-03',
                            'nombre' => 'Granados',
                        ],
                    ],
                ],
                [
                    'codigo' => '21-04',
                    'nombre' => 'Candelaria',
                    'parroquias' => [
                        [
                            'codigo' => '21-04-01',
                            'nombre' => 'Chejendé',
                        ],
                        [
                            'codigo' => '21-04-02',
                            'nombre' => 'Arnoldo Gabaldón',
                        ],
                        [
                            'codigo' => '21-04-03',
                            'nombre' => 'Bolivia',
                        ],
                        [
                            'codigo' => '21-04-04',
                            'nombre' => 'Carrillo',
                        ],
                        [
                            'codigo' => '21-04-05',
                            'nombre' => 'Cegarra',
                        ],
                        [
                            'codigo' => '21-04-06',
                            'nombre' => 'Manuel Salvador Ulloa',
                        ],
                        [
                            'codigo' => '21-04-07',
                            'nombre' => 'San José',
                        ],
                    ],
                ],
                [
                    'codigo' => '21-05',
                    'nombre' => 'Carache',
                    'parroquias' => [
                        [
                            'codigo' => '21-05-01',
                            'nombre' => 'Carache',
                        ],
                        [
                            'codigo' => '21-05-02',
                            'nombre' => 'Cuicas',
                        ],
                        [
                            'codigo' => '21-05-03',
                            'nombre' => 'La Concepción',
                        ],
                        [
                            'codigo' => '21-05-04',
                            'nombre' => 'Panamericana',
                        ],
                        [
                            'codigo' => '21-05-05',
                            'nombre' => 'Santa Cruz',
                        ],
                    ],
                ],
                [
                    'codigo' => '21-06',
                    'nombre' => 'Escuque',
                    'parroquias' => [
                        [
                            'codigo' => '21-06-01',
                            'nombre' => 'Escuque',
                        ],
                        [
                            'codigo' => '21-06-02',
                            'nombre' => 'La Unión',
                        ],
                        [
                            'codigo' => '21-06-03',
                            'nombre' => 'Sabana Libre',
                        ],
                        [
                            'codigo' => '21-06-04',
                            'nombre' => 'Santa Rita',
                        ],
                    ],
                ],
                [
                    'codigo' => '21-07',
                    'nombre' => 'José Felipe Márquez Cañizales',
                    'parroquias' => [
                        [
                            'codigo' => '21-07-01',
                            'nombre' => 'El Socorro',
                        ],
                        [
                            'codigo' => '21-07-02',
                            'nombre' => 'Antonio José de Sucre',
                        ],
                        [
                            'codigo' => '21-07-03',
                            'nombre' => 'Los Caprichos',
                        ],
                    ],
                ],
                [
                    'codigo' => '21-08',
                    'nombre' => 'Juan Vicente Campo Elías',
                    'parroquias' => [
                        [
                            'codigo' => '21-08-01',
                            'nombre' => 'Campo Elías',
                        ],
                        [
                            'codigo' => '21-08-02',
                            'nombre' => 'Arnoldo Gabaldón',
                        ],
                    ],
                ],
                [
                    'codigo' => '21-09',
                    'nombre' => 'La Ceiba',
                    'parroquias' => [
                        [
                            'codigo' => '21-09-01',
                            'nombre' => 'Santa Apolonia',
                        ],
                        [
                            'codigo' => '21-09-02',
                            'nombre' => 'El Progreso',
                        ],
                        [
                            'codigo' => '21-09-03',
                            'nombre' => 'La Ceiba',
                        ],
                        [
                            'codigo' => '21-09-04',
                            'nombre' => 'Tres de Febrero',
                        ],
                    ],
                ],
                [
                    'codigo' => '21-10',
                    'nombre' => 'Miranda',
                    'parroquias' => [
                        [
                            'codigo' => '21-10-01',
                            'nombre' => 'El Dividive',
                        ],
                        [
                            'codigo' => '21-10-02',
                            'nombre' => 'Agua Santa',
                        ],
                        [
                            'codigo' => '21-10-03',
                            'nombre' => 'Agua Caliente',
                        ],
                        [
                            'codigo' => '21-10-04',
                            'nombre' => 'El Cenizo',
                        ],
                        [
                            'codigo' => '21-10-05',
                            'nombre' => 'Valerita',
                        ],
                    ],
                ],
                [
                    'codigo' => '21-11',
                    'nombre' => 'Monte Carmelo',
                    'parroquias' => [
                        [
                            'codigo' => '21-11-01',
                            'nombre' => 'Monte Carmelo',
                        ],
                        [
                            'codigo' => '21-11-02',
                            'nombre' => 'Buena Vista',
                        ],
                        [
                            'codigo' => '21-11-03',
                            'nombre' => 'Santa María del Horcón',
                        ],
                    ],
                ],
                [
                    'codigo' => '21-12',
                    'nombre' => 'Motatán',
                    'parroquias' => [
                        [
                            'codigo' => '21-12-01',
                            'nombre' => 'Motatán',
                        ],
                        [
                            'codigo' => '21-12-02',
                            'nombre' => 'El Baño',
                        ],
                        [
                            'codigo' => '21-12-03',
                            'nombre' => 'Jalisco',
                        ],
                    ],
                ],
                [
                    'codigo' => '21-13',
                    'nombre' => 'Pampán',
                    'parroquias' => [
                        [
                            'codigo' => '21-13-01',
                            'nombre' => 'Pampán',
                        ],
                        [
                            'codigo' => '21-13-02',
                            'nombre' => 'Flor de Patria',
                        ],
                        [
                            'codigo' => '21-13-03',
                            'nombre' => 'La Paz',
                        ],
                        [
                            'codigo' => '21-13-04',
                            'nombre' => 'Santa Ana',
                        ],
                    ],
                ],
                [
                    'codigo' => '21-14',
                    'nombre' => 'Pampanito',
                    'parroquias' => [
                        [
                            'codigo' => '21-14-01',
                            'nombre' => 'Pampanito',
                        ],
                        [
                            'codigo' => '21-14-02',
                            'nombre' => 'La Concepción',
                        ],
                        [
                            'codigo' => '21-14-03',
                            'nombre' => 'Pampanito II',
                        ],
                    ],
                ],
                [
                    'codigo' => '21-15',
                    'nombre' => 'Rafael Rangel',
                    'parroquias' => [
                        [
                            'codigo' => '21-15-01',
                            'nombre' => 'Betijoque',
                        ],
                        [
                            'codigo' => '21-15-02',
                            'nombre' => 'La Pueblita',
                        ],
                        [
                            'codigo' => '21-15-03',
                            'nombre' => 'Los Cedros',
                        ],
                        [
                            'codigo' => '21-15-04',
                            'nombre' => 'José Gregorio Hernández',
                        ],
                    ],
                ],
                [
                    'codigo' => '21-16',
                    'nombre' => 'San Rafael de Carvajal',
                    'parroquias' => [
                        [
                            'codigo' => '21-16-01',
                            'nombre' => 'Carvajal',
                        ],
                        [
                            'codigo' => '21-16-02',
                            'nombre' => 'Antonio Nicolás Briceño',
                        ],
                        [
                            'codigo' => '21-16-03',
                            'nombre' => 'Campo Alegre',
                        ],
                        [
                            'codigo' => '21-16-04',
                            'nombre' => 'José Leonardo Suárez',
                        ],
                    ],
                ],
                [
                    'codigo' => '21-17',
                    'nombre' => 'Sucre',
                    'parroquias' => [
                        [
                            'codigo' => '21-17-01',
                            'nombre' => 'Sabana de Mendoza',
                        ],
                        [
                            'codigo' => '21-17-02',
                            'nombre' => 'El Paraíso',
                        ],
                        [
                            'codigo' => '21-17-03',
                            'nombre' => 'Junín',
                        ],
                        [
                            'codigo' => '21-17-04',
                            'nombre' => 'Valmore Rodríguez',
                        ],
                    ],
                ],
                [
                    'codigo' => '21-18',
                    'nombre' => 'Trujillo',
                    'parroquias' => [
                        [
                            'codigo' => '21-18-01',
                            'nombre' => 'Andrés Linares',
                        ],
                        [
                            'codigo' => '21-18-02',
                            'nombre' => 'Chiquinquirá',
                        ],
                        [
                            'codigo' => '21-18-03',
                            'nombre' => 'Cristóbal Mendoza',
                        ],
                        [
                            'codigo' => '21-18-04',
                            'nombre' => 'Cruz Carrillo',
                        ],
                        [
                            'codigo' => '21-18-05',
                            'nombre' => 'Matriz',
                        ],
                        [
                            'codigo' => '21-18-06',
                            'nombre' => 'Monseñor Carrillo',
                        ],
                        [
                            'codigo' => '21-18-07',
                            'nombre' => 'Tres Esquinas',
                        ],
                    ],
                ],
                [
                    'codigo' => '21-19',
                    'nombre' => 'Urdaneta',
                    'parroquias' => [
                        [
                            'codigo' => '21-19-01',
                            'nombre' => 'La Quebrada',
                        ],
                        [
                            'codigo' => '21-19-02',
                            'nombre' => 'Cabimbú',
                        ],
                        [
                            'codigo' => '21-19-03',
                            'nombre' => 'Jajó',
                        ],
                        [
                            'codigo' => '21-19-04',
                            'nombre' => 'La Mesa',
                        ],
                        [
                            'codigo' => '21-19-05',
                            'nombre' => 'Santiago',
                        ],
                        [
                            'codigo' => '21-19-06',
                            'nombre' => 'Tuñame',
                        ],
                    ],
                ],
                [
                    'codigo' => '21-20',
                    'nombre' => 'Valera',
                    'parroquias' => [
                        [
                            'codigo' => '21-20-01',
                            'nombre' => 'Juan Ignacio Montilla',
                        ],
                        [
                            'codigo' => '21-20-02',
                            'nombre' => 'La Beatriz',
                        ],
                        [
                            'codigo' => '21-20-03',
                            'nombre' => 'Mercedes Díaz',
                        ],
                        [
                            'codigo' => '21-20-04',
                            'nombre' => 'San Luis',
                        ],
                        [
                            'codigo' => '21-20-05',
                            'nombre' => 'La Puerta',
                        ],
                        [
                            'codigo' => '21-20-06',
                            'nombre' => 'Mendoza',
                        ],
                    ],
                ],
            ],
        );
    }
}
