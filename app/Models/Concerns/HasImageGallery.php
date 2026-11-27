<?php

namespace App\Models\Concerns;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Throwable;

/**
 * Galería de imágenes con portada para modelos que necesitan varias fotos.
 *
 * El modelo que lo usa define la carpeta dentro de `Storage::disk('public')`
 * y la clase del modelo de imagen asociado.
 */
trait HasImageGallery
{
    public const MAX_IMAGES = 10;

    public const MAX_FILE_SIZE_KB = 10240;

    public const ALLOWED_MIMES = ['image/jpeg', 'image/png', 'image/webp'];

    abstract protected function galleryDirectory(): string;

    /**
     * @return class-string<Model>
     */
    abstract protected function galleryImageClass(): string;

    /**
     * Borra los archivos físicos cuando se elimina el registro.
     */
    protected static function bootHasImageGallery(): void
    {
        static::deleting(static function (Model $model): void {
            $paths = $model->images()->pluck('path')->all();

            if ($paths === []) {
                return;
            }

            DB::afterCommit(static function () use ($paths): void {
                Storage::disk('public')->delete($paths);
            });
        });
    }

    /**
     * @return HasMany<Model>
     */
    public function images(): HasMany
    {
        return $this->hasMany($this->galleryImageClass());
    }

    public function coverImage(): ?Model
    {
        if ($this->relationLoaded('images')) {
            return $this->images->firstWhere('is_cover', true);
        }

        return $this->images()
            ->where('is_cover', true)
            ->orderBy('sort_order')
            ->first();
    }

    public function coverUrl(): ?string
    {
        return $this->coverImage()?->url();
    }

    /**
     * Imágenes de la galería (todas, incluida la portada) en orden.
     *
     * @return array<int, array<string, mixed>>
     */
    public function galleryImages(): array
    {
        $images = $this->relationLoaded('images')
            ? $this->images->sortBy('sort_order')
            : $this->images()->orderBy('sort_order')->orderBy('id')->get();

        return $images
            ->map(static fn (Model $image): array => $image->toGalleryArray())
            ->values()
            ->all();
    }

    /**
     * Crea el registro y sincroniza su galería de forma atómica.
     *
     * @param  array<string, mixed>  $attributes
     * @param  array<int, UploadedFile>  $newImages
     */
    public static function createWithGallery(
        array $attributes,
        array $newImages = [],
        ?string $coverSelection = null,
    ): static {
        return DB::transaction(function () use ($attributes, $newImages, $coverSelection): static {
            /** @var static $model */
            $model = static::query()->create($attributes);
            $model->syncGallery($newImages, [], $coverSelection);

            return $model;
        });
    }

    /**
     * Actualiza el registro y sincroniza su galería de forma atómica.
     *
     * @param  array<string, mixed>  $attributes
     * @param  array<int, UploadedFile>  $newImages
     * @param  array<int, int>  $deletedIds
     */
    public function updateWithGallery(
        array $attributes,
        array $newImages = [],
        array $deletedIds = [],
        ?string $coverSelection = null,
    ): void {
        DB::transaction(function () use ($attributes, $newImages, $deletedIds, $coverSelection): void {
            $this->update($attributes);
            $this->syncGallery($newImages, $deletedIds, $coverSelection);
        });
    }

    /**
     * Sube las imágenes nuevas, elimina las marcadas y reasigna la portada.
     *
     * Los archivos subidos se registran para borrarlos si algo falla; los
     * archivos eliminados se borran solo después de confirmar la transacción.
     *
     * @param  array<int, UploadedFile>  $newImages
     * @param  array<int, int>  $deletedIds
     */
    public function syncGallery(
        array $newImages = [],
        array $deletedIds = [],
        ?string $coverSelection = null,
    ): void {
        $uploadedPaths = [];
        $deletedPaths = [];

        try {
            DB::transaction(function () use (
                $newImages,
                $deletedIds,
                $coverSelection,
                &$uploadedPaths,
                &$deletedPaths,
            ): void {
                $existing = $this->images()
                    ->orderBy('sort_order')
                    ->orderBy('id')
                    ->get()
                    ->keyBy('id');

                foreach ($deletedIds as $deletedId) {
                    $image = $existing->get((int) $deletedId);

                    if ($image === null) {
                        continue;
                    }

                    $deletedPaths[] = $image->path;
                    $image->delete();
                    $existing->forget((int) $deletedId);
                }

                if ($existing->count() + count($newImages) > self::MAX_IMAGES) {
                    throw ValidationException::withMessages([
                        'images' => 'Una noticia puede tener como máximo '.self::MAX_IMAGES.' imágenes.',
                    ]);
                }

                $kept = $existing->values()->all();
                $created = [];

                foreach ($newImages as $image) {
                    $this->validateImage($image);

                    $path = $image->store($this->galleryDirectory(), 'public');
                    $uploadedPaths[] = $path;

                    $created[] = $this->images()->create([
                        'path' => $path,
                        'original_name' => $image->getClientOriginalName(),
                        'size_kb' => (int) round($image->getSize() / 1024),
                        'is_cover' => false,
                        'sort_order' => self::MAX_IMAGES + 1,
                    ]);
                }

                $coverId = $this->resolveCoverId($coverSelection, $kept, $created);

                $position = 0;

                foreach (array_merge($kept, $created) as $image) {
                    $image->sort_order = $position++;
                    $image->is_cover = $image->id === $coverId;
                    $image->save();
                }
            });
        } catch (Throwable $exception) {
            Storage::disk('public')->delete($uploadedPaths);

            throw $exception;
        }

        if ($deletedPaths !== []) {
            DB::afterCommit(static function () use ($deletedPaths): void {
                Storage::disk('public')->delete($deletedPaths);
            });
        }
    }

    /**
     * Elimina la galería y sus archivos físicos.
     */
    public function deleteGallery(): void
    {
        $paths = $this->images()->pluck('path')->all();

        $this->images()->delete();
        Storage::disk('public')->delete($paths);
    }

    private function validateImage(mixed $image): void
    {
        if (! $image instanceof UploadedFile || ! $image->isValid()) {
            throw ValidationException::withMessages([
                'images' => 'Alguna de las imágenes no es válida.',
            ]);
        }

        if (! in_array($image->getMimeType(), self::ALLOWED_MIMES, true)) {
            throw ValidationException::withMessages([
                'images' => 'Formato no permitido. Usa imágenes JPG, PNG o WEBP.',
            ]);
        }

        if ($image->getSize() > self::MAX_FILE_SIZE_KB * 1024) {
            throw ValidationException::withMessages([
                'images' => 'Cada imagen puede pesar como máximo 10 MB.',
            ]);
        }
    }

    /**
     * @param  array<int, Model>  $kept
     * @param  array<int, Model>  $created
     */
    private function resolveCoverId(?string $selection, array $kept, array $created): ?int
    {
        if ($selection !== null && preg_match('/^existing:(\d+)$/', $selection, $matches) === 1) {
            foreach ($kept as $image) {
                if ($image->id === (int) $matches[1]) {
                    return $image->id;
                }
            }
        }

        if ($selection !== null && preg_match('/^new:(\d+)$/', $selection, $matches) === 1) {
            $index = (int) $matches[1];

            if (isset($created[$index])) {
                return $created[$index]->id;
            }
        }

        return $kept[0]->id ?? $created[0]->id ?? null;
    }
}
