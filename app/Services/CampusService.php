<?php

namespace App\Services;

use App\Models\Campus;
use App\Models\SystemSetting;
use Illuminate\Database\Eloquent\Collection;

/**
 * Reads and updates the active campus configuration.
 * Lee y actualiza la configuraci?n de la sede activa.
 */
class CampusService
{
    public function getCurrentCampusId(): ?int
    {
        $value = SystemSetting::get('campus_id');

        return $value === null ? null : (int) $value;
    }

    public function getCurrentCampus(): ?Campus
    {
        $id = $this->getCurrentCampusId();

        return $id === null ? null : Campus::query()->find($id);
    }

    public function getCurrentCampusCode(): ?string
    {
        return SystemSetting::get('campus_code') ?? SystemSetting::get('nucleo_codigo');
    }

    public function getCurrentCampusFullName(): ?string
    {
        return SystemSetting::get('campus_full_name') ?? SystemSetting::get('nucleo_nombre_completo');
    }

    public function getCurrentCampusName(): ?string
    {
        return SystemSetting::get('campus_name') ?? SystemSetting::get('nucleo_nombre');
    }

    /** @return Collection<int, Campus> */
    public function getAllCampuses(): Collection
    {
        // EN: Do not cache models: a serialized entry from another version can
        // deserialize as __PHP_Incomplete_Class and break the request.
        // ES: No se cachean modelos: una entrada serializada de otra versi��n puede
        // deserializarse como __PHP_Incomplete_Class y romper la petici��n.
        return Campus::query()
            ->orderBy('name')
            ->get();
    }

    public function getTotalCampusesCount(): int
    {
        return $this->getAllCampuses()->count();
    }

    /** Verification code for generated documents. | C��digo de verificaci��n para documentos generados. */
    public function verificationCode(): string
    {
        $code = $this->getCurrentCampusCode() ?? 'LG';

        return $code.'-'.now()->format('YmdHis').'-'.strtoupper(bin2hex(random_bytes(3)));
    }

    /** @param array<string, mixed> $data */
    public function updateCampusConfig(array $data): void
    {
        $campus = Campus::query()->findOrFail((int) $data['campus_id']);

        SystemSetting::set('campus_id', $campus->id, 'campus');
        SystemSetting::set('campus_code', $campus->code, 'campus');
        SystemSetting::set('campus_name', $campus->name, 'campus');
        SystemSetting::set('campus_full_name', $campus->full_name, 'campus');
    }
}
