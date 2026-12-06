<?php

namespace Database\Seeders\States;

use Database\Seeders\Concerns\ManagesVenezuelaGeography;
use Illuminate\Database\Seeder;

/**
 * Siembra la entidad federal Bolívar con sus municipalities y parishes (dataset INE).
 */
class BolivarSeeder extends Seeder
{
    use ManagesVenezuelaGeography;

    public function run(): void
    {
        $this->seedFederalEntity(
            codigo: 'BOL',
            nombre: 'Bolívar',
            capital: 'Ciudad Bolívar',
            municipalities: [
                [
                    'codigo' => '07-01',
                    'nombre' => 'Caroní',
                    'parroquias' => [
                        [
                            'codigo' => '07-01-01',
                            'nombre' => 'Cachamay',
                        ],
                        [
                            'codigo' => '07-01-02',
                            'nombre' => 'Chirica',
                        ],
                        [
                            'codigo' => '07-01-03',
                            'nombre' => 'Dalla Costa',
                        ],
                        [
                            'codigo' => '07-01-04',
                            'nombre' => 'Once de Abril',
                        ],
                        [
                            'codigo' => '07-01-05',
                            'nombre' => 'Simón Bolívar',
                        ],
                        [
                            'codigo' => '07-01-06',
                            'nombre' => 'Unare',
                        ],
                        [
                            'codigo' => '07-01-07',
                            'nombre' => 'Universidad',
                        ],
                        [
                            'codigo' => '07-01-08',
                            'nombre' => 'Vista al Sol',
                        ],
                        [
                            'codigo' => '07-01-09',
                            'nombre' => 'Pozo Verde',
                        ],
                        [
                            'codigo' => '07-01-10',
                            'nombre' => 'Yocoima',
                        ],
                        [
                            'codigo' => '07-01-11',
                            'nombre' => 'Cinco de Julio',
                        ],
                    ],
                ],
                [
                    'codigo' => '07-02',
                    'nombre' => 'Cedeño',
                    'parroquias' => [
                        [
                            'codigo' => '07-02-01',
                            'nombre' => 'Sección Capital Cedeño',
                        ],
                        [
                            'codigo' => '07-02-02',
                            'nombre' => 'Altagracia',
                        ],
                        [
                            'codigo' => '07-02-03',
                            'nombre' => 'Ascensión Farreras',
                        ],
                        [
                            'codigo' => '07-02-04',
                            'nombre' => 'Guaniamo',
                        ],
                        [
                            'codigo' => '07-02-05',
                            'nombre' => 'La Urbana',
                        ],
                        [
                            'codigo' => '07-02-06',
                            'nombre' => 'Pijiguaos',
                        ],
                    ],
                ],
                [
                    'codigo' => '07-03',
                    'nombre' => 'El Callao',
                    'parroquias' => [],
                ],
                [
                    'codigo' => '07-04',
                    'nombre' => 'Gran Sabana',
                    'parroquias' => [
                        [
                            'codigo' => '07-04-01',
                            'nombre' => 'Sección Capital Gran Sabana',
                        ],
                        [
                            'codigo' => '07-04-02',
                            'nombre' => 'Ikabarú',
                        ],
                    ],
                ],
                [
                    'codigo' => '07-05',
                    'nombre' => 'Heres',
                    'parroquias' => [
                        [
                            'codigo' => '07-05-01',
                            'nombre' => 'Agua Salada',
                        ],
                        [
                            'codigo' => '07-05-02',
                            'nombre' => 'Catedral',
                        ],
                        [
                            'codigo' => '07-05-03',
                            'nombre' => 'José Antonio Páez',
                        ],
                        [
                            'codigo' => '07-05-04',
                            'nombre' => 'La Sabanita',
                        ],
                        [
                            'codigo' => '07-05-05',
                            'nombre' => 'Marhuanta',
                        ],
                        [
                            'codigo' => '07-05-06',
                            'nombre' => 'Vista Hermosa',
                        ],
                        [
                            'codigo' => '07-05-07',
                            'nombre' => 'Orinoco',
                        ],
                        [
                            'codigo' => '07-05-08',
                            'nombre' => 'Panapana',
                        ],
                        [
                            'codigo' => '07-05-09',
                            'nombre' => 'Zea',
                        ],
                    ],
                ],
                [
                    'codigo' => '07-06',
                    'nombre' => 'Piar',
                    'parroquias' => [
                        [
                            'codigo' => '07-06-01',
                            'nombre' => 'Sección Capital Piar',
                        ],
                        [
                            'codigo' => '07-06-02',
                            'nombre' => 'Andrés Eloy Blanco',
                        ],
                        [
                            'codigo' => '07-06-03',
                            'nombre' => 'Pedro Cova',
                        ],
                    ],
                ],
                [
                    'codigo' => '07-07',
                    'nombre' => 'Bolivariano Angostura',
                    'parroquias' => [
                        [
                            'codigo' => '07-07-01',
                            'nombre' => 'Sección Capital Angostura',
                        ],
                        [
                            'codigo' => '07-07-02',
                            'nombre' => 'Barceloneta',
                        ],
                        [
                            'codigo' => '07-07-03',
                            'nombre' => 'San Francisco',
                        ],
                        [
                            'codigo' => '07-07-04',
                            'nombre' => 'Santa Bárbara',
                        ],
                    ],
                ],
                [
                    'codigo' => '07-08',
                    'nombre' => 'Roscio',
                    'parroquias' => [
                        [
                            'codigo' => '07-08-01',
                            'nombre' => 'Sección Capital Roscio',
                        ],
                        [
                            'codigo' => '07-08-02',
                            'nombre' => 'Salom',
                        ],
                    ],
                ],
                [
                    'codigo' => '07-09',
                    'nombre' => 'Sifontes',
                    'parroquias' => [
                        [
                            'codigo' => '07-09-01',
                            'nombre' => 'Sección Capital Sifontes',
                        ],
                        [
                            'codigo' => '07-09-02',
                            'nombre' => 'Dalla Costa',
                        ],
                        [
                            'codigo' => '07-09-03',
                            'nombre' => 'San Isidro',
                        ],
                    ],
                ],
                [
                    'codigo' => '07-10',
                    'nombre' => 'Sucre',
                    'parroquias' => [
                        [
                            'codigo' => '07-10-01',
                            'nombre' => 'Sección Capital Sucre',
                        ],
                        [
                            'codigo' => '07-10-02',
                            'nombre' => 'Aripao',
                        ],
                        [
                            'codigo' => '07-10-03',
                            'nombre' => 'Guarataro',
                        ],
                        [
                            'codigo' => '07-10-04',
                            'nombre' => 'Las Majadas',
                        ],
                        [
                            'codigo' => '07-10-05',
                            'nombre' => 'Moitaco',
                        ],
                    ],
                ],
                [
                    'codigo' => '07-11',
                    'nombre' => 'Padre Pedro Chien',
                    'parroquias' => [],
                ],
            ],
        );
    }
}
