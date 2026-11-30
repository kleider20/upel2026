<?php

namespace Database\Seeders;

use App\Models\Nucleo;
use Illuminate\Database\Seeder;

class NucleoSeeder extends Seeder
{
    public function run(): void
    {
        $nucleos = [
            ['codigo' => 'LG', 'nombre' => 'La Guaira', 'nombre_completo' => 'EA La Guaira', 'slug' => 'la-guaira', 'tipo' => 'principal'],
            ['codigo' => 'CR', 'nombre' => 'Caracas', 'nombre_completo' => 'EA Caracas', 'slug' => 'caracas', 'tipo' => 'principal'],
            ['codigo' => 'MR', 'nombre' => 'Miranda', 'nombre_completo' => 'EA Miranda', 'slug' => 'miranda', 'tipo' => 'principal'],
            ['codigo' => 'BAR', 'nombre' => 'Barquisimeto', 'nombre_completo' => 'EA Barquisimeto', 'slug' => 'barquisimeto', 'tipo' => 'principal'],
            ['codigo' => 'MON', 'nombre' => 'Maturín', 'nombre_completo' => 'EA Maturín', 'slug' => 'maturin', 'tipo' => 'principal'],
            ['codigo' => 'PUO', 'nombre' => 'Puerto Ordaz', 'nombre_completo' => 'EA Puerto Ordaz', 'slug' => 'puerto-ordaz', 'tipo' => 'principal'],
        ];

        foreach ($nucleos as $nucleo) {
            Nucleo::query()->updateOrCreate(
                ['codigo' => $nucleo['codigo']],
                [...$nucleo, 'activo' => true],
            );
        }
    }
}
