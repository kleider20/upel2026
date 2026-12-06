<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * State model (federal entity).
 * Modelo de estado (entidad federal).
 *
 * Legacy table/columns kept until Step 5. | Tabla/columnas legacy hasta Paso 5.
 */
#[Fillable([
    'name',
    'code',
    'principal_campus_id',
])]
class State extends Model
{
    /** @var string */
    protected $table = 'states';

    /** @return HasMany<Campus, $this> */
    public function campuses(): HasMany
    {
        return $this->hasMany(Campus::class, 'state_id');
    }

    /** @return BelongsTo<Campus, $this> */
    public function principalCampus(): BelongsTo
    {
        return $this->belongsTo(Campus::class, 'principal_campus_id');
    }

    /** @return HasMany<Municipality, $this> */
    public function municipalities(): HasMany
    {
        return $this->hasMany(Municipality::class, 'state_id');
    }
}
