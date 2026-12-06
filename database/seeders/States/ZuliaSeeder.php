<?php

namespace Database\Seeders\States;

use Database\Seeders\Concerns\ManagesVenezuelaGeography;
use Illuminate\Database\Seeder;

/**
 * Siembra la entidad federal Zulia con sus municipalities y parishes (dataset INE).
 */
class ZuliaSeeder extends Seeder
{
    use ManagesVenezuelaGeography;

    public function run(): void
    {
        $this->seedFederalEntity(
            codigo: 'ZUL',
            nombre: 'Zulia',
            capital: 'Maracaibo',
            municipalities: [
                [
                    'codigo' => '23-01',
                    'nombre' => 'Almirante Padilla',
                    'parroquias' => [
                        [
                            'codigo' => '23-01-01',
                            'nombre' => 'Isla de Toas',
                        ],
                        [
                            'codigo' => '23-01-02',
                            'nombre' => 'Monagas',
                        ],
                    ],
                ],
                [
                    'codigo' => '23-02',
                    'nombre' => 'Baralt',
                    'parroquias' => [
                        [
                            'codigo' => '23-02-01',
                            'nombre' => 'San Timoteo',
                        ],
                        [
                            'codigo' => '23-02-02',
                            'nombre' => 'General Urdaneta',
                        ],
                        [
                            'codigo' => '23-02-03',
                            'nombre' => 'Libertador',
                        ],
                        [
                            'codigo' => '23-02-04',
                            'nombre' => 'Manuel Guanipa Matos',
                        ],
                        [
                            'codigo' => '23-02-05',
                            'nombre' => 'Marcelino Briceño',
                        ],
                        [
                            'codigo' => '23-02-06',
                            'nombre' => 'Pueblo Nuevo',
                        ],
                    ],
                ],
                [
                    'codigo' => '23-03',
                    'nombre' => 'Cabimas',
                    'parroquias' => [
                        [
                            'codigo' => '23-03-01',
                            'nombre' => 'Ambrosio',
                        ],
                        [
                            'codigo' => '23-03-02',
                            'nombre' => 'Carmen Herrera',
                        ],
                        [
                            'codigo' => '23-03-03',
                            'nombre' => 'Germán Ríos Linares',
                        ],
                        [
                            'codigo' => '23-03-04',
                            'nombre' => 'La Rosa',
                        ],
                        [
                            'codigo' => '23-03-05',
                            'nombre' => 'Jorge Hernández',
                        ],
                        [
                            'codigo' => '23-03-06',
                            'nombre' => 'Rómulo Betancourt',
                        ],
                        [
                            'codigo' => '23-03-07',
                            'nombre' => 'San Benito',
                        ],
                        [
                            'codigo' => '23-03-08',
                            'nombre' => 'Arístides Calvani',
                        ],
                        [
                            'codigo' => '23-03-09',
                            'nombre' => 'Punta Gorda',
                        ],
                    ],
                ],
                [
                    'codigo' => '23-04',
                    'nombre' => 'Catatumbo',
                    'parroquias' => [
                        [
                            'codigo' => '23-04-01',
                            'nombre' => 'Encontrados',
                        ],
                        [
                            'codigo' => '23-04-02',
                            'nombre' => 'Udón Pérez',
                        ],
                    ],
                ],
                [
                    'codigo' => '23-05',
                    'nombre' => 'Colón',
                    'parroquias' => [
                        [
                            'codigo' => '23-05-01',
                            'nombre' => 'San Carlos del Zulia',
                        ],
                        [
                            'codigo' => '23-05-02',
                            'nombre' => 'Moralito',
                        ],
                        [
                            'codigo' => '23-05-03',
                            'nombre' => 'Santa Bárbara',
                        ],
                        [
                            'codigo' => '23-05-04',
                            'nombre' => 'Santa Cruz del Zulia',
                        ],
                        [
                            'codigo' => '23-05-05',
                            'nombre' => 'Urribarri',
                        ],
                    ],
                ],
                [
                    'codigo' => '23-06',
                    'nombre' => 'Francisco Javier Pulgar',
                    'parroquias' => [
                        [
                            'codigo' => '23-06-01',
                            'nombre' => 'Simón Rodríguez',
                        ],
                        [
                            'codigo' => '23-06-02',
                            'nombre' => 'Carlos Quevedo',
                        ],
                        [
                            'codigo' => '23-06-03',
                            'nombre' => 'Francisco Javier Pulgar',
                        ],
                        [
                            'codigo' => '23-06-04',
                            'nombre' => 'Agustín Codazzi',
                        ],
                    ],
                ],
                [
                    'codigo' => '23-07',
                    'nombre' => 'Jesús Enrique Lossada',
                    'parroquias' => [
                        [
                            'codigo' => '23-07-01',
                            'nombre' => 'La Concepción',
                        ],
                        [
                            'codigo' => '23-07-02',
                            'nombre' => 'José Ramón Yepes',
                        ],
                        [
                            'codigo' => '23-07-03',
                            'nombre' => 'Mariano Parra León',
                        ],
                        [
                            'codigo' => '23-07-04',
                            'nombre' => 'San José',
                        ],
                    ],
                ],
                [
                    'codigo' => '23-08',
                    'nombre' => 'Jesús María Semprún',
                    'parroquias' => [
                        [
                            'codigo' => '23-08-01',
                            'nombre' => 'Jesús María Semprún',
                        ],
                        [
                            'codigo' => '23-08-02',
                            'nombre' => 'Barí',
                        ],
                    ],
                ],
                [
                    'codigo' => '23-09',
                    'nombre' => 'La Cañada de Urdaneta',
                    'parroquias' => [
                        [
                            'codigo' => '23-09-01',
                            'nombre' => 'Concepción',
                        ],
                        [
                            'codigo' => '23-09-02',
                            'nombre' => 'Andrés Bello',
                        ],
                        [
                            'codigo' => '23-09-03',
                            'nombre' => 'Chiquinquirá',
                        ],
                        [
                            'codigo' => '23-09-04',
                            'nombre' => 'El Carmelo',
                        ],
                        [
                            'codigo' => '23-09-05',
                            'nombre' => 'Potreritos',
                        ],
                    ],
                ],
                [
                    'codigo' => '23-10',
                    'nombre' => 'Lagunillas',
                    'parroquias' => [
                        [
                            'codigo' => '23-10-01',
                            'nombre' => 'Alonso de Ojeda',
                        ],
                        [
                            'codigo' => '23-10-02',
                            'nombre' => 'Libertad',
                        ],
                        [
                            'codigo' => '23-10-03',
                            'nombre' => 'Campo Lara',
                        ],
                        [
                            'codigo' => '23-10-04',
                            'nombre' => 'Eleazar López Contreras',
                        ],
                        [
                            'codigo' => '23-10-05',
                            'nombre' => 'Venezuela',
                        ],
                        [
                            'codigo' => '23-10-06',
                            'nombre' => 'El Danto',
                        ],
                    ],
                ],
                [
                    'codigo' => '23-11',
                    'nombre' => 'Machiques de Perijá',
                    'parroquias' => [
                        [
                            'codigo' => '23-11-01',
                            'nombre' => 'Libertad',
                        ],
                        [
                            'codigo' => '23-11-02',
                            'nombre' => 'Bartolomé de las Casas',
                        ],
                        [
                            'codigo' => '23-11-03',
                            'nombre' => 'Río Negro',
                        ],
                        [
                            'codigo' => '23-11-04',
                            'nombre' => 'San José de Perijá',
                        ],
                    ],
                ],
                [
                    'codigo' => '23-12',
                    'nombre' => 'Mara',
                    'parroquias' => [
                        [
                            'codigo' => '23-12-01',
                            'nombre' => 'San Rafael',
                        ],
                        [
                            'codigo' => '23-12-02',
                            'nombre' => 'La Sierrita',
                        ],
                        [
                            'codigo' => '23-12-03',
                            'nombre' => 'Las Parcelas',
                        ],
                        [
                            'codigo' => '23-12-04',
                            'nombre' => 'Luis de Vicente',
                        ],
                        [
                            'codigo' => '23-12-05',
                            'nombre' => 'Monseñor Marcos Sergio Godoy',
                        ],
                        [
                            'codigo' => '23-12-06',
                            'nombre' => 'Ricaurte',
                        ],
                        [
                            'codigo' => '23-12-07',
                            'nombre' => 'Tamare',
                        ],
                    ],
                ],
                [
                    'codigo' => '23-13',
                    'nombre' => 'Maracaibo',
                    'parroquias' => [
                        [
                            'codigo' => '23-13-01',
                            'nombre' => 'Antonio Borjas Romero',
                        ],
                        [
                            'codigo' => '23-13-02',
                            'nombre' => 'Bolívar',
                        ],
                        [
                            'codigo' => '23-13-03',
                            'nombre' => 'Cacique Mara',
                        ],
                        [
                            'codigo' => '23-13-04',
                            'nombre' => 'Caracciolo Parra Pérez',
                        ],
                        [
                            'codigo' => '23-13-05',
                            'nombre' => 'Cecilio Acosta',
                        ],
                        [
                            'codigo' => '23-13-06',
                            'nombre' => 'Cristo de Aranza',
                        ],
                        [
                            'codigo' => '23-13-07',
                            'nombre' => 'Coquivacoa',
                        ],
                        [
                            'codigo' => '23-13-08',
                            'nombre' => 'Chiquinquirá',
                        ],
                        [
                            'codigo' => '23-13-09',
                            'nombre' => 'Francisco Eugenio Bustamante',
                        ],
                        [
                            'codigo' => '23-13-10',
                            'nombre' => 'Idelfonso Vásquez',
                        ],
                        [
                            'codigo' => '23-13-11',
                            'nombre' => 'Juana de Ávila',
                        ],
                        [
                            'codigo' => '23-13-12',
                            'nombre' => 'Luis Hurtado Higuera',
                        ],
                        [
                            'codigo' => '23-13-13',
                            'nombre' => 'Manuel Dagnino',
                        ],
                        [
                            'codigo' => '23-13-14',
                            'nombre' => 'Olegario Villalobos',
                        ],
                        [
                            'codigo' => '23-13-15',
                            'nombre' => 'Raúl Leoni',
                        ],
                        [
                            'codigo' => '23-13-16',
                            'nombre' => 'Santa Lucía',
                        ],
                        [
                            'codigo' => '23-13-17',
                            'nombre' => 'Venancio Pulgar',
                        ],
                        [
                            'codigo' => '23-13-18',
                            'nombre' => 'San Isidro',
                        ],
                    ],
                ],
                [
                    'codigo' => '23-14',
                    'nombre' => 'Miranda',
                    'parroquias' => [
                        [
                            'codigo' => '23-14-01',
                            'nombre' => 'Altagracia',
                        ],
                        [
                            'codigo' => '23-14-02',
                            'nombre' => 'Ana María Campos',
                        ],
                        [
                            'codigo' => '23-14-03',
                            'nombre' => 'Faría',
                        ],
                        [
                            'codigo' => '23-14-04',
                            'nombre' => 'San Antonio',
                        ],
                        [
                            'codigo' => '23-14-05',
                            'nombre' => 'San José',
                        ],
                        [
                            'codigo' => '23-14-06',
                            'nombre' => 'José Antonio Chaves',
                        ],
                    ],
                ],
                [
                    'codigo' => '23-15',
                    'nombre' => 'Indígena Bolivariano Guajira',
                    'parroquias' => [
                        [
                            'codigo' => '23-15-01',
                            'nombre' => 'Sinamaica',
                        ],
                        [
                            'codigo' => '23-15-02',
                            'nombre' => 'Alta Guajira',
                        ],
                        [
                            'codigo' => '23-15-03',
                            'nombre' => 'Elías Sánchez Rubio',
                        ],
                        [
                            'codigo' => '23-15-04',
                            'nombre' => 'Guajira',
                        ],
                    ],
                ],
                [
                    'codigo' => '23-16',
                    'nombre' => 'Rosario de Perijá',
                    'parroquias' => [
                        [
                            'codigo' => '23-16-01',
                            'nombre' => 'El Rosario',
                        ],
                        [
                            'codigo' => '23-16-02',
                            'nombre' => 'Donaldo García',
                        ],
                        [
                            'codigo' => '23-16-03',
                            'nombre' => 'Sixto Zambrano',
                        ],
                    ],
                ],
                [
                    'codigo' => '23-17',
                    'nombre' => 'San Francisco',
                    'parroquias' => [
                        [
                            'codigo' => '23-17-01',
                            'nombre' => 'San Francisco',
                        ],
                        [
                            'codigo' => '23-17-02',
                            'nombre' => 'El Bajo',
                        ],
                        [
                            'codigo' => '23-17-03',
                            'nombre' => 'Domitila Flores',
                        ],
                        [
                            'codigo' => '23-17-04',
                            'nombre' => 'Francisco Ochoa',
                        ],
                        [
                            'codigo' => '23-17-05',
                            'nombre' => 'Los Cortijos',
                        ],
                        [
                            'codigo' => '23-17-06',
                            'nombre' => 'Marcial Hernández',
                        ],
                        [
                            'codigo' => '23-17-07',
                            'nombre' => 'José Domingo Rus',
                        ],
                    ],
                ],
                [
                    'codigo' => '23-18',
                    'nombre' => 'Santa Rita',
                    'parroquias' => [
                        [
                            'codigo' => '23-18-01',
                            'nombre' => 'Santa Rita',
                        ],
                        [
                            'codigo' => '23-18-02',
                            'nombre' => 'El Mene',
                        ],
                        [
                            'codigo' => '23-18-03',
                            'nombre' => 'José Cenovio Urribarri',
                        ],
                        [
                            'codigo' => '23-18-04',
                            'nombre' => 'Pedro Lucas Urribarri',
                        ],
                    ],
                ],
                [
                    'codigo' => '23-19',
                    'nombre' => 'Simón Bolívar',
                    'parroquias' => [
                        [
                            'codigo' => '23-19-01',
                            'nombre' => 'Manuel Manrique',
                        ],
                        [
                            'codigo' => '23-19-02',
                            'nombre' => 'Rafael María Baralt',
                        ],
                        [
                            'codigo' => '23-19-03',
                            'nombre' => 'Rafael Urdaneta',
                        ],
                    ],
                ],
                [
                    'codigo' => '23-20',
                    'nombre' => 'Sucre',
                    'parroquias' => [
                        [
                            'codigo' => '23-20-01',
                            'nombre' => 'Bobures',
                        ],
                        [
                            'codigo' => '23-20-02',
                            'nombre' => 'El Batey',
                        ],
                        [
                            'codigo' => '23-20-03',
                            'nombre' => 'Gibraltar',
                        ],
                        [
                            'codigo' => '23-20-04',
                            'nombre' => 'Heras',
                        ],
                        [
                            'codigo' => '23-20-05',
                            'nombre' => 'Monseñor Arturo Celestino Álvarez',
                        ],
                        [
                            'codigo' => '23-20-06',
                            'nombre' => 'Rómulo Gallegos',
                        ],
                    ],
                ],
                [
                    'codigo' => '23-21',
                    'nombre' => 'Valmore Rodríguez',
                    'parroquias' => [
                        [
                            'codigo' => '23-21-01',
                            'nombre' => 'La Victoria',
                        ],
                        [
                            'codigo' => '23-21-02',
                            'nombre' => 'Rafael Urdaneta',
                        ],
                        [
                            'codigo' => '23-21-03',
                            'nombre' => 'Raúl Cuenca',
                        ],
                    ],
                ],
            ],
        );
    }
}
