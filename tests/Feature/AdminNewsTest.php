<?php

use App\Enums\Role;
use App\Models\NewsPost;
use App\Models\User;
use Database\Seeders\Core\RolePermissionSeeder;
use Database\Seeders\News\NewsPostSeeder;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function () {
    $this->seed(RolePermissionSeeder::class);
});

test('el seeder genera slugs aunque los eventos del modelo estén desactivados', function () {
    $this->seed(NewsPostSeeder::class);

    expect(NewsPost::query()->whereNull('slug')->count())->toBe(0);
});

/**
 * User with permissions to manage landing news.
 * Usuario con permisos para gestionar las noticias de la landing.
 */
function newsManager(): User
{
    $user = User::factory()->create();
    $user->assignRole(Role::Admin->value);

    return $user;
}

/**
 * @return array<string, mixed>
 */
function newsPayload(): array
{
    return [
        'category' => 'Académico',
        'date' => now()->subDays(3)->toDateString(),
        'title' => 'UPEL amplía su oferta de carreras 100% online para 2027',
        'excerpt' => 'Cinco nuevos programas de pregrado se suman al campus virtual.',
        'body' => "La UPEL incorpora cinco programas de pregrado al campus virtual.\n\nLas inscripciones abren en enero de 2027.",
        'icon' => NewsPost::ICON_LAPTOP,
        'link_url' => '#noticias',
        'sort_order' => 2,
        'is_active' => true,
        'visibility' => NewsPost::VISIBILITY_PUBLIC,
    ];
}

test('guests are redirected to the admin login', function () {
    $this->get(route('admin.news.index'))
        ->assertRedirect(route('admin.login'));
});

test('staff without permission cannot gestionar las noticias', function () {
    $user = User::factory()->create();
    $user->assignRole(Role::PersonalAdministrativo->value);

    $this->actingAs($user)
        ->get(route('admin.news.index'))
        ->assertForbidden();

    $this->actingAs($user)
        ->get(route('admin.news.create'))
        ->assertForbidden();
});

test('the form sugiere las categorías ya existentes en la base de datos', function () {
    NewsPost::factory()->create(['category' => 'Académico']);
    NewsPost::factory()->create(['category' => 'Graduación']);
    NewsPost::factory()->create(['category' => 'Académico']);

    $this->actingAs(newsManager())
        ->get(route('admin.news.create'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('admin/news/form')
            ->where('category_options', ['Académico', 'Graduación'])
        );

    $post = NewsPost::query()->firstOrFail();

    $this->actingAs(newsManager())
        ->get(route('admin.news.edit', $post))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('admin/news/form')
            ->where('category_options', ['Académico', 'Graduación'])
        );
});

test('the administrator can listar las noticias de la más reciente a la más antigua', function () {
    NewsPost::factory()->create([
        'category' => 'Internacional',
        'date' => now()->subDays(2)->toDateString(),
    ]);
    NewsPost::factory()->create([
        'category' => 'Académico',
        'title' => 'UPEL amplía su oferta de carreras 100% online para 2027',
        'date' => now()->subDay()->toDateString(),
    ]);

    $this->actingAs(newsManager())
        ->get(route('admin.news.index'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('admin/news/index')
            ->has('posts.data', 2)
            ->where('posts.total', 2)
            ->where('posts.current_page', 1)
            ->where('posts.data.0.category', 'Académico')
            ->where('posts.data.0.icon_label', 'Tecnología')
            ->where('posts.data.0.slug', 'upel-amplia-su-oferta-de-carreras-100-online-para-2027')
            ->where('posts.data.0.show_url', '/noticias/upel-amplia-su-oferta-de-carreras-100-online-para-2027')
            ->where('posts.data.1.category', 'Internacional')
            ->has('stats', 4)
            ->where('can_manage', true)
        );
});

test('el listado administrativo pagina de veinte en veinte', function () {
    foreach (range(1, 21) as $index) {
        NewsPost::factory()->create([
            'title' => "Noticia número {$index}",
            'date' => now()->subDays($index)->toDateString(),
        ]);
    }

    $this->actingAs(newsManager())
        ->get(route('admin.news.index'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->has('posts.data', 20)
            ->where('posts.total', 21)
            ->where('posts.current_page', 1)
            ->where('posts.last_page', 2)
            ->where('posts.data.0.title', 'Noticia número 1')
        );

    $this->actingAs(newsManager())
        ->get(route('admin.news.index', ['page' => 2]))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->has('posts.data', 1)
            ->where('posts.current_page', 2)
            ->where('posts.data.0.title', 'Noticia número 21')
        );
});

test('the administrator can crear, editar y eliminar una noticia', function () {
    $this->actingAs(newsManager())
        ->post(route('admin.news.store'), newsPayload())
        ->assertRedirect(route('admin.news.index'));

    $this->assertDatabaseHas('news_posts', [
        'category' => 'Académico',
        'title' => 'UPEL amplía su oferta de carreras 100% online para 2027',
        'icon' => 'laptop',
        'link_url' => '#noticias',
        'sort_order' => 2,
        'is_active' => true,
        'visibility' => 'public',
    ]);

    $post = NewsPost::query()->where('title', newsPayload()['title'])->firstOrFail();

    $this->actingAs(newsManager())
        ->put(route('admin.news.update', $post), [
            ...newsPayload(),
            'category' => 'Graduación',
            'icon' => NewsPost::ICON_GRADUATION,
            'is_active' => false,
            'visibility' => NewsPost::VISIBILITY_PRIVATE,
        ])
        ->assertRedirect(route('admin.news.index'));

    $post->refresh();

    expect($post->category)->toBe('Graduación')
        ->and($post->icon)->toBe('graduation')
        ->and($post->is_active)->toBeFalse()
        ->and($post->visibility)->toBe('private');

    $this->actingAs(newsManager())
        ->delete(route('admin.news.destroy', $post))
        ->assertRedirect(route('admin.news.index'));

    expect(NewsPost::query()->find($post->id))->toBeNull();
});

test('se rechazan ilustraciones inválidas, enlaces inseguros y visibilidades desconocidas', function () {
    $this->actingAs(newsManager())
        ->post(route('admin.news.store'), [
            ...newsPayload(),
            'icon' => 'sin-ilustracion',
        ])
        ->assertSessionHasErrors('icon');

    $this->actingAs(newsManager())
        ->post(route('admin.news.store'), [
            ...newsPayload(),
            'link_url' => 'javascript:alert(1)',
        ])
        ->assertSessionHasErrors('link_url');

    $this->actingAs(newsManager())
        ->post(route('admin.news.store'), [
            ...newsPayload(),
            'visibility' => 'amigos',
        ])
        ->assertSessionHasErrors('visibility');

    expect(NewsPost::query()->where('title', newsPayload()['title'])->exists())->toBeFalse();
});

test('una noticia con fecha futura se guarda programada y avisa al usuario', function () {
    $future = now()->addDays(5);

    $this->actingAs(newsManager())
        ->post(route('admin.news.store'), [
            ...newsPayload(),
            'date' => $future->toDateString(),
        ])
        ->assertRedirect(route('admin.news.index'))
        ->assertSessionHas('success', fn (string $message): bool => str_contains($message, $future->format('d/m/Y')));

    $post = NewsPost::query()->where('title', newsPayload()['title'])->firstOrFail();

    expect($post->isScheduled())->toBeTrue()
        ->and($post->isPublished())->toBeFalse();

    $this->get(route('landing'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('landing/index')
            ->has('newsPosts', 0)
        );

    $this->get(route('news.show', ['newsPost' => $post->slug]))
        ->assertNotFound();
});

test('the landing page publica solo las noticias activas y ya publicadas, de la más reciente a la más antigua', function () {
    NewsPost::factory()->create([
        'title' => 'Segunda noticia',
        'icon' => NewsPost::ICON_GLOBE,
        'date' => now()->subDays(3)->toDateString(),
    ]);
    NewsPost::factory()->create([
        'title' => 'Primera noticia',
        'icon' => NewsPost::ICON_LAPTOP,
        'date' => now()->subDay()->toDateString(),
    ]);
    NewsPost::factory()->create([
        'title' => 'Borrador',
        'date' => now()->subDay()->toDateString(),
        'is_active' => false,
    ]);
    NewsPost::factory()->create([
        'title' => 'Programada',
        'date' => now()->addWeek()->toDateString(),
    ]);

    $this->get(route('landing'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('landing/index')
            ->has('newsPosts', 2)
            ->where('newsPosts.0.title', 'Primera noticia')
            ->where('newsPosts.0.icon', 'laptop')
            ->where('newsPosts.1.title', 'Segunda noticia')
            ->where('newsPosts.1.icon', 'globe')
        );
});

test('the landing page mantiene sus noticias de respaldo si no hay publicaciones', function () {
    $this->get(route('landing'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('landing/index')
            ->has('newsPosts', 0)
        );
});

test('las noticias privadas solo se muestran a los usuarios autenticados', function () {
    NewsPost::factory()->create([
        'title' => 'Noticia privada',
        'visibility' => NewsPost::VISIBILITY_PRIVATE,
    ]);

    $this->get(route('landing'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page->has('newsPosts', 0));

    $this->get(route('news.index'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('landing/news/index')
            ->has('posts.data', 0)
            ->where('shows_private', false)
        );

    $user = User::factory()->create();

    $this->actingAs($user)
        ->get(route('landing'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->has('newsPosts', 1)
            ->where('newsPosts.0.title', 'Noticia privada')
            ->where('newsPosts.0.visibility', 'private')
        );

    $this->actingAs($user)
        ->get(route('news.index'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->has('posts.data', 1)
            ->where('shows_private', true)
        );
});

test('una noticia con visibilidad ambas se publica en la web y en el campus', function () {
    $this->actingAs(newsManager())
        ->post(route('admin.news.store'), [
            ...newsPayload(),
            'date' => now()->subDay()->toDateString(),
            'title' => 'Noticia en ambos canales',
            'visibility' => NewsPost::VISIBILITY_BOTH,
        ])
        ->assertRedirect(route('admin.news.index'))
        ->assertSessionDoesntHaveErrors();

    $post = NewsPost::query()->where('title', 'Noticia en ambos canales')->firstOrFail();

    expect($post->visibility)->toBe('both')
        ->and($post->isPrivate())->toBeFalse()
        ->and($post->isPubliclyVisible())->toBeTrue()
        ->and($post->visibilityLabel())->toBe('Ambas (pública y privada)');

    $this->get(route('landing'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->has('newsPosts', 1)
            ->where('newsPosts.0.visibility', 'both')
        );

    $this->get(route('news.index'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->has('posts.data', 1)
            ->where('posts.data.0.visibility', 'both')
        );

    $this->get(route('news.show', ['newsPost' => $post->slug]))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('post.visibility', 'both')
            ->where('post.visibility_label', 'Ambas (pública y privada)')
        );

    $this->actingAs(User::factory()->create())
        ->get(route('news.show', ['newsPost' => $post->slug]))
        ->assertOk();
});

test('el slug se genera de forma única y se mantiene al editar', function () {
    $first = NewsPost::factory()->create(['title' => 'Noticia de prueba']);
    $second = NewsPost::factory()->create(['title' => 'Noticia de prueba']);

    expect($first->slug)->toBe('noticia-de-prueba')
        ->and($second->slug)->toBe('noticia-de-prueba-2');

    $first->update(['title' => 'Noticia de prueba actualizada']);

    expect($first->refresh()->slug)->toBe('noticia-de-prueba-actualizada');
});

test('la página de detalle muestra más noticias de la misma categoría', function () {
    $post = NewsPost::factory()->create([
        'title' => 'Noticia principal',
        'category' => 'Académico',
        'excerpt' => 'Resumen de la noticia.',
        'body' => "Primer párrafo.\n\nSegundo párrafo.",
        'date' => now()->subDay()->toDateString(),
        'is_active' => true,
    ]);

    foreach (range(1, 4) as $index) {
        NewsPost::factory()->create([
            'title' => "Relacionada {$index}",
            'category' => 'Académico',
            'date' => now()->subDays($index + 1)->toDateString(),
            'is_active' => true,
        ]);
    }

    NewsPost::factory()->create([
        'title' => 'Otra categoría',
        'category' => 'Graduación',
        'date' => now()->subDays(2)->toDateString(),
        'is_active' => true,
    ]);

    $this->get(route('news.show', ['newsPost' => $post->slug]))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('landing/news/show')
            ->where('post.title', 'Noticia principal')
            ->where('post.slug', 'noticia-principal')
            ->where('post.body', "Primer párrafo.\n\nSegundo párrafo.")
            ->where('post.show_url', '/noticias/noticia-principal')
            ->has('related', 3)
            ->where('related.0.title', 'Relacionada 1')
            ->where('related.0.category', 'Académico')
            ->where('related.1.title', 'Relacionada 2')
            ->where('related.2.title', 'Relacionada 3')
        );
});

test('la página de detalle no muestra borradores, programadas ni slugs inexistentes', function () {
    $draft = NewsPost::factory()->create([
        'title' => 'Borrador secreto',
        'is_active' => false,
    ]);
    $scheduled = NewsPost::factory()->create([
        'title' => 'Programada',
        'date' => now()->addWeek()->toDateString(),
    ]);

    $this->get(route('news.show', ['newsPost' => $draft->slug]))
        ->assertNotFound();

    $this->get(route('news.show', ['newsPost' => $scheduled->slug]))
        ->assertNotFound();

    $this->get('/noticias/slug-inexistente')->assertNotFound();
});

test('la página de detalle de una noticia privada exige sesión iniciada', function () {
    $post = NewsPost::factory()->create([
        'title' => 'Noticia privada',
        'visibility' => NewsPost::VISIBILITY_PRIVATE,
    ]);

    $this->get(route('news.show', ['newsPost' => $post->slug]))
        ->assertNotFound();

    $this->actingAs(User::factory()->create())
        ->get(route('news.show', ['newsPost' => $post->slug]))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('post.title', 'Noticia privada')
            ->where('post.visibility', 'private')
        );
});

test('the landing page expone la URL de detalle en cada noticia', function () {
    NewsPost::factory()->create([
        'title' => 'Noticia con enlace',
        'date' => now()->subDay()->toDateString(),
    ]);

    $this->get(route('landing'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('newsPosts.0.slug', 'noticia-con-enlace')
            ->where('newsPosts.0.show_url', '/noticias/noticia-con-enlace')
        );
});

test('el listado público pagina de veinte en veinte y ordena por fecha descendente', function () {
    foreach (range(1, 21) as $index) {
        NewsPost::factory()->create([
            'title' => "Noticia pública {$index}",
            'date' => now()->subDays($index)->toDateString(),
        ]);
    }

    $this->get(route('news.index'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('landing/news/index')
            ->has('posts.data', 20)
            ->where('posts.total', 21)
            ->where('posts.last_page', 2)
            ->where('posts.data.0.title', 'Noticia pública 1')
        );

    $this->get(route('news.index', ['page' => 2]))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->has('posts.data', 1)
            ->where('posts.data.0.title', 'Noticia pública 21')
        );
});

test('el listado público filtra las noticias por mes y año', function () {
    $target = now()->subMonths(2)->startOfMonth();
    $other = now()->subMonths(5)->startOfMonth();

    NewsPost::factory()->create([
        'title' => 'Noticia del mes filtrado',
        'date' => $target->toDateString(),
    ]);
    NewsPost::factory()->create([
        'title' => 'Noticia de otro mes',
        'date' => $other->toDateString(),
    ]);

    $this->get(route('news.index', [
        'month' => $target->month,
        'year' => $target->year,
    ]))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->has('posts.data', 1)
            ->where('posts.data.0.title', 'Noticia del mes filtrado')
            ->where('filters.month', $target->month)
            ->where('filters.year', $target->year)
            ->has('months', 12)
        );
});

test('el comando de purga elimina las noticias con más de un año', function () {
    $old = NewsPost::factory()->create([
        'title' => 'Noticia antigua',
        'date' => now()->subYear()->subDay()->toDateString(),
    ]);
    $recent = NewsPost::factory()->create([
        'title' => 'Noticia reciente',
        'date' => now()->subMonths(6)->toDateString(),
    ]);

    $this->artisan('news:prune')->assertSuccessful();

    expect(NewsPost::query()->find($old->id))->toBeNull()
        ->and(NewsPost::query()->find($recent->id))->not->toBeNull();
});

test('el cuerpo enriquecido se sanitiza y conserva texto plano legado', function () {
    $this->actingAs(newsManager())
        ->post(route('admin.news.store'), [
            ...newsPayload(),
            'body' => '<h2>Título</h2><p>Texto con <strong>negrita</strong> y <a href="https://upel.edu.ve" onclick="alert(1)">enlace</a>.</p><script>alert("xss")</script>',
            'link_url' => '',
        ])
        ->assertRedirect(route('admin.news.index'));

    $post = NewsPost::query()->where('title', newsPayload()['title'])->firstOrFail();

    expect($post->body)->toContain('<h2>Título</h2>')
        ->and($post->body)->toContain('<strong>negrita</strong>')
        ->and($post->body)->toContain('href="https://upel.edu.ve"')
        ->and($post->body)->not->toContain('<script')
        ->and($post->body)->not->toContain('onclick')
        ->and($post->link_url)->toBeNull();

    $this->get(route('news.show', ['newsPost' => $post->slug]))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('landing/news/show')
            ->where('post.show_url', '/noticias/'.$post->slug)
            ->where('post.body', $post->body)
        );

    $this->actingAs(newsManager())
        ->put(route('admin.news.update', $post), [
            ...newsPayload(),
            'body' => "Párrafo uno.\n\nPárrafo dos.",
            'link_url' => '/noticias/'.$post->slug,
        ])
        ->assertRedirect(route('admin.news.index'));

    $post->refresh();

    expect($post->body)->toBe("Párrafo uno.\n\nPárrafo dos.")
        ->and($post->link_url)->toBe('/noticias/'.$post->slug);
});
