<?php

namespace App\Models\Concerns;

use App\Models\Campus;
use App\Services\CampusContextResolver;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Isolates records by campus and auto-assigns the active context.
 * Aísla los registros por sede y asigna automáticamente el contexto activo.
 *
 * Multi-campus isolation rule / Regla de aislamiento multi-sede:
 * The scope applies only when the resolver has a resolved campus: in HTTP the
 * middleware sets it; in CLI/jobs there is no context and global queries keep
 * working explicitly. Principal-campus inheritance is preserved when the model
 * supports it (inheritsPrincipalCampus).
 * El scope solo se aplica cuando el resolver tiene una sede resuelta: en HTTP
 * lo fija el middleware, en CLI/jobs no hay contexto y las consultas globales
 * siguen funcionando explícitamente. Se preserva la herencia de la sede principal
 * cuando el modelo lo soporta (inheritsPrincipalCampus).
 *
 * Campus FK column. | Columna FK de sede.
 */
trait BelongsToCampus
{
    protected static function bootBelongsToCampus(): void
    {
        static::creating(static function ($model): void {
            if ($model->campus_id === null) {
                $model->campus_id = app(CampusContextResolver::class)->currentId();
            }
        });

        static::addGlobalScope('campus', static function (Builder $builder): void {
            $resolver = app(CampusContextResolver::class);

            if ($resolver->seesAll() || $resolver->currentId() === null) {
                return;
            }

            $column = $builder->getModel()->qualifyColumn('campus_id');
            $campusId = $resolver->currentId();

            if (method_exists($builder->getModel(), 'inheritsPrincipalCampus')
                && $builder->getModel()->inheritsPrincipalCampus()) {
                $builder->where(static fn ($query) => $query
                    ->where($column, $campusId)
                    ->orWhereNull($column));

                return;
            }

            $builder->where($column, $campusId);
        });
    }

    /** @return BelongsTo<Campus, $this> */
    public function campus(): BelongsTo
    {
        return $this->belongsTo(Campus::class, 'campus_id');
    }
}
