<?php

namespace App\Support;

/**
 * EN: Sanitizes limited rich-text HTML (from Quill/PrimeReact Editor) to a safe allowlist.
 * ES: Sanitiza HTML de texto enriquecido limitado (de Quill/PrimeReact Editor) a una lista segura permitida.
 */
final class RichTextSanitizer
{
    /**
     * EN: Allowed tags for rich text.
     * ES: Etiquetas permitidas para texto enriquecido.
     *
     * @var list<string>
     */
    private const ALLOWED_TAGS = ['p', 'br', 'strong', 'b', 'em', 'i', 'u', 'span', 'ul', 'ol', 'li', 'h1', 'h2', 'h3', 'h4', 'blockquote', 'a', 'pre', 'code', 'img'];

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
        $html = (string) preg_replace('#<(script|style|iframe|object|embed|template|noscript|svg|math|form|input|textarea|select|button|meta|link|base)\b[^>]*>.*?</\1>#is', '', $html);
        // EN: Remove dangerous self-closing/standalone tags too. / ES: Elimina también etiquetas peligrosas autocerradas/sueltas.
        $html = (string) preg_replace('#<(script|style|iframe|object|embed|template|noscript|svg|math|form|input|textarea|select|button|meta|link|base)\b[^>]*/?>#is', '', $html);

        $allowed = '<'.implode('><', self::ALLOWED_TAGS).'>';
        $html = strip_tags($html, $allowed);

        // EN: Remove event handlers and dangerous attributes. / ES: Elimina manejadores de eventos y atributos peligrosos.
        $html = (string) preg_replace('/\s+on\w+\s*=\s*(?:"[^"]*"|\'[^\']*\'|[^\s>]*)/i', '', $html);
        $html = (string) preg_replace('/\s+(?:action|formaction|data|srcdoc)\s*=\s*(?:"[^"]*"|\'[^\']*\'|[^\s>]*)/i', '', $html);
        // EN: Remove javascript: in any remaining attribute context. / ES: Elimina javascript: en cualquier atributo restante.
        $html = (string) preg_replace('/\s+(?:href|src)\s*=\s*(?:"\s*javascript:[^"]*"|\'\s*javascript:[^\']*\'|\s*javascript:[^\s>]*)/i', '', $html);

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

        // EN: Remove remaining attributes except safe ones on allowed tags. / ES: Elimina atributos restantes excepto los seguros en etiquetas permitidas.
        $html = (string) preg_replace_callback('/<(\/?)([a-z0-9]+)([^>]*)>/i', static function (array $matches): string {
            $tag = strtolower($matches[2]);
            $closing = $matches[1] === '/';

            if (! in_array($tag, self::ALLOWED_TAGS, true)) {
                return '';
            }

            if ($closing || $tag === 'br') {
                if ($closing && $tag === 'img') {
                    return '';
                }

                return $tag === 'br' ? '<br>' : "</{$tag}>";
            }

            $attrs = $matches[3];

            if ($tag === 'a') {
                if (preg_match('/\bhref\s*=\s*("|\')(.*?)\1/i', $attrs, $hrefMatch)) {
                    $href = trim(html_entity_decode($hrefMatch[2], ENT_QUOTES | ENT_HTML5, 'UTF-8'));
                    if (preg_match('/^(https?:\/\/|mailto:|\/|#)[^\s]*$/i', $href) === 1) {
                        $safeHref = e($href);
                        $external = preg_match('/^https?:\/\//i', $href) === 1;
                        $rel = $external ? ' rel="noopener noreferrer nofollow"' : '';
                        $target = $external ? ' target="_blank"' : '';

                        return '<a href="'.$safeHref.'"'.$target.$rel.'>';
                    }
                }

                // EN: Unsafe/missing href: drop the tag but keep inner text. / ES: href inseguro/ausente: elimina la etiqueta pero conserva el texto.
                return '';
            }

            if ($tag === 'img') {
                if (preg_match('/\bsrc\s*=\s*("|\')(.*?)\1/i', $attrs, $srcMatch)) {
                    $src = trim(html_entity_decode($srcMatch[2], ENT_QUOTES | ENT_HTML5, 'UTF-8'));
                    $isSafe = preg_match('/^(https?:\/\/|\/storage\/|data:image\/(?:png|jpe?g|gif|webp|avif|bmp|svg\+xml);base64,)[^\s]*$/i', $src) === 1;

                    if ($isSafe) {
                        $alt = '';
                        if (preg_match('/\balt\s*=\s*("|\')(.*?)\1/i', $attrs, $altMatch)) {
                            $alt = trim(html_entity_decode($altMatch[2], ENT_QUOTES | ENT_HTML5, 'UTF-8'));
                        }

                        return '<img src="'.e($src).'" alt="'.e($alt).'">';
                    }
                }

                return '';
            }

            if ($tag === 'span' && preg_match('/\sstyle\s*=\s*"([^"]*)"/i', $attrs, $styleMatch)) {
                return '<span style="'.$styleMatch[1].'">';
            }

            if (in_array($tag, ['p', 'li', 'h1', 'h2', 'h3', 'h4', 'blockquote'], true)) {
                $safeAttrs = '';

                if (preg_match('/\sclass\s*=\s*"(ql-align-(?:center|right|justify))"/i', $attrs, $classMatch)) {
                    $safeAttrs .= ' class="'.$classMatch[1].'"';
                }

                if (preg_match('/\sstyle\s*=\s*"([^"]*)"/i', $attrs, $styleMatch)) {
                    $safeAttrs .= ' style="'.$styleMatch[1].'"';
                }

                return '<'.$tag.$safeAttrs.'>';
            }

            return "<{$tag}>";
        }, $html);

        // EN: Remove orphan closing anchors left by unsafe-link stripping. / ES: Elimina cierres de ancla huérfanos por limpieza de enlaces inseguros.
        $opens = preg_match_all('/<a\b[^>]*>/i', $html) ?: 0;
        $closes = preg_match_all('/<\/a>/i', $html) ?: 0;
        if ($closes > $opens) {
            $html = (string) preg_replace('/<\/a>/i', '', $html, $closes - $opens);
        }

        return trim($html);
    }

    /**
     * EN: Determine whether content is rich HTML (not plain text). / ES: Determina si el contenido es HTML enriquecido (no texto plano).
     */
    public static function isRichHtml(?string $value): bool
    {
        $value = trim((string) $value);

        return $value !== '' && $value !== strip_tags($value);
    }
}
