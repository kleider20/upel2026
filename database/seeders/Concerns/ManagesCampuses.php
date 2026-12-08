<?php

namespace Database\Seeders\Concerns;

use App\Models\Campus;
use App\Models\Municipality;
use App\Models\Parish;
use App\Models\State;

/**
 * EN: Shared idempotent helpers for campus (sede) seeders.
 * ES: Ayudantes idempotentes compartidos para seeders de sedes (campus).
 */
trait ManagesCampuses
{
    /**
     * EN: Create or update a campus and optionally mark it as the state's principal campus.
     * ES: Crea o actualiza una sede y opcionalmente la marca como sede principal del estado.
     *
     * @param  array<string, mixed>  $data
     */
    protected function seedCampus(array $data, bool $isPrincipalForState = false): Campus
    {
        $state = $this->resolveGeoState($data['state'] ?? null, $data['state_code'] ?? null);
        $municipality = $this->resolveGeoMunicipality($state, $data['municipality'] ?? null, $data['municipality_code'] ?? null);
        $parish = $this->resolveGeoParish($municipality, $data['parish'] ?? null, $data['parish_code'] ?? null);

        $campus = Campus::query()->updateOrCreate(
            ['code' => $data['code']],
            [
                'name' => $data['name'],
                'full_name' => $data['full_name'] ?? $data['name'],
                'slug' => $data['slug'] ?? str($data['name'])->slug()->toString(),
                'state_id' => $state?->id,
                'municipality_id' => $municipality?->id,
                'parish_id' => $parish?->id,
                'phone' => $data['phone'] ?? null,
                'contact_email' => $data['contact_email'] ?? null,
                'address' => $data['address'] ?? null,
                'schedule' => $data['schedule'] ?? null,
                'is_active' => $data['is_active'] ?? true,
                'is_master' => $data['is_master'] ?? false,
            ],
        );

        // EN: Assign principal campus per state only when requested (or keep existing assignment).
        // ES: Asigna la sede principal por estado solo cuando se solicita (o conserva la ya asignada).
        if ($isPrincipalForState && $state !== null && $state->principal_campus_id === null) {
            $state->forceFill(['principal_campus_id' => $campus->id])->save();
        }

        return $campus;
    }

    /**
     * EN: Resolve a state by code or name.
     * ES: Resuelve un estado por código o nombre.
     */
    private function resolveGeoState(?string $name, ?string $code = null): ?State
    {
        if ($code !== null) {
            $state = State::query()->where('code', $code)->first();
            if ($state !== null) {
                return $state;
            }
        }

        if ($name === null) {
            return null;
        }

        return State::query()->where('name', $name)->first()
            ?? State::query()->where('name', 'like', '%'.$name.'%')->first()
            ?? State::query()->where('name', 'like', $this->fuzzyLike($name))->first();
    }

    /**
     * EN: Resolve a municipality by code or name within a state.
     * ES: Resuelve un municipio por código o nombre dentro de un estado.
     */
    private function resolveGeoMunicipality(?State $state, ?string $name, ?string $code = null): ?Municipality
    {
        if ($state === null) {
            return null;
        }

        $query = Municipality::query()->where('state_id', $state->id);

        if ($code !== null) {
            $municipality = (clone $query)->where('code', $code)->first();
            if ($municipality !== null) {
                return $municipality;
            }
        }

        if ($name === null) {
            return null;
        }

        return (clone $query)->where('name', $name)->first()
            ?? (clone $query)->where('name', 'like', '%'.$name.'%')->first()
            ?? (clone $query)->where('name', 'like', $this->fuzzyLike($name))->first();
    }

    /**
     * EN: Resolve a parish by code or name within a municipality.
     * ES: Resuelve una parroquia por código o nombre dentro de un municipio.
     */
    private function resolveGeoParish(?Municipality $municipality, ?string $name, ?string $code = null): ?Parish
    {
        if ($municipality === null) {
            return null;
        }

        $query = Parish::query()->where('municipality_id', $municipality->id);

        if ($code !== null) {
            $parish = (clone $query)->where('code', $code)->first();
            if ($parish !== null) {
                return $parish;
            }
        }

        if ($name === null) {
            return null;
        }

        return (clone $query)->where('name', $name)->first()
            ?? (clone $query)->where('name', 'like', '%'.$name.'%')->first()
            ?? (clone $query)->where('name', 'like', $this->fuzzyLike($name))->first();
    }

    /**
     * EN: Build a LIKE pattern tolerant to accent differences.
     * ES: Construye un patrón LIKE tolerante a diferencias de acentos.
     */
    private function fuzzyLike(string $value): string
    {
        $pattern = preg_replace('/[áéíóúñÁÉÍÓÚÑüÜ]/u', '%', $value);

        return '%'.trim((string) $pattern, '%').'%';
    }
}
