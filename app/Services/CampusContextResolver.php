<?php

namespace App\Services;

use App\Models\Campus;
use Illuminate\Http\Request;

/**
 * Resolves the active campus (nucleo) for each request without reading env vars.
 * Resuelve el núcleo activo de cada request sin leer variables de entorno.
 *
 * Multi-campus isolation rule / Regla de aislamiento multi-sede:
 * - super admin / matrix users (sees_all_campuses) can see all campuses.
 * - /nucleos/* routes resolve campus by slug.
 * - regular users are scoped to their own campus_id.
 * - matrix landing has no campus context and sees all.
 * - usuarios matriz (sees_all_campuses) ven todas las sedes.
 * - rutas /nucleos/* resuelven la sede por slug.
 * - usuarios regulares quedan aislados a su campus_id.
 * - la landing matriz no tiene contexto de sede y ve todas.
 */
/**
 * Holds the resolved campus context for the current execution.
 * Mantiene el contexto de sede resuelto para la ejecuci?n actual.
 */
class CampusContextResolver
{
    private ?int $nucleoId = null;

    private bool $seesAll = false;

    public function resolve(Request $request): void
    {
        $user = $request->user();

        if ($user?->sees_all_campuses) {
            $this->seesAll = true;
            $this->nucleoId = null;

            return;
        }

        if ($request->is('nucleos/*')) {
            $slug = $request->route('campus');
            $campus = is_string($slug)
                ? Campus::query()->where('slug', $slug)->where('is_active', true)->first()
                : null;

            $this->nucleoId = $campus?->id;
            $this->seesAll = false;

            return;
        }

        if ($user !== null) {
            $this->nucleoId = $user->campus_id;
            $this->seesAll = false;

            return;
        }

        // Matrix landing shows information for all campuses.
        // La landing matriz muestra información de todos los núcleos.
        $this->nucleoId = null;
        $this->seesAll = true;
    }

    /** Allows viewing all campuses (matrix admin). | Permite ver todos los núcleos (admin matriz). */
    public function seeAll(): void
    {
        $this->seesAll = true;
        $this->nucleoId = null;
    }

    /** Sets context explicitly (useful in tests and commands). | Fija el contexto de forma explícita (útil en pruebas y comandos). */
    public function useCampus(int $nucleoId): void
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
