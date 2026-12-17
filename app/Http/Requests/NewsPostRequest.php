<?php

namespace App\Http\Requests;

use App\Enums\Permission;
use App\Models\NewsPost;
use App\Support\RichTextSanitizer;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Normalizer;

class NewsPostRequest extends FormRequest
{
    /**
     * Solo los roles con permiso de gestión pueden publicar noticias.
     */
    public function authorize(): bool
    {
        return $this->user()?->can(Permission::NewsManage->value) ?? false;
    }

    /**
     * Normaliza los datos antes de validarlos.
     */
    protected function prepareForValidation(): void
    {
        $sanitizedBody = $this->filled('body')
            ? RichTextSanitizer::sanitize((string) $this->input('body'))
            : '';

        $this->merge([
            'category' => $this->normalizeCategory((string) $this->input('category')),
            'date' => trim((string) $this->input('date')),
            'title' => trim((string) $this->input('title')),
            'excerpt' => trim((string) $this->input('excerpt')),
            'body' => $sanitizedBody !== '' ? $sanitizedBody : null,
            'icon' => trim((string) $this->input('icon')),
            'link_url' => $this->filled('link_url')
                ? trim((string) $this->input('link_url'))
                : null,
            'sort_order' => (int) $this->input('sort_order', 0),
            'is_active' => $this->boolean('is_active'),
            'visibility' => $this->filled('visibility')
                ? trim((string) $this->input('visibility'))
                : NewsPost::VISIBILITY_PUBLIC,
        ]);
    }

    /**
     * EN: Normalize category and reuse an existing one when it matches case/accents-insensitively.
     * ES: Normaliza la categoría y reutiliza una existente cuando coincide sin distinguir mayúsculas/acentos.
     */
    private function normalizeCategory(string $category): string
    {
        $category = trim((string) preg_replace('/\s+/u', ' ', $category));

        if ($category === '') {
            return '';
        }

        $existing = NewsPost::query()
            ->pluck('category')
            ->map(static fn (string $stored): string => trim((string) preg_replace('/\s+/u', ' ', $stored)))
            ->filter(static fn (string $stored): bool => $stored !== '')
            ->first(fn (string $stored): bool => $this->foldCategory($stored) === $this->foldCategory($category));

        if (is_string($existing) && $existing !== '') {
            return $existing;
        }

        return mb_convert_case(mb_strtolower($category, 'UTF-8'), MB_CASE_TITLE, 'UTF-8');
    }

    private function foldCategory(string $value): string
    {
        $value = mb_strtolower(trim((string) preg_replace('/\s+/u', ' ', $value)), 'UTF-8');
        $normalized = Normalizer::normalize($value, Normalizer::FORM_D);

        if (is_string($normalized)) {
            $value = (string) preg_replace('/\p{Mn}+/u', '', $normalized);
        }

        return $value;
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return [
            'category' => ['required', 'string', 'max:80'],
            'date' => ['required', 'date'],
            'title' => ['required', 'string', 'max:200'],
            'excerpt' => ['required', 'string', 'max:600'],
            'body' => ['nullable', 'string', 'max:20000'],
            'icon' => ['required', Rule::in(NewsPost::icons())],
            'link_url' => [
                'nullable',
                'string',
                'max:255',
                'regex:/^(#|\/|https?:\/\/)/',
            ],
            'sort_order' => ['integer', 'min:0', 'max:9999'],
            'is_active' => ['boolean'],
            'visibility' => ['required', Rule::in(NewsPost::visibilities())],
            'images' => ['nullable', 'array', 'max:'.NewsPost::MAX_IMAGES],
            'images.*' => [
                'file',
                'mimes:jpg,jpeg,png,webp',
                'max:'.NewsPost::MAX_FILE_SIZE_KB,
            ],
            'new_images' => ['nullable', 'array', 'max:'.NewsPost::MAX_IMAGES],
            'new_images.*' => [
                'file',
                'mimes:jpg,jpeg,png,webp',
                'max:'.NewsPost::MAX_FILE_SIZE_KB,
            ],
            'deleted_images' => ['nullable', 'array'],
            'deleted_images.*' => [
                'integer',
                Rule::exists('news_post_images', 'id')
                    ->where('news_post_id', $this->route('newsPost')?->id ?? 0),
            ],
            'cover_selection' => ['nullable', 'string', 'regex:/^(existing:\d+|new:\d+)$/'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'category.required' => 'Indica la categoría de la noticia.',
            'date.required' => 'Indica la fecha de publicación.',
            'date.date' => 'La fecha de publicación no es válida.',
            'title.required' => 'Indica el título de la noticia.',
            'excerpt.required' => 'Indica el resumen de la noticia.',
            'icon.required' => 'Selecciona la ilustración de la noticia.',
            'icon.in' => 'La ilustración seleccionada no es válida.',
            'link_url.regex' => 'El enlace debe empezar con #, /, http:// o https://.',
            'visibility.required' => 'Indica quién puede ver la noticia.',
            'visibility.in' => 'La visibilidad seleccionada no es válida.',
            'images.max' => 'Una noticia puede tener como máximo 10 imágenes.',
            'images.*.mimes' => 'Las imágenes deben ser JPG, PNG o WEBP.',
            'images.*.max' => 'Cada imagen puede pesar como máximo 10 MB.',
            'new_images.max' => 'Una noticia puede tener como máximo 10 imágenes.',
            'new_images.*.mimes' => 'Las imágenes deben ser JPG, PNG o WEBP.',
            'new_images.*.max' => 'Cada imagen puede pesar como máximo 10 MB.',
            'deleted_images.*.exists' => 'Una de las imágenes que intentas borrar no es válida.',
            'cover_selection.regex' => 'La portada seleccionada no es válida.',
        ];
    }
}
