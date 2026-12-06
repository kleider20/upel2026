<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Campus (sede) model.
 * Modelo de sede (campus).
 */
#[Fillable([
    'state_id',
    'municipality_id',
    'parish_id',
    'code',
    'name',
    'full_name',
    'slug',
    'phone',
    'contact_email',
    'address',
    'schedule',
    'is_active',
])]
class Campus extends Model
{
    protected $table = 'campuses';

    /** @var array<string, string> */
    protected $casts = [
        'is_active' => 'boolean',
    ];

    /** @return BelongsTo<State, $this> */
    public function state(): BelongsTo
    {
        return $this->belongsTo(State::class, 'state_id');
    }

    /** @return BelongsTo<Municipality, $this> */
    public function municipality(): BelongsTo
    {
        return $this->belongsTo(Municipality::class, 'municipality_id');
    }

    /** @return BelongsTo<Parish, $this> */
    public function parish(): BelongsTo
    {
        return $this->belongsTo(Parish::class, 'parish_id');
    }

    /** @return HasMany<User, $this> */
    public function users(): HasMany
    {
        return $this->hasMany(User::class, 'campus_id');
    }

    /**
     * Indicates whether this campus is the principal one for its state.
     * Indica si esta sede es la principal de su estado.
     */
    public function isPrincipal(): bool
    {
        return $this->state?->principal_campus_id === $this->id;
    }
}
