<?php

namespace Database\Seeders\System;

use App\Models\SystemSetting;
use Illuminate\Database\Seeder;

class SystemSettingSeeder extends Seeder
{
    public function run(): void
    {
        $settings = [
            ['key' => 'campus_id', 'value' => '1', 'type' => 'integer', 'group' => 'campus', 'description' => 'Sede activa por defecto'],
            ['key' => 'campus_code', 'value' => 'LG', 'type' => 'string', 'group' => 'campus', 'description' => 'Código de la sede activa'],
            ['key' => 'campus_name', 'value' => 'La Guaira', 'type' => 'string', 'group' => 'campus', 'description' => 'Nombre corto de la sede activa'],
            ['key' => 'campus_full_name', 'value' => 'EA La Guaira', 'type' => 'string', 'group' => 'campus', 'description' => 'Entidad académica de la sede activa'],
        ];

        foreach ($settings as $setting) {
            SystemSetting::query()->updateOrCreate(
                ['key' => $setting['key']],
                $setting,
            );
        }
    }
}
