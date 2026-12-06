<?php

namespace App\Models;

use App\Models\Concerns\BelongsToCampus;
use App\Models\Concerns\HasImageGallery;
use Database\Factories\NewsPostFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;

/**
 * Noticia o novedad institucional publicada en la landing.
 *
 * @property int $id
 * @property string $category
 * @property Carbon $date
 * @property string $title
 * @property string $slug
 * @property string $excerpt
 * @property string|null $body
 * @property string $icon
 * @property string|null $link_url
 * @property int $sort_order
 * @property bool $is_active
 * @property string $visibility
 */
#[Fillable([
    'campus_id',
    'category',
    'date',
    'title',
    'slug',
    'excerpt',
    'body',
    'icon',
    'link_url',
    'sort_order',
    'is_active',
    'visibility',
])]
class NewsPost extends Model
{
    use BelongsToCampus;

    /** @use HasFactory<NewsPostFactory> */
    use HasFactory;

    /** @use HasImageGallery */
    use HasImageGallery;

    /**
     * Carpeta dentro de `Storage::disk('public')` para las imágenes.
     */
    protected function galleryDirectory(): string
    {
        return 'noticias';
    }

    /**
     * @return class-string<NewsPostImage>
     */
    protected function galleryImageClass(): string
    {
        return NewsPostImage::class;
    }

    /**
     * Genera un slug amigable y único a partir del título.
     */
    protected static function booted(): void
    {
        static::creating(static function (self $post): void {
            if (blank($post->slug)) {
                $post->slug = self::uniqueSlug($post->title);
            }
        });

        static::updating(static function (self $post): void {
            if ($post->isDirty('title') && ! $post->isDirty('slug')) {
                $post->slug = self::uniqueSlug($post->title, $post->id);
            }
        });
    }

    /**
     * Devuelve un slug disponible, añadiendo un sufijo si ya existe.
     */
    public static function uniqueSlug(string $title, ?int $ignoreId = null): string
    {
        $base = Str::slug($title) ?: 'noticia';
        $slug = $base;
        $suffix = 2;

        while (self::query()
            ->when($ignoreId !== null, static fn ($query) => $query->whereKeyNot($ignoreId))
            ->where('slug', $slug)
            ->exists()
        ) {
            $slug = $base.'-'.$suffix;
            $suffix++;
        }

        return $slug;
    }

    /** Las noticias con núcleo nulo pertenecen al núcleo principal. */
    public function inheritsPrincipalCampus(): bool
    {
        return true;
    }

    /**
     * URL pública de la noticia.
     */
    public function showUrl(): string
    {
        return route('news.show', ['newsPost' => $this->slug], absolute: false);
    }

    /**
     * Noticias visibles en la web pública: activas y con fecha de publicación
     * ya alcanzada.
     *
     * @param  Builder<self>  $query
     */
    public function scopePublished(Builder $query): void
    {
        $query->where('is_active', true)
            ->whereDate('date', '<=', now()->toDateString());
    }

    /**
     * Restringe las noticias privadas a los usuarios autenticados del campus.
     *
     * @param  Builder<self>  $query
     */
    public function scopeVisibleTo(Builder $query, ?User $user): void
    {
        $query->when(
            $user === null,
            static fn (Builder $query) => $query->whereIn(
                'visibility',
                [self::VISIBILITY_PUBLIC, self::VISIBILITY_BOTH],
            ),
        );
    }

    /**
     * Indica si la noticia ya puede verse en la web pública.
     */
    public function isPublished(): bool
    {
        return $this->is_active
            && $this->date->toDateString() <= now()->toDateString();
    }

    /**
     * Indica si la publicación está programada para una fecha futura.
     */
    public function isScheduled(): bool
    {
        return $this->date->toDateString() > now()->toDateString();
    }

    /**
     * Indica si la noticia es visible solo para los usuarios del campus.
     */
    public function isPrivate(): bool
    {
        return $this->visibility === self::VISIBILITY_PRIVATE;
    }

    /**
     * Indica si la noticia puede verla cualquier visitante.
     */
    public function isPubliclyVisible(): bool
    {
        return in_array(
            $this->visibility,
            [self::VISIBILITY_PUBLIC, self::VISIBILITY_BOTH],
            true,
        );
    }

    /**
     * Etiqueta legible de la visibilidad seleccionada.
     */
    public function visibilityLabel(): string
    {
        return self::visibilityOptions()[$this->visibility]
            ?? self::visibilityOptions()[self::VISIBILITY_PUBLIC];
    }

    public const VISIBILITY_PUBLIC = 'public';

    public const VISIBILITY_PRIVATE = 'private';

    public const VISIBILITY_BOTH = 'both';

    /**
     * Visibilidades disponibles, con su etiqueta para el formulario.
     *
     * @return array<string, string>
     */
    public static function visibilityOptions(): array
    {
        return [
            self::VISIBILITY_PUBLIC => 'Pública (landing y todo público)',
            self::VISIBILITY_PRIVATE => 'Privada (solo usuarios del campus)',
            self::VISIBILITY_BOTH => 'Ambas (pública y privada)',
        ];
    }

    /**
     * @return array<int, string>
     */
    public static function visibilities(): array
    {
        return array_keys(self::visibilityOptions());
    }

    public const ICON_LAPTOP = 'laptop';

    public const ICON_GRADUATION = 'graduation';

    public const ICON_GLOBE = 'globe';

    public const ICON_TROPHY = 'trophy';

    public const ICON_HANDSHAKE = 'handshake';

    public const ICON_CALENDAR = 'calendar';

    /**
     * Ilustraciones disponibles, con su etiqueta para el formulario.
     *
     * @return array<string, string>
     */
    public static function iconOptions(): array
    {
        return [
            self::ICON_LAPTOP => 'Tecnología',
            self::ICON_GRADUATION => 'Graduación',
            self::ICON_GLOBE => 'Internacional',
            self::ICON_TROPHY => 'Logro',
            self::ICON_HANDSHAKE => 'Alianza',
            self::ICON_CALENDAR => 'Evento',
        ];
    }

    /**
     * @return array<int, string>
     */
    public static function icons(): array
    {
        return array_keys(self::iconOptions());
    }

    /**
     * Etiqueta legible de la ilustración seleccionada.
     */
    public function iconLabel(): string
    {
        return self::iconOptions()[$this->icon] ?? self::iconOptions()[self::ICON_LAPTOP];
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'date' => 'date',
            'sort_order' => 'integer',
            'is_active' => 'boolean',
        ];
    }
}
