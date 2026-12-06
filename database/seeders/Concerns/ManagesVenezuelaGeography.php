<?php

namespace Database\Seeders\Concerns;

use App\Models\Municipality;
use App\Models\Parish;
use App\Models\State;

/**
 * Seeds Venezuelan geography (INE) idempotently.
 * Siembra de forma idempotente la geograf?a venezolana (INE).
 *
 * Reused by individual seeders for each federal entity in Database\Seeders\States.
 * Reutilizado por los seeders individuales de cada entidad federal en Database\Seeders\States.
 */
trait ManagesVenezuelaGeography
{
    /**
     * Inserts or updates in cascade a federal entity, its municipalities and parishes.
     * Inserta o actualiza en cascada una entidad federal, sus municipios y parroquias.
     *
     * @param  array<int, array<string, mixed>>  $municipalities
     */
    protected function seedFederalEntity(string $codigo, string $nombre, string $capital, array $municipalities): void
    {
        $state = State::query()->updateOrCreate(
            ['code' => $codigo],
            ['name' => $nombre],
        );

        foreach ($municipalities as $municipality) {
            $municipalityCode = (string) ($municipality['code'] ?? $municipality['codigo'] ?? '');
            $municipalityName = (string) ($municipality['name'] ?? $municipality['nombre'] ?? '');

            $municipalityModel = Municipality::query()->updateOrCreate(
                ['code' => $municipalityCode],
                [
                    'state_id' => $state->id,
                    'name' => $municipalityName,
                ],
            );

            $parishes = $municipality['parishes'] ?? $municipality['parroquias'] ?? [];
            foreach ($parishes as $parish) {
                $parishCode = (string) ($parish['code'] ?? $parish['codigo'] ?? '');
                $parishName = (string) ($parish['name'] ?? $parish['nombre'] ?? '');

                Parish::query()->updateOrCreate(
                    ['code' => $parishCode],
                    [
                        'municipality_id' => $municipalityModel->id,
                        'name' => $parishName,
                    ],
                );
            }
        }
    }
}
