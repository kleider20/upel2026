<?php

namespace App\Services;

use App\Models\Nucleo;
use App\Models\SystemSetting;
use Illuminate\Database\Eloquent\Collection;

class NucleoService
{
    public function getCurrentNucleoId(): ?int
    {
        $value = SystemSetting::get('nucleo_id');

        return $value === null ? null : (int) $value;
    }

    public function getCurrentNucleo(): ?Nucleo
    {
        $id = $this->getCurrentNucleoId();

        return $id === null ? null : Nucleo::query()->find($id);
    }

    public function getCurrentNucleoCodigo(): ?string
    {
        return SystemSetting::get('nucleo_codigo');
    }

    public function getCurrentNucleoNombreCompleto(): ?string
    {
        return SystemSetting::get('nucleo_nombre_completo');
    }

    public function getCurrentNucleoNombre(): ?string
    {
        return SystemSetting::get('nucleo_nombre');
    }

    /** @return Collection<int, Nucleo> */
    public function getAllNucleos(): Collection
    {
        // No se cachean modelos: una entrada serializada de otra versión puede
        // deserializarse como __PHP_Incomplete_Class y romper la petición.
        return Nucleo::query()
            ->orderBy('nombre')
            ->get();
    }

    public function getTotalNucleosCount(): int
    {
        return $this->getAllNucleos()->count();
    }

    /** Código de verificación para documentos generados. */
    public function verificationCode(): string
    {
        $codigo = $this->getCurrentNucleoCodigo() ?? 'LG';

        return $codigo.'-'.now()->format('YmdHis').'-'.strtoupper(bin2hex(random_bytes(3)));
    }

    /** @param array<string, mixed> $data */
    public function updateNucleoConfig(array $data): void
    {
        $nucleo = Nucleo::query()->findOrFail((int) $data['nucleo_id']);

        SystemSetting::set('nucleo_id', $nucleo->id, 'nucleo');
        SystemSetting::set('nucleo_codigo', $nucleo->codigo, 'nucleo');
        SystemSetting::set('nucleo_nombre', $nucleo->nombre, 'nucleo');
        SystemSetting::set('nucleo_nombre_completo', $nucleo->nombre_completo, 'nucleo');
    }
}
