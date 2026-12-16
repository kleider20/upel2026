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
    'is_master',
    'seal_image_path',
])]
class Campus extends Model
{
    protected $table = 'campuses';

    /** @var array<string, string> */
    protected $casts = [
        'is_active' => 'boolean',
        'is_master' => 'boolean',
    ];

    /**
     * EN: Keep a single master campus: flagging one unsets the previous one.
     * ES: Mantiene una única sede maestra: al marcarla se desmarca la anterior.
     */
    protected static function booted(): void
    {
        static::saving(static function (self $campus): void {
            if (! $campus->is_master) {
                return;
            }

            static::query()
                ->when($campus->exists, static fn ($query) => $query->whereKeyNot($campus->getKey()))
                ->where('is_master', true)
                ->update(['is_master' => false]);
        });
    }

    /**
     * EN: Return the institutional master campus (Rectorado), if any.
     * ES: Devuelve la sede maestra institucional (Rectorado), si existe.
     */
    public static function master(): ?self
    {
        return static::query()->where('is_master', true)->first();
    }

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
