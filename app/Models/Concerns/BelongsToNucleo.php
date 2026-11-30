<?php

namespace App\Models\Concerns;

use App\Models\Nucleo;
use App\Services\NucleoContextResolver;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Aísla los registros por núcleo y asigna automáticamente el contexto activo.
 *
 * El scope solo se aplica cuando el resolver tiene un núcleo resuelto: en HTTP
 * lo fija el middleware, en CLI/jobs no hay contexto y las consultas globales
 * siguen funcionando explícitamente.
 */
trait BelongsToNucleo
{
    protected static function bootBelongsToNucleo(): void
    {
        static::creating(static function ($model): void {
            if ($model->nucleo_id === null) {
                $model->nucleo_id = app(NucleoContextResolver::class)->currentId();
            }
        });

        static::addGlobalScope('nucleo', static function (Builder $builder): void {
            $resolver = app(NucleoContextResolver::class);

            if ($resolver->seesAll() || $resolver->currentId() === null) {
                return;
            }

            $column = $builder->getModel()->qualifyColumn('nucleo_id');
            $nucleoId = $resolver->currentId();

            if (method_exists($builder->getModel(), 'inheritsPrincipalNucleo')
                && $builder->getModel()->inheritsPrincipalNucleo()) {
                $builder->where(static fn ($query) => $query
                    ->where($column, $nucleoId)
                    ->orWhereNull($column));

                return;
            }

            $builder->where($column, $nucleoId);
        });
    }

    /** @return BelongsTo<Nucleo, $this> */
    public function nucleo(): BelongsTo
    {
        return $this->belongsTo(Nucleo::class, 'nucleo_id');
    }
}
