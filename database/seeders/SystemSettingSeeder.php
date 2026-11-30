<?php

namespace Database\Seeders;

use App\Models\SystemSetting;
use Illuminate\Database\Seeder;

class SystemSettingSeeder extends Seeder
{
    public function run(): void
    {
        $settings = [
            ['key' => 'nucleo_id', 'value' => '1', 'type' => 'integer', 'group' => 'nucleo', 'description' => 'Núcleo activo por defecto'],
            ['key' => 'nucleo_codigo', 'value' => 'LG', 'type' => 'string', 'group' => 'nucleo', 'description' => 'Código del núcleo activo'],
            ['key' => 'nucleo_nombre', 'value' => 'La Guaira', 'type' => 'string', 'group' => 'nucleo', 'description' => 'Nombre corto del núcleo activo'],
            ['key' => 'nucleo_nombre_completo', 'value' => 'EA La Guaira', 'type' => 'string', 'group' => 'nucleo', 'description' => 'Entidad Académica del núcleo activo'],
            ['key' => 'setup_configured', 'value' => '1', 'type' => 'boolean', 'group' => 'setup', 'description' => 'Indica que la instancia ya fue configurada'],
        ];

        foreach ($settings as $setting) {
            SystemSetting::query()->updateOrCreate(
                ['key' => $setting['key']],
                $setting,
            );
        }
    }
}
