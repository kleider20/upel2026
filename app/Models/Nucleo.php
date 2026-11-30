<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable([
    'codigo',
    'nombre',
    'nombre_completo',
    'slug',
    'tipo',
    'nucleo_padre_id',
    'telefono',
    'email_contacto',
    'direccion',
    'horario',
    'activo',
])]
class Nucleo extends Model
{
    /** @var array<string, string> */
    protected $casts = [
        'activo' => 'boolean',
    ];

    /** @return BelongsTo<Nucleo, $this> */
    public function nucleoPadre(): BelongsTo
    {
        return $this->belongsTo(self::class, 'nucleo_padre_id');
    }

    /** @return HasMany<Nucleo, $this> */
    public function nucleosHijos(): HasMany
    {
        return $this->hasMany(self::class, 'nucleo_padre_id');
    }

    public function esPrincipal(): bool
    {
        return $this->tipo === 'principal';
    }

    public function esSecundario(): bool
    {
        return $this->tipo === 'secundario';
    }
}
