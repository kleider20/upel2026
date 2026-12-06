<?php

use App\Enums\Role;
use App\Models\NewsPost;
use App\Models\User;
use Database\Seeders\Core\RolePermissionSeeder;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function () {
    $this->seed(RolePermissionSeeder::class);
    Storage::fake('public');
});

function galleryManager(): User
{
    $user = User::factory()->create();
    $user->assignRole(Role::Admin->value);

    return $user;
}

/**
 * @return array<string, mixed>
 */
function galleryPayload(): array
{
    return [
        'category' => 'Académico',
        'date' => now()->subDays(3)->toDateString(),
        'title' => 'Noticia con imágenes',
        'excerpt' => 'Resumen de la noticia con galería.',
        'icon' => NewsPost::ICON_LAPTOP,
        'link_url' => null,
        'sort_order' => 0,
        'is_active' => true,
        'visibility' => NewsPost::VISIBILITY_PUBLIC,
    ];
}

test('se pueden subir varias imágenes al crear una noticia y elegir la portada', function () {
    $this->actingAs(galleryManager())
        ->post(route('admin.news.store'), [
            ...galleryPayload(),
            'images' => [
                UploadedFile::fake()->image('primera.jpg'),
                UploadedFile::fake()->image('segunda.png'),
            ],
            'cover_selection' => 'new:1',
        ])
        ->assertRedirect(route('admin.news.index'));

    $post = NewsPost::query()->firstOrFail();

    expect($post->images()->count())->toBe(2)
        ->and($post->coverImage()->original_name)->toBe('segunda.png')
        ->and($post->images()->orderBy('sort_order')->first()->original_name)->toBe('primera.jpg');

    foreach ($post->images as $image) {
        Storage::disk('public')->assertExists($image->path);
    }
});

test('si no se elige portada se usa la primera imagen', function () {
    $this->actingAs(galleryManager())
        ->post(route('admin.news.store'), [
            ...galleryPayload(),
            'images' => [
                UploadedFile::fake()->image('uno.jpg'),
                UploadedFile::fake()->image('dos.jpg'),
            ],
        ])
        ->assertRedirect(route('admin.news.index'));

    $post = NewsPost::query()->firstOrFail();

    expect($post->coverImage()->original_name)->toBe('uno.jpg')
        ->and($post->coverImage()->is_cover)->toBeTrue();
});

test('la edición permite borrar imágenes, subir nuevas y promover la portada', function () {
    $post = NewsPost::createWithGallery(galleryPayload(), [
        UploadedFile::fake()->image('antigua.jpg'),
        UploadedFile::fake()->image('segunda.jpg'),
    ]);

    $cover = $post->coverImage();
    $coverPath = $cover->path;

    $this->actingAs(galleryManager())
        ->put(route('admin.news.update', $post), [
            ...galleryPayload(),
            'deleted_images' => [$cover->id],
            'new_images' => [UploadedFile::fake()->image('nueva.png')],
            'cover_selection' => 'new:0',
        ])
        ->assertRedirect(route('admin.news.index'));

    $post->refresh();

    expect($post->images()->count())->toBe(2)
        ->and($post->coverImage()->original_name)->toBe('nueva.png');

    Storage::disk('public')->assertMissing($coverPath);
});

test('al borrar la portada se promueve la siguiente imagen disponible', function () {
    $post = NewsPost::createWithGallery(galleryPayload(), [
        UploadedFile::fake()->image('primera.jpg'),
        UploadedFile::fake()->image('segunda.png'),
        UploadedFile::fake()->image('tercera.webp'),
    ]);

    $cover = $post->coverImage();

    $post->syncGallery([], [$cover->id]);

    expect($post->refresh()->coverImage()->original_name)->toBe('segunda.png');
});

test('eliminar una noticia borra sus archivos de storage', function () {
    $post = NewsPost::createWithGallery(galleryPayload(), [
        UploadedFile::fake()->image('primera.jpg'),
        UploadedFile::fake()->image('segunda.png'),
    ]);

    $paths = $post->images->pluck('path')->all();

    DB::transaction(static fn () => $post->delete());

    foreach ($paths as $path) {
        Storage::disk('public')->assertMissing($path);
    }
});

test('se rechazan formatos, pesos y cantidades de imágenes no permitidos', function () {
    $this->actingAs(galleryManager())
        ->post(route('admin.news.store'), [
            ...galleryPayload(),
            'images' => [UploadedFile::fake()->create('documento.pdf', 100, 'application/pdf')],
        ])
        ->assertSessionHasErrors('images.0');

    $this->actingAs(galleryManager())
        ->post(route('admin.news.store'), [
            ...galleryPayload(),
            'images' => [UploadedFile::fake()->image('grande.jpg')->size(10241)],
        ])
        ->assertSessionHasErrors('images.0');

    $this->actingAs(galleryManager())
        ->post(route('admin.news.store'), [
            ...galleryPayload(),
            'images' => array_map(
                static fn (int $index): UploadedFile => UploadedFile::fake()->image("imagen-{$index}.jpg"),
                range(1, 11),
            ),
        ])
        ->assertSessionHasErrors('images');
});

test('la vista pública muestra la portada y la incluye también en la galería', function () {
    $post = NewsPost::createWithGallery([
        ...galleryPayload(),
        'title' => 'Noticia con galería',
    ], [
        UploadedFile::fake()->image('portada.jpg'),
        UploadedFile::fake()->image('detalle.png'),
        UploadedFile::fake()->image('cierre.webp'),
    ]);

    $this->get(route('news.show', ['newsPost' => $post->slug]))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('landing/news/show')
            ->where('post.cover_url', $post->coverImage()->url())
            ->has('gallery', 3)
            ->where('gallery.0.name', 'portada.jpg')
            ->where('gallery.0.is_cover', true)
            ->where('gallery.1.name', 'detalle.png')
            ->where('gallery.2.name', 'cierre.webp')
        );
});

test('una noticia sin imágenes usa el marcador de posición', function () {
    $post = NewsPost::factory()->create(['title' => 'Sin imágenes']);

    $this->get(route('news.show', ['newsPost' => $post->slug]))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('post.cover_url', null)
            ->has('gallery', 0)
        );
});
