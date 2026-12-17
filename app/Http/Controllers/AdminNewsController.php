<?php

namespace App\Http\Controllers;

use App\Enums\Permission;
use App\Http\Requests\NewsPostRequest;
use App\Models\NewsPost;
use App\Support\RichTextSanitizer;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;

class AdminNewsController extends Controller
{
    /**
     * Listado de las noticias publicadas en la landing.
     */
    public function index(Request $request): Response
    {
        $this->authorizeView($request);

        $posts = NewsPost::query()
            ->orderByDesc('date')
            ->orderByDesc('id')
            ->paginate(20)
            ->withQueryString()
            ->through(static fn (NewsPost $post): array => [
                'id' => $post->id,
                'category' => $post->category,
                'date' => $post->date->toDateString(),
                'title' => $post->title,
                'excerpt' => $post->excerpt,
                'icon' => $post->icon,
                'icon_label' => $post->iconLabel(),
                'slug' => $post->slug,
                'show_url' => $post->showUrl(),
                'link_url' => $post->link_url,
                'sort_order' => $post->sort_order,
                'is_active' => $post->is_active,
                'is_scheduled' => $post->isScheduled(),
                'is_published' => $post->isPublished(),
                'visibility' => $post->visibility,
                'visibility_label' => $post->visibilityLabel(),
                'edit_url' => route('admin.news.edit', $post),
                'delete_url' => route('admin.news.destroy', $post),
            ]);

        return Inertia::render('admin/news/index', [
            'posts' => $posts,
            'stats' => [
                ['label' => 'Noticias', 'value' => (string) NewsPost::query()->count(), 'tone' => 'blue'],
                ['label' => 'Publicadas', 'value' => (string) NewsPost::query()->published()->count(), 'tone' => 'green'],
                [
                    'label' => 'Programadas',
                    'value' => (string) NewsPost::query()
                        ->where('is_active', true)
                        ->whereDate('date', '>', now()->toDateString())
                        ->count(),
                    'tone' => 'gold',
                ],
                ['label' => 'Borradores', 'value' => (string) NewsPost::query()->where('is_active', false)->count(), 'tone' => 'slate'],
            ],
            'can_manage' => $request->user()?->can(Permission::NewsManage->value) ?? false,
        ]);
    }

    /**
     * Formulario de creación de una noticia.
     */
    public function create(Request $request): Response
    {
        $this->authorizeManage($request);

        return Inertia::render('admin/news/form', [
            'post' => null,
            'icon_options' => $this->iconOptions(),
            'visibility_options' => $this->visibilityOptions(),
            'categories' => $this->categoryOptions(),
            'images' => [],
            'gallery_limits' => $this->galleryLimits(),
        ]);
    }

    /**
     * Registra una nueva noticia.
     */
    public function store(NewsPostRequest $request): RedirectResponse
    {
        // EN: Sanitize rich HTML body before persisting. / ES: Sanitiza el cuerpo HTML enriquecido antes de guardar.
        $data = $request->validated();
        $data['body'] = RichTextSanitizer::sanitize($data['body'] ?? null) ?: null;

        $post = NewsPost::createWithGallery(
            $data,
            $request->file('images') ?? [],
            $request->input('cover_selection'),
        );

        return redirect()
            ->route('admin.news.index')
            ->with('success', $this->savedMessage($post, 'publicada'));
    }

    /**
     * Formulario de edición de una noticia.
     */
    public function edit(Request $request, NewsPost $newsPost): Response
    {
        $this->authorizeManage($request);

        return Inertia::render('admin/news/form', [
            'post' => [
                'id' => $newsPost->id,
                'category' => $newsPost->category,
                'date' => $newsPost->date->toDateString(),
                'title' => $newsPost->title,
                'slug' => $newsPost->slug,
                'excerpt' => $newsPost->excerpt,
                'body' => $newsPost->body,
                'icon' => $newsPost->icon,
                'link_url' => $newsPost->link_url,
                'sort_order' => $newsPost->sort_order,
                'is_active' => $newsPost->is_active,
                'visibility' => $newsPost->visibility,
            ],
            'icon_options' => $this->iconOptions(),
            'visibility_options' => $this->visibilityOptions(),
            'categories' => $this->categoryOptions(),
            'images' => $newsPost->galleryImages(),
            'gallery_limits' => $this->galleryLimits(),
        ]);
    }

    /**
     * Actualiza una noticia.
     */
    public function update(NewsPostRequest $request, NewsPost $newsPost): RedirectResponse
    {
        // EN: Sanitize rich HTML body before persisting. / ES: Sanitiza el cuerpo HTML enriquecido antes de guardar.
        $data = $request->validated();
        $data['body'] = RichTextSanitizer::sanitize($data['body'] ?? null) ?: null;

        $newsPost->updateWithGallery(
            $data,
            $request->file('new_images') ?? [],
            $request->input('deleted_images') ?? [],
            $request->input('cover_selection'),
        );

        return redirect()
            ->route('admin.news.index')
            ->with('success', $this->savedMessage($newsPost->refresh(), 'actualizada'));
    }

    /**
     * Elimina una noticia.
     */
    public function destroy(Request $request, NewsPost $newsPost): RedirectResponse
    {
        $this->authorizeManage($request);

        DB::transaction(static fn () => $newsPost->delete());

        return redirect()
            ->route('admin.news.index')
            ->with('success', 'La noticia fue eliminada correctamente.');
    }

    /**
     * Mensaje de confirmación según el estado de publicación.
     */
    private function savedMessage(NewsPost $post, string $action): string
    {
        if (! $post->is_active) {
            return "La noticia fue {$action} como borrador. No será visible hasta que la publiques.";
        }

        if ($post->isScheduled()) {
            return "La noticia se publicará el {$post->date->format('d/m/Y')}. Hasta esa fecha permanecerá oculta y aparecerá automáticamente.";
        }

        return "La noticia fue {$action} correctamente.";
    }

    /**
     * Verifica el permiso de lectura del módulo.
     */
    private function authorizeView(Request $request): void
    {
        abort_unless(
            $request->user()?->can(Permission::NewsView->value),
            403,
            'No tienes permiso para ver las noticias.',
        );
    }

    /**
     * Verifica el permiso de gestión del módulo.
     */
    private function authorizeManage(Request $request): void
    {
        abort_unless(
            $request->user()?->can(Permission::NewsManage->value),
            403,
            'No tienes permiso para gestionar las noticias.',
        );
    }

    /**
     * Categorías ya usadas, para sugerirlas mientras se escribe.
     *
     * @return array<int, string>
     */
    private function categoryOptions(): array
    {
        return NewsPost::query()
            ->pluck('category')
            ->map(static fn (?string $category): string => trim((string) preg_replace('/\s+/u', ' ', (string) $category)))
            ->filter(static fn (string $category): bool => $category !== '')
            ->unique(static fn (string $category): string => mb_strtolower(\Normalizer::normalize($category, \Normalizer::FORM_D) ?: $category))
            ->sort(static fn (string $a, string $b): int => strcoll(mb_strtolower($a), mb_strtolower($b)))
            ->values()
            ->all();
    }

    /**
     * Límites de la galería, compartidos con el frontend.
     *
     * @return array{max_images: int, max_file_size_kb: int, allowed_mimes: array<int, string>}
     */
    private function galleryLimits(): array
    {
        return [
            'max_images' => NewsPost::MAX_IMAGES,
            'max_file_size_kb' => NewsPost::MAX_FILE_SIZE_KB,
            'allowed_mimes' => NewsPost::ALLOWED_MIMES,
        ];
    }

    /**
     * @return array<int, array{value: string, label: string}>
     */
    private function iconOptions(): array
    {
        return collect(NewsPost::iconOptions())
            ->map(static fn (string $label, string $value): array => [
                'value' => $value,
                'label' => $label,
            ])
            ->values()
            ->all();
    }

    /**
     * @return array<int, array{value: string, label: string, description: string}>
     */
    private function visibilityOptions(): array
    {
        return [
            [
                'value' => NewsPost::VISIBILITY_PUBLIC,
                'label' => 'Pública',
                'description' => 'Se muestra en la landing y en el listado de noticias para todo el público.',
            ],
            [
                'value' => NewsPost::VISIBILITY_PRIVATE,
                'label' => 'Privada',
                'description' => 'Solo la ven los usuarios autenticados del campus (estudiantes, docentes y personal).',
            ],
            [
                'value' => NewsPost::VISIBILITY_BOTH,
                'label' => 'Ambas',
                'description' => 'Se publica en la web para todo público y también queda disponible para los usuarios del campus.',
            ],
        ];
    }
}
