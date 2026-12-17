<?php

namespace App\Support;

/**
 * EN: Sanitizes limited rich-text HTML (from Quill/PrimeReact Editor) to a safe allowlist.
 * ES: Sanitiza HTML de texto enriquecido limitado (de Quill/PrimeReact Editor) a una lista segura permitida.
 */
final class RichTextSanitizer
{
    /**
     * EN: Allowed tags for banner/email rich text.
     * ES: Etiquetas permitidas para texto enriquecido de banner/correo.
     *
     * @var list<string>
     */
    private const ALLOWED_TAGS = ['p', 'br', 'strong', 'b', 'em', 'i', 'u', 'span', 'ul', 'ol', 'li'];

    /**
     * EN: Sanitize rich HTML, keeping only safe formatting tags/attributes.
     * ES: Sanitiza HTML enriquecido, conservando solo etiquetas/atributos de formato seguros.
     */
    public static function sanitize(?string $html): string
    {
        $html = trim((string) $html);

        if ($html === '') {
            return '';
        }

        // EN: Treat Quill empty paragraph as empty. / ES: Trata el párrafo vacío de Quill como vacío.
        if (preg_match('/^<p>(<br\s*\/?>|\s|&nbsp;)*<\/p>$/i', $html) === 1) {
            return '';
        }

        // EN: Backward compatibility for plain-text descriptions. / ES: Compatibilidad con descripciones en texto plano.
        if ($html === strip_tags($html)) {
            return $html;
        }

        // EN: Remove dangerous blocks with their content. / ES: Elimina bloques peligrosos junto con su contenido.
        $html = (string) preg_replace('#<(script|style|iframe|object|embed|template|noscript)\b[^>]*>.*?</\1>#is', '', $html);

        $allowed = '<'.implode('><', self::ALLOWED_TAGS).'>';
        $html = strip_tags($html, $allowed);

        // EN: Remove event handlers and dangerous attributes. / ES: Elimina manejadores de eventos y atributos peligrosos.
        $html = (string) preg_replace('/\s+on\w+\s*=\s*(?:"[^"]*"|\'[^\']*\'|[^\s>]*)/i', '', $html);
        $html = (string) preg_replace('/\s+(?:href|src|action|formaction)\s*=\s*(?:"\s*javascript:[^"]*"|\'\s*javascript:[^\']*\'|[^\s>]*)/i', '', $html);

        // EN: Keep only safe style declarations (color / text-align / background-color). / ES: Conserva solo declaraciones de estilo seguras (color / alineación / fondo).
        $html = (string) preg_replace_callback('/\sstyle\s*=\s*("|\')(.*?)\1/i', static function (array $matches): string {
            $style = html_entity_decode($matches[2], ENT_QUOTES | ENT_HTML5, 'UTF-8');
            $safe = [];

            if (preg_match('/(^|;)\s*color\s*:\s*(#[0-9a-fA-F]{3,8}|rgba?\([^)]+\)|[a-zA-Z]+)\s*(;|$)/i', $style, $m)) {
                $safe[] = 'color: '.trim($m[2]);
            }

            if (preg_match('/(^|;)\s*background-color\s*:\s*(#[0-9a-fA-F]{3,8}|rgba?\([^)]+\)|[a-zA-Z]+)\s*(;|$)/i', $style, $m)) {
                $safe[] = 'background-color: '.trim($m[2]);
            }

            if (preg_match('/(^|;)\s*text-align\s*:\s*(left|center|right|justify)\s*(;|$)/i', $style, $m)) {
                $safe[] = 'text-align: '.strtolower($m[2]);
            }

            return $safe === [] ? '' : ' style="'.e(implode('; ', $safe)).'"';
        }, $html);

        // EN: Remove remaining attributes except safe style/class on allowed tags. / ES: Elimina atributos restantes excepto style/class seguros en etiquetas permitidas.
        $html = (string) preg_replace_callback('/<(\/?)([a-z0-9]+)([^>]*)>/i', static function (array $matches): string {
            $tag = strtolower($matches[2]);
            $closing = $matches[1] === '/';

            if (! in_array($tag, self::ALLOWED_TAGS, true)) {
                return '';
            }

            if ($closing || $tag === 'br') {
                return $tag === 'br' ? '<br>' : "</{$tag}>";
            }

            $attrs = $matches[3];
            if ($tag === 'span' && preg_match('/\sstyle\s*=\s*"([^"]*)"/i', $attrs, $styleMatch)) {
                return '<span style="'.$styleMatch[1].'">';
            }

            if (in_array($tag, ['p', 'li'], true) && preg_match('/\sclass\s*=\s*"(ql-align-(?:center|right|justify))"/i', $attrs, $classMatch)) {
                return '<'.$tag.' class="'.$classMatch[1].'">';
            }

            return "<{$tag}>";
        }, $html);

        return trim($html);
    }
}
