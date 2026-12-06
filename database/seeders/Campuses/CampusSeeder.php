<?php

namespace Database\Seeders\Campuses;

use App\Models\Campus;
use App\Models\Municipality;
use App\Models\Parish;
use App\Models\State;
use Illuminate\Database\Seeder;

/**
 * Seeds demo campuses (non-production).
 * Siembra sedes de demostraci?n (no producci?n).
 */
class CampusSeeder extends Seeder
{
    public function run(): void
    {
        // Demo data only: NOT used in production (see CoreSeeder).
        // Datos de demostraci?n: NO se usan en producci?n (ver CoreSeeder).
        $campuses = [
            ['code' => 'LG', 'name' => 'La Guaira', 'full_name' => 'EA La Guaira', 'slug' => 'la-guaira', 'state' => 'La Guaira', 'municipality' => 'Vargas', 'parish' => 'Macuto'],
            ['code' => 'CR', 'name' => 'Caracas', 'full_name' => 'EA Caracas', 'slug' => 'caracas', 'state' => 'Distrito Capital', 'municipality' => 'Bolivariano Libertador', 'parish' => 'El Recreo'],
            ['code' => 'MR', 'name' => 'Miranda', 'full_name' => 'EA Miranda', 'slug' => 'miranda', 'state' => 'Miranda', 'municipality' => 'Bolivariano Guaicaipuro', 'parish' => 'Los Teques'],
            ['code' => 'BAR', 'name' => 'Barquisimeto', 'full_name' => 'EA Barquisimeto', 'slug' => 'barquisimeto', 'state' => 'Lara', 'municipality' => 'Iribarren', 'parish' => 'Catedral'],
            ['code' => 'MON', 'name' => 'Matur?n', 'full_name' => 'EA Matur?n', 'slug' => 'maturin', 'state' => 'Monagas', 'municipality' => 'Matur?n', 'parish' => 'Matur?n'],
            ['code' => 'PUO', 'name' => 'Puerto Ordaz', 'full_name' => 'EA Puerto Ordaz', 'slug' => 'puerto-ordaz', 'state' => 'Bol?var', 'municipality' => 'Caron?', 'parish' => 'Cachamay'],
        ];

        foreach ($campuses as $campus) {
            $state = State::query()->where('name', $campus['state'])->first();
            $municipality = $state === null ? null : Municipality::query()
                ->where('state_id', $state->id)
                ->where('name', $campus['municipality'])
                ->first();
            $parish = $municipality === null ? null : Parish::query()
                ->where('municipality_id', $municipality->id)
                ->where('name', $campus['parish'])
                ->first();

            $created = Campus::query()->updateOrCreate(
                ['code' => $campus['code']],
                [
                    'name' => $campus['name'],
                    'full_name' => $campus['full_name'],
                    'slug' => $campus['slug'],
                    'state_id' => $state?->id,
                    'municipality_id' => $municipality?->id,
                    'parish_id' => $parish?->id,
                    'is_active' => true,
                ],
            );

            // One principal campus per state.
            // Un solo n?cleo principal por estado.
            if ($state !== null && $state->principal_campus_id === null) {
                $state->forceFill(['principal_campus_id' => $created->id])->save();
            }
        }
    }
}
