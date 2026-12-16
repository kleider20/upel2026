<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;

/**
 * EN: Editable email template stored in DB and rendered by EmailTemplateRenderer.
 * ES: Plantilla de correo editable almacenada en BD y renderizada por EmailTemplateRenderer.
 */
#[Fillable(['key', 'name', 'subject', 'title', 'body', 'button_text', 'available_variables', 'is_active'])]
class EmailTemplate extends Model
{
    use HasFactory;

    /** @var array<string, string> */
    protected $casts = [
        'id' => 'integer',
        'available_variables' => 'array',
        'is_active' => 'boolean',
    ];

    /**
     * EN: Cache key for a template lookup.
     * ES: Clave de caché para la búsqueda de una plantilla.
     */
    public static function cacheKey(string $key): string
    {
        return 'email-template:'.$key;
    }

    /**
     * EN: Clear cached rendered template after admin edits.
     * ES: Limpia la plantilla cacheada después de ediciones del administrador.
     */
    public static function forgetCache(string $key): void
    {
        Cache::forget(self::cacheKey($key));
    }
}
