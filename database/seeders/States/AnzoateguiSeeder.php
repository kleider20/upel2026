<?php

namespace Database\Seeders\States;

use Database\Seeders\Concerns\ManagesVenezuelaGeography;
use Illuminate\Database\Seeder;

/**
 * Siembra la entidad federal Anzoátegui con sus municipalities y parishes (dataset INE).
 */
class AnzoateguiSeeder extends Seeder
{
    use ManagesVenezuelaGeography;

    public function run(): void
    {
        $this->seedFederalEntity(
            codigo: 'ANZ',
            nombre: 'Anzoátegui',
            capital: 'Barcelona',
            municipalities: [
                [
                    'codigo' => '03-01',
                    'nombre' => 'Anaco',
                    'parroquias' => [
                        [
                            'codigo' => '03-01-01',
                            'nombre' => 'Anaco',
                        ],
                        [
                            'codigo' => '03-01-02',
                            'nombre' => 'San Joaquín',
                        ],
                        [
                            'codigo' => '03-01-03',
                            'nombre' => 'Buena Vista',
                        ],
                    ],
                ],
                [
                    'codigo' => '03-02',
                    'nombre' => 'Aragua',
                    'parroquias' => [
                        [
                            'codigo' => '03-02-01',
                            'nombre' => 'Aragua',
                        ],
                        [
                            'codigo' => '03-02-02',
                            'nombre' => 'Cachipo',
                        ],
                    ],
                ],
                [
                    'codigo' => '03-03',
                    'nombre' => 'Fernando de Peñalver',
                    'parroquias' => [
                        [
                            'codigo' => '03-03-01',
                            'nombre' => 'Fernando de Peñalver',
                        ],
                        [
                            'codigo' => '03-03-02',
                            'nombre' => 'San Miguel',
                        ],
                        [
                            'codigo' => '03-03-03',
                            'nombre' => 'Sucre',
                        ],
                    ],
                ],
                [
                    'codigo' => '03-04',
                    'nombre' => 'Francisco del Carmen Carvajal',
                    'parroquias' => [
                        [
                            'codigo' => '03-04-01',
                            'nombre' => 'Francisco del Carmen Carvajal',
                        ],
                        [
                            'codigo' => '03-04-02',
                            'nombre' => 'Santa Bárbara',
                        ],
                    ],
                ],
                [
                    'codigo' => '03-05',
                    'nombre' => 'Francisco de Miranda',
                    'parroquias' => [
                        [
                            'codigo' => '03-05-01',
                            'nombre' => 'Francisco de Miranda',
                        ],
                        [
                            'codigo' => '03-05-02',
                            'nombre' => 'Atapirire',
                        ],
                        [
                            'codigo' => '03-05-03',
                            'nombre' => 'Boca del Pao',
                        ],
                        [
                            'codigo' => '03-05-04',
                            'nombre' => 'El Pao',
                        ],
                        [
                            'codigo' => '03-05-05',
                            'nombre' => 'Múcura',
                        ],
                    ],
                ],
                [
                    'codigo' => '03-06',
                    'nombre' => 'Guanta',
                    'parroquias' => [
                        [
                            'codigo' => '03-06-01',
                            'nombre' => 'Guanta',
                        ],
                        [
                            'codigo' => '03-06-02',
                            'nombre' => 'Chorrerón',
                        ],
                    ],
                ],
                [
                    'codigo' => '03-07',
                    'nombre' => 'Independencia',
                    'parroquias' => [
                        [
                            'codigo' => '03-07-01',
                            'nombre' => 'Independencia',
                        ],
                        [
                            'codigo' => '03-07-02',
                            'nombre' => 'Mamo',
                        ],
                    ],
                ],
                [
                    'codigo' => '03-08',
                    'nombre' => 'Juan Antonio Sotillo',
                    'parroquias' => [
                        [
                            'codigo' => '03-08-01',
                            'nombre' => 'Puerto La Cruz',
                        ],
                        [
                            'codigo' => '03-08-02',
                            'nombre' => 'Pozuelos',
                        ],
                    ],
                ],
                [
                    'codigo' => '03-09',
                    'nombre' => 'Juan Manuel Cajigal',
                    'parroquias' => [
                        [
                            'codigo' => '03-09-01',
                            'nombre' => 'Juan Manuel Cajigal',
                        ],
                        [
                            'codigo' => '03-09-02',
                            'nombre' => 'San Pablo',
                        ],
                    ],
                ],
                [
                    'codigo' => '03-10',
                    'nombre' => 'José Gregorio Monagas',
                    'parroquias' => [
                        [
                            'codigo' => '03-10-01',
                            'nombre' => 'José Gregorio Monagas',
                        ],
                        [
                            'codigo' => '03-10-02',
                            'nombre' => 'Piar',
                        ],
                        [
                            'codigo' => '03-10-03',
                            'nombre' => 'San Diego de Cabrutica',
                        ],
                        [
                            'codigo' => '03-10-04',
                            'nombre' => 'Santa Clara',
                        ],
                        [
                            'codigo' => '03-10-05',
                            'nombre' => 'Uverito',
                        ],
                        [
                            'codigo' => '03-10-06',
                            'nombre' => 'Zuata',
                        ],
                    ],
                ],
                [
                    'codigo' => '03-11',
                    'nombre' => 'Libertad',
                    'parroquias' => [
                        [
                            'codigo' => '03-11-01',
                            'nombre' => 'Libertad',
                        ],
                        [
                            'codigo' => '03-11-02',
                            'nombre' => 'El Carito',
                        ],
                        [
                            'codigo' => '03-11-03',
                            'nombre' => 'Santa Inés',
                        ],
                    ],
                ],
                [
                    'codigo' => '03-12',
                    'nombre' => 'Manuel Ezequiel Bruzual',
                    'parroquias' => [
                        [
                            'codigo' => '03-12-01',
                            'nombre' => 'Manuel Ezequiel Bruzual',
                        ],
                        [
                            'codigo' => '03-12-02',
                            'nombre' => 'Guanape',
                        ],
                        [
                            'codigo' => '03-12-03',
                            'nombre' => 'Sabana de Uchire',
                        ],
                    ],
                ],
                [
                    'codigo' => '03-13',
                    'nombre' => 'Pedro María Fréites',
                    'parroquias' => [
                        [
                            'codigo' => '03-13-01',
                            'nombre' => 'Pedro María Fréites',
                        ],
                        [
                            'codigo' => '03-13-02',
                            'nombre' => 'Libertador',
                        ],
                        [
                            'codigo' => '03-13-03',
                            'nombre' => 'Santa Rosa',
                        ],
                        [
                            'codigo' => '03-13-04',
                            'nombre' => 'Urica',
                        ],
                    ],
                ],
                [
                    'codigo' => '03-14',
                    'nombre' => 'Píritu',
                    'parroquias' => [
                        [
                            'codigo' => '03-14-01',
                            'nombre' => 'Capital Píritu',
                        ],
                        [
                            'codigo' => '03-14-02',
                            'nombre' => 'San Francisco',
                        ],
                    ],
                ],
                [
                    'codigo' => '03-15',
                    'nombre' => 'San José de Guanipa',
                    'parroquias' => [],
                ],
                [
                    'codigo' => '03-16',
                    'nombre' => 'San Juan de Capistrano',
                    'parroquias' => [
                        [
                            'codigo' => '03-16-01',
                            'nombre' => 'San Juan de Capistrano',
                        ],
                        [
                            'codigo' => '03-16-02',
                            'nombre' => 'Boca de Chávez',
                        ],
                    ],
                ],
                [
                    'codigo' => '03-17',
                    'nombre' => 'Santa Ana',
                    'parroquias' => [
                        [
                            'codigo' => '03-17-01',
                            'nombre' => 'Santa Ana',
                        ],
                        [
                            'codigo' => '03-17-02',
                            'nombre' => 'Pueblo Nuevo',
                        ],
                    ],
                ],
                [
                    'codigo' => '03-18',
                    'nombre' => 'Simón Bolívar',
                    'parroquias' => [
                        [
                            'codigo' => '03-18-01',
                            'nombre' => 'El Carmen',
                        ],
                        [
                            'codigo' => '03-18-02',
                            'nombre' => 'San Cristóbal',
                        ],
                        [
                            'codigo' => '03-18-03',
                            'nombre' => 'Bergantín',
                        ],
                        [
                            'codigo' => '03-18-04',
                            'nombre' => 'Caigua',
                        ],
                        [
                            'codigo' => '03-18-05',
                            'nombre' => 'El Pilar',
                        ],
                        [
                            'codigo' => '03-18-06',
                            'nombre' => 'Naricual',
                        ],
                    ],
                ],
                [
                    'codigo' => '03-19',
                    'nombre' => 'Simón Rodríguez',
                    'parroquias' => [
                        [
                            'codigo' => '03-19-01',
                            'nombre' => 'Edmundo Barrios',
                        ],
                        [
                            'codigo' => '03-19-02',
                            'nombre' => 'Miguel Otero Silva',
                        ],
                    ],
                ],
                [
                    'codigo' => '03-20',
                    'nombre' => 'Sir Arthur Mc Gregor',
                    'parroquias' => [
                        [
                            'codigo' => '03-20-01',
                            'nombre' => 'Sir Arthur Mc Gregor',
                        ],
                        [
                            'codigo' => '03-20-02',
                            'nombre' => 'Tomás Alfaro Calatrava',
                        ],
                    ],
                ],
                [
                    'codigo' => '03-21',
                    'nombre' => 'Diego Bautista Urbaneja',
                    'parroquias' => [
                        [
                            'codigo' => '03-21-01',
                            'nombre' => 'Diego Bautista Urbaneja',
                        ],
                        [
                            'codigo' => '03-21-02',
                            'nombre' => 'El Morro',
                        ],
                    ],
                ],
            ],
        );
    }
}
