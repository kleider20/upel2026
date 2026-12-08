<?php

namespace Database\Seeders\Concerns;

use App\Models\Campus;

/**
 * Resolves the demo campus used by the sample seeders.
 *
 * Resuelve la sede de demostración usada por los seeders de muestra.
 */
trait ResolvesDemoCampus
{
    /**
     * Campus id of La Guaira (LG-01), the demo campus.
     *
     * Id de la sede de La Guaira (LG-01), la sede de demostración.
     */
    protected function demoCampusId(): ?int
    {
        return Campus::query()->where('code', 'LG-01')->value('id');
    }
}
