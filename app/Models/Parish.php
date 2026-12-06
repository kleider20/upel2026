<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Parish model.
 * Modelo de parroquia.
 *
 * Legacy table/columns kept until Step 5. | Tabla/columnas legacy hasta Paso 5.
 */
#[Fillable([
    'municipality_id',
    'code',
    'name',
])]
class Parish extends Model
{
    /** @var string */
    protected $table = 'parishes';

    /** @return BelongsTo<Municipality, $this> */
    public function municipality(): BelongsTo
    {
        return $this->belongsTo(Municipality::class, 'municipality_id');
    }

    /** @return HasMany<Campus, $this> */
    public function campuses(): HasMany
    {
        return $this->hasMany(Campus::class, 'parish_id');
    }
}
