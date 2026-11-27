<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Storage;

/**
 * Imagen perteneciente a la galería de una noticia.
 *
 * @property int $id
 * @property int $news_post_id
 * @property string $path
 * @property string $original_name
 * @property int $size_kb
 * @property bool $is_cover
 * @property int $sort_order
 */
#[Fillable([
    'news_post_id',
    'path',
    'original_name',
    'size_kb',
    'is_cover',
    'sort_order',
])]
class NewsPostImage extends Model
{
    /**
     * URL pública de la imagen.
     */
    public function url(): string
    {
        return Storage::disk('public')->url($this->path);
    }

    /**
     * @return array<string, mixed>
     */
    public function toGalleryArray(): array
    {
        return [
            'id' => $this->id,
            'url' => $this->url(),
            'name' => $this->original_name,
            'is_cover' => $this->is_cover,
            'sort_order' => $this->sort_order,
        ];
    }

    public function post(): BelongsTo
    {
        return $this->belongsTo(NewsPost::class);
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'is_cover' => 'boolean',
            'sort_order' => 'integer',
            'size_kb' => 'integer',
        ];
    }
}
