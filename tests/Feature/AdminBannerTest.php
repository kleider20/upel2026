<?php

use App\Enums\Role;
use App\Models\AdmissionWindowSetting;
use App\Models\BannerSlide;
use App\Models\EnrollmentWindowSetting;
use App\Models\User;
use Database\Seeders\Core\RolePermissionSeeder;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function () {
    $this->seed(RolePermissionSeeder::class);
});

/**
 * User with permission to manage banner publications.
 * Usuario con permisos para gestionar las publicaciones del baner.
 */
function bannerManager(): User
{
    $user = User::factory()->create();
    $user->assignRole(Role::Admin->value);

    return $user;
}

/**
 * @return array<string, mixed>
 */
function bannerPayload(): array
{
    return [
        'tag' => '🎓 Educación que transforma',
        'title_start' => 'Formamos a los',
        'title_highlight' => 'maestros',
        'title_end' => 'que construyen el futuro de Venezuela',
        'description' => 'Más de 40 años formando a los educadores de Venezuela.',
        'visual' => BannerSlide::VISUAL_IMAGE,
        'primary_label' => 'Explora nuestras carreras',
        'primary_url' => '#carreras',
        'secondary_label' => 'Conoce la UPEL',
        'secondary_url' => '#nosotros',
        'sort_order' => 3,
        'is_active' => true,
    ];
}

test('guests are redirected to the admin login', function () {
    $this->get(route('admin.banners.index'))
        ->assertRedirect(route('admin.login'));
});

test('administrative staff without permission cannot manage the banner', function () {
    $user = User::factory()->create();
    $user->assignRole(Role::PersonalAdministrativo->value);

    $this->actingAs($user)
        ->get(route('admin.banners.index'))
        ->assertForbidden();

    $this->actingAs($user)
        ->get(route('admin.banners.create'))
        ->assertForbidden();
});

test('administrator can list banner publications', function () {
    BannerSlide::factory()->create([
        'tag' => '📰 Noticia del día',
        'sort_order' => 2,
    ]);
    BannerSlide::factory()->create([
        'tag' => '🎓 Educación que transforma',
        'sort_order' => 1,
    ]);

    $this->actingAs(bannerManager())
        ->get(route('admin.banners.index'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('admin/banners/index')
            ->has('banners', 2)
            ->where('banners.0.tag', '🎓 Educación que transforma')
            ->where('banners.0.visual_label', 'Imagen del banner')
            ->where('banners.1.tag', '📰 Noticia del día')
            ->has('stats', 4)
            ->where('can_manage', true)
        );
});

test('the form expone la configuración necesaria para la vista previa', function () {
    $this->actingAs(bannerManager())
        ->get(route('admin.banners.create'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('admin/banners/form')
            ->where('banner', null)
            ->has('visual_options', 4)
        );

    $banner = BannerSlide::factory()->create();

    $this->actingAs(bannerManager())
        ->get(route('admin.banners.edit', $banner))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('admin/banners/form')
            ->where('banner.id', $banner->id)
            ->has('visual_options', 4)
        );
});

test('the administrator can crear una publicación del baner', function () {
    $this->actingAs(bannerManager())
        ->post(route('admin.banners.store'), bannerPayload())
        ->assertRedirect(route('admin.banners.index'));

    $this->assertDatabaseHas('banner_slides', [
        'tag' => '🎓 Educación que transforma',
        'title_highlight' => 'maestros',
        'visual' => 'imagen',
        'primary_label' => 'Explora nuestras carreras',
        'primary_url' => '#carreras',
        'sort_order' => 3,
        'is_active' => true,
    ]);
});

test('the administrator can editar y eliminar una publicación del baner', function () {
    $banner = BannerSlide::factory()->create();

    $this->actingAs(bannerManager())
        ->put(route('admin.banners.update', $banner), [
            ...bannerPayload(),
            'tag' => '🌎 Evento internacional',
            'visual' => BannerSlide::VISUAL_COUNTDOWN,
            'is_active' => false,
        ])
        ->assertRedirect(route('admin.banners.index'));

    $banner->refresh();

    expect($banner->tag)->toBe('🌎 Evento internacional')
        ->and($banner->visual)->toBe('countdown')
        ->and($banner->is_active)->toBeFalse();

    $this->actingAs(bannerManager())
        ->delete(route('admin.banners.destroy', $banner))
        ->assertRedirect(route('admin.banners.index'));

    expect(BannerSlide::query()->find($banner->id))->toBeNull();
});

test('se rechazan tarjetas inválidas y enlaces inseguros', function () {
    $this->actingAs(bannerManager())
        ->post(route('admin.banners.store'), [
            ...bannerPayload(),
            'visual' => 'tarjeta-inexistente',
        ])
        ->assertSessionHasErrors('visual');

    $this->actingAs(bannerManager())
        ->post(route('admin.banners.store'), [
            ...bannerPayload(),
            'primary_url' => 'javascript:alert(1)',
        ])
        ->assertSessionHasErrors('primary_url');

    expect(BannerSlide::query()->where('tag', '🎓 Educación que transforma')->exists())->toBeFalse();
});

test('the landing page publishes only active slides from newest to oldest', function () {
    BannerSlide::factory()->create([
        'tag' => 'Más antigua',
        'visual' => BannerSlide::VISUAL_IMAGE,
        'is_active' => true,
    ]);
    BannerSlide::factory()->create([
        'tag' => 'Más nueva',
        'visual' => BannerSlide::VISUAL_IMAGE,
        'is_active' => true,
    ]);
    BannerSlide::factory()->create([
        'tag' => 'Inactiva',
        'visual' => BannerSlide::VISUAL_COUNTDOWN,
        'is_active' => false,
    ]);

    $this->get(route('landing'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('landing/index')
            ->has('heroSlides', 2)
            ->where('heroSlides.0.tag', 'Más nueva')
            ->where('heroSlides.1.tag', 'Más antigua')
            ->has('admissionWindow.opens_at')
        );
});

test('the landing page keeps fallback slides when there are no publications', function () {
    $this->get(route('landing'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('landing/index')
            ->has('heroSlides', 0)
        );
});

test('administrator can upload, replace, and remove the banner image', function () {
    Storage::fake('public');

    $this->actingAs(bannerManager())
        ->post(route('admin.banners.store'), [
            ...bannerPayload(),
            'image' => UploadedFile::fake()->image('banner.jpg'),
        ])
        ->assertRedirect(route('admin.banners.index'));

    $banner = BannerSlide::query()->firstOrFail();
    $firstPath = $banner->image_path;

    expect($firstPath)->not->toBeNull()
        ->and($banner->imageUrl())->toContain('/storage/banners/');
    Storage::disk('public')->assertExists($firstPath);

    $this->actingAs(bannerManager())
        ->put(route('admin.banners.update', $banner), [
            ...bannerPayload(),
            'image' => UploadedFile::fake()->image('nuevo.png'),
        ])
        ->assertRedirect(route('admin.banners.index'));

    $banner->refresh();

    expect($banner->image_path)->not->toBe($firstPath);
    Storage::disk('public')->assertMissing($firstPath);
    Storage::disk('public')->assertExists($banner->image_path);

    $secondPath = $banner->image_path;

    $this->actingAs(bannerManager())
        ->put(route('admin.banners.update', $banner), [
            ...bannerPayload(),
            'remove_image' => true,
        ])
        ->assertRedirect(route('admin.banners.index'));

    $banner->refresh();

    expect($banner->image_path)->toBeNull();
    Storage::disk('public')->assertMissing($secondPath);
});

test('se rechaza una imagen inválida en el baner', function () {
    Storage::fake('public');

    $this->actingAs(bannerManager())
        ->post(route('admin.banners.store'), [
            ...bannerPayload(),
            'image' => UploadedFile::fake()->create('banner.pdf', 100, 'application/pdf'),
        ])
        ->assertSessionHasErrors('image');

    expect(BannerSlide::query()->count())->toBe(0);
});

test('the countdown saves the chosen date and is published on the landing page', function () {
    $this->actingAs(bannerManager())
        ->post(route('admin.banners.store'), [
            ...bannerPayload(),
            'visual' => BannerSlide::VISUAL_COUNTDOWN,
            'countdown_at' => '2026-11-20T08:00',
            'countdown_label' => 'Apertura de inscripciones',
        ])
        ->assertRedirect(route('admin.banners.index'));

    $banner = BannerSlide::query()->firstOrFail();

    expect($banner->visual)->toBe('countdown')
        ->and($banner->countdown_at)->toBe('2026-11-20T08:00:00-04:00')
        ->and($banner->countdown_label)->toBe('Apertura de inscripciones');

    $this->get(route('landing'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('heroSlides.0.visual', 'countdown')
            ->where('heroSlides.0.countdown_at', '2026-11-20T08:00:00-04:00')
            ->where('heroSlides.0.countdown_label', 'Apertura de inscripciones')
        );
});

test('se rechaza una fecha de cuenta regresiva inválida', function () {
    $this->actingAs(bannerManager())
        ->post(route('admin.banners.store'), [
            ...bannerPayload(),
            'visual' => BannerSlide::VISUAL_COUNTDOWN,
            'countdown_at' => 'no-es-una-fecha',
        ])
        ->assertSessionHasErrors('countdown_at');
});

test('una publicación puede combinar imagen y cuenta regresiva', function () {
    Storage::fake('public');

    $this->actingAs(bannerManager())
        ->post(route('admin.banners.store'), [
            ...bannerPayload(),
            'visual' => BannerSlide::VISUAL_IMAGE_COUNTDOWN,
            'image' => UploadedFile::fake()->image('banner.png'),
            'countdown_at' => '2026-11-20T08:00',
            'countdown_label' => 'Gran evento',
        ])
        ->assertRedirect(route('admin.banners.index'));

    $banner = BannerSlide::query()->firstOrFail();

    expect($banner->visual)->toBe('imagen_countdown')
        ->and($banner->image_path)->not->toBeNull()
        ->and($banner->countdown_at)->toBe('2026-11-20T08:00:00-04:00')
        ->and($banner->countdown_label)->toBe('Gran evento');

    Storage::disk('public')->assertExists($banner->image_path);

    $this->get(route('landing'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('heroSlides.0.visual', 'imagen_countdown')
            ->where('heroSlides.0.image_url', $banner->imageUrl())
            ->where('heroSlides.0.countdown_label', 'Gran evento')
        );
});

test('banner description rich html is sanitized and stored safely', function () {
    $this->actingAs(bannerManager())
        ->post(route('admin.banners.store'), [
            ...bannerPayload(),
            'description' => '<p>Texto <strong>importante</strong> <span style="color:#F59E0B">dorado</span><script>alert(1)</script></p>',
        ])
        ->assertRedirect(route('admin.banners.index'));

    $banner = BannerSlide::query()->firstOrFail();

    expect($banner->description)->toContain('<strong>importante</strong>')
        ->and($banner->description)->toContain('color: #F59E0B')
        ->and($banner->description)->not->toContain('<script')
        ->and($banner->description)->not->toContain('alert(1)');

    $this->get(route('landing'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('heroSlides.0.description', $banner->description)
        );
});

test('banner description plain text remains compatible', function () {
    $this->actingAs(bannerManager())
        ->post(route('admin.banners.store'), [
            ...bannerPayload(),
            'description' => 'Texto plano sin HTML',
        ])
        ->assertRedirect(route('admin.banners.index'));

    $banner = BannerSlide::query()->firstOrFail();
    expect($banner->description)->toBe('Texto plano sin HTML');
});

test('banner countdown can use enrollment and pre enrollment dynamic dates', function () {
    AdmissionWindowSetting::current()->update([
        'opens_on' => '2026-10-01',
        'closes_on' => '2026-10-15',
        'mode' => AdmissionWindowSetting::MODE_AUTOMATIC,
    ]);
    EnrollmentWindowSetting::current()->update([
        'opens_on' => '2026-11-20',
        'closes_on' => '2026-11-30',
        'mode' => EnrollmentWindowSetting::MODE_AUTOMATIC,
    ]);

    $this->actingAs(bannerManager())
        ->post(route('admin.banners.store'), [
            ...bannerPayload(),
            'visual' => BannerSlide::VISUAL_COUNTDOWN,
            'countdown_source' => BannerSlide::COUNTDOWN_SOURCE_PRE_ENROLLMENT,
            'countdown_label' => 'Preinscripciones desde {{fecha_preinscripcion}}',
        ])
        ->assertRedirect(route('admin.banners.index'));

    $banner = BannerSlide::query()->latest('id')->firstOrFail();
    expect($banner->countdown_source)->toBe(BannerSlide::COUNTDOWN_SOURCE_PRE_ENROLLMENT);

    $this->get(route('landing'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('heroSlides.0.countdown_at', fn ($value) => is_string($value) && str_starts_with($value, '2026-10-01'))
            ->where('heroSlides.0.countdown_label', fn ($value) => is_string($value) && str_contains($value, '2026'))
        );

    $this->actingAs(bannerManager())
        ->put(route('admin.banners.update', $banner), [
            ...bannerPayload(),
            'visual' => BannerSlide::VISUAL_IMAGE_COUNTDOWN,
            'countdown_source' => BannerSlide::COUNTDOWN_SOURCE_ENROLLMENT,
            'countdown_label' => 'Inscripciones {{fecha_inscripcion}}',
        ])
        ->assertRedirect(route('admin.banners.index'));

    $this->get(route('landing'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('heroSlides.0.visual', BannerSlide::VISUAL_IMAGE_COUNTDOWN)
            ->where('heroSlides.0.countdown_at', fn ($value) => is_string($value) && str_starts_with($value, '2026-11-20'))
        );
});

test('banner can be saved with image and countdown disabled and updated fully', function () {
    $banner = BannerSlide::factory()->create([
        'visual' => BannerSlide::VISUAL_IMAGE_COUNTDOWN,
        'is_active' => true,
    ]);

    $this->actingAs(bannerManager())
        ->put(route('admin.banners.update', $banner), [
            ...bannerPayload(),
            'tag' => 'Solo texto',
            'title_start' => 'Titulo',
            'title_highlight' => 'nuevo',
            'title_end' => 'completo',
            'description' => '<p>Descripcion <strong>actualizada</strong></p>',
            'visual' => BannerSlide::VISUAL_NONE,
            'primary_label' => 'Boton principal',
            'primary_url' => '#carreras',
            'secondary_label' => 'Boton secundario',
            'secondary_url' => '#nosotros',
            'is_active' => false,
        ])
        ->assertRedirect(route('admin.banners.index'));

    $banner->refresh();

    expect($banner->tag)->toBe('Solo texto')
        ->and($banner->visual)->toBe(BannerSlide::VISUAL_NONE)
        ->and($banner->is_active)->toBeFalse()
        ->and($banner->description)->toContain('<strong>actualizada</strong>');
});
