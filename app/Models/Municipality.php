<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Municipality model.
 * Modelo de municipio.
 *
 * Legacy table/columns kept until Step 5. | Tabla/columnas legacy hasta Paso 5.
 */
#[Fillable([
    'state_id',
    'code',
    'name',
])]
class Municipality extends Model
{
    /** @var string */
    protected $table = 'municipalities';

    /** @return BelongsTo<State, $this> */
    public function state(): BelongsTo
    {
        return $this->belongsTo(State::class, 'state_id');
    }

    /** @return HasMany<Parish, $this> */
    public function parishes(): HasMany
    {
        return $this->hasMany(Parish::class, 'municipality_id');
    }

    /** @return HasMany<Campus, $this> */
    public function campuses(): HasMany
    {
        return $this->hasMany(Campus::class, 'municipality_id');
    }
}
