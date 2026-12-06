<?php

namespace App\Services;

use App\Models\Campus;
use App\Models\Parish;
use App\Models\State;
use Illuminate\Support\Str;

/**
 * Genera c��digos y slugs de sede ǧnicos para evitar choques entre sedes.
 */
/**
 * Generates unique campus codes.
 * Genera c?digos ?nicos de sede.
 */
class CampusCodeGenerator
{
    /**
     * C��digo base + sufijo secuencial. Ej: LG-MACUTO, LG-MACUTO-02, LG-02.
     */
    public function generateCode(?State $state, ?Parish $parish, ?int $ignoreId = null): string
    {
        $prefix = Str::upper((string) ($state?->code ?? 'UP'));

        if ($parish !== null) {
            $locality = Str::upper(Str::slug($parish->name, ''));
            $base = $locality === '' ? $prefix : $prefix.'-'.$locality;
        } else {
            $base = $prefix;
        }

        $base = substr($base, 0, 10);

        if (! $this->codeExists($base, $ignoreId)) {
            return $base;
        }

        // Dos sedes en la misma parroquia: sufijo secuencial ǧnico.
        $numericBase = $parish === null ? $prefix : $prefix;

        for ($i = 2; $i < 1000; $i++) {
            $suffix = str_pad((string) $i, 2, '0', STR_PAD_LEFT);
            $candidate = substr($numericBase, 0, 10 - strlen($suffix) - 1).'-'.$suffix;

            if (! $this->codeExists($candidate, $ignoreId)) {
                return $candidate;
            }
        }

        throw new \RuntimeException('No se pudo generar un c��digo de sede ǧnico.');
    }

    public function generateSlug(string $name, ?int $ignoreId = null): string
    {
        $base = Str::slug($name);
        $base = $base === '' ? 'sede' : $base;
        $candidate = $base;
        $i = 2;

        while ($this->slugExists($candidate, $ignoreId)) {
            $candidate = $base.'-'.$i;
            $i++;
        }

        return $candidate;
    }

    private function codeExists(string $code, ?int $ignoreId): bool
    {
        return Campus::query()
            ->whereRaw('lower(code) = ?', [strtolower($code)])
            ->when($ignoreId !== null, static fn ($q) => $q->where('id', '!=', $ignoreId))
            ->exists();
    }

    private function slugExists(string $slug, ?int $ignoreId): bool
    {
        return Campus::query()
            ->where('slug', $slug)
            ->when($ignoreId !== null, static fn ($q) => $q->where('id', '!=', $ignoreId))
            ->exists();
    }
}
