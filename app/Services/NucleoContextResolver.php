<?php

namespace App\Services;

use App\Models\Nucleo;
use Illuminate\Http\Request;

/**
 * Resuelve el núcleo activo de cada request sin leer variables de entorno.
 */
class NucleoContextResolver
{
    private ?int $nucleoId = null;

    private bool $seesAll = false;

    public function resolve(Request $request): void
    {
        $user = $request->user();

        if ($user?->sees_all_nucleos) {
            $this->seesAll = true;
            $this->nucleoId = null;

            return;
        }

        if ($request->is('nucleos/*')) {
            $slug = $request->route('nucleo');
            $nucleo = is_string($slug)
                ? Nucleo::query()->where('slug', $slug)->where('activo', true)->first()
                : null;

            $this->nucleoId = $nucleo?->id;
            $this->seesAll = false;

            return;
        }

        if ($user !== null) {
            $this->nucleoId = $user->nucleo_id;
            $this->seesAll = false;

            return;
        }

        // La landing matriz muestra información de todos los núcleos.
        $this->nucleoId = null;
        $this->seesAll = true;
    }

    /** Permite ver todos los núcleos (admin matriz). */
    public function seeAll(): void
    {
        $this->seesAll = true;
        $this->nucleoId = null;
    }

    /** Fija el contexto de forma explícita (útil en pruebas y comandos). */
    public function useNucleo(int $nucleoId): void
    {
        $this->nucleoId = $nucleoId;
        $this->seesAll = false;
    }

    public function currentId(): ?int
    {
        return $this->nucleoId;
    }

    public function seesAll(): bool
    {
        return $this->seesAll;
    }
}
