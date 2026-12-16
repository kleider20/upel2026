<?php

namespace App\Services;

use App\Models\EmailTemplate;
use Illuminate\Support\Facades\Cache;

/**
 * EN: Resolves and renders DB-backed email templates with safe variable replacement.
 * ES: Resuelve y renderiza plantillas de correo en BD con reemplazo seguro de variables.
 */
class EmailTemplateRenderer
{
    /**
     * EN: Cache TTL (seconds) for template lookups; invalidated on admin save.
     * ES: TTL de caché (segundos) para consultas de plantilla; se invalida al guardar.
     */
    private const CACHE_TTL = 300;

    /**
     * EN: Resolve a template by key, merge defaults, and render placeholders.
     * ES: Resuelve una plantilla por clave, mezcla valores por defecto y renderiza placeholders.
     *
     * @param  array<string, scalar|null>  $variables
     * @param  array{subject:string,title:string,body:string,button_text?:string|null}  $defaults
     * @return array{subject:string,title:string,body:string,button_text:string|null,key:string}
     */
    public function resolve(string $key, array $variables = [], array $defaults = []): array
    {
        $defaults = array_merge([
            'subject' => config('app.name'),
            'title' => config('app.name'),
            'body' => '',
            'button_text' => null,
        ], $defaults);

        $template = $this->find($key);

        $source = ($template instanceof EmailTemplate && $template->is_active)
            ? [
                'subject' => $template->subject,
                'title' => $template->title,
                'body' => $template->body,
                'button_text' => $template->button_text,
            ]
            : $defaults;

        return [
            'key' => $key,
            'subject' => $this->renderString((string) $source['subject'], $variables),
            'title' => $this->renderString((string) $source['title'], $variables),
            'body' => $this->renderString((string) $source['body'], $variables),
            'button_text' => filled($source['button_text'])
                ? $this->renderString((string) $source['button_text'], $variables)
                : null,
        ];
    }

    /**
     * EN: Replace {{placeholders}} with escaped variable values; the full result is HTML-safe.
     * ES: Reemplaza {{placeholders}} con valores escapados; el resultado completo es seguro para HTML.
     *
     * @param  array<string, scalar|null>  $variables
     */
    public function renderString(string $template, array $variables = []): string
    {
        // EN: Escape the admin-authored template first, then inject escaped variable values.
        // ES: Escapa primero la plantilla del admin y luego inyecta valores de variables escapados.
        $escapedTemplate = e($template);

        return (string) preg_replace_callback(
            '/\{\{\s*([a-zA-Z0-9_]+)\s*\}\}/',
            function (array $matches) use ($variables): string {
                $key = $matches[1];

                if (! array_key_exists($key, $variables)) {
                    return $matches[0];
                }

                // EN: Escape user-provided values to prevent HTML injection in mail.
                // ES: Escapa valores del usuario para evitar inyección HTML en correos.
                return e((string) ($variables[$key] ?? ''));
            },
            $escapedTemplate,
        );
    }

    /**
     * EN: Load a template by key with a short cache.
     * ES: Carga una plantilla por clave con caché corta.
     */
    private function find(string $key): ?EmailTemplate
    {
        return Cache::remember(EmailTemplate::cacheKey($key), self::CACHE_TTL, static function () use ($key): ?EmailTemplate {
            return EmailTemplate::query()->where('key', $key)->first();
        });
    }
}
