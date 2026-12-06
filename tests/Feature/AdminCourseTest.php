<?php

use App\Enums\Role;
use App\Models\Course;
use App\Models\StudentProfile;
use App\Models\User;
use Database\Seeders\Core\RolePermissionSeeder;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function () {
    $this->seed(RolePermissionSeeder::class);
});

function courseManager(): User
{
    $user = User::factory()->create();
    $user->assignRole(Role::Admin->value);

    return $user;
}

/** @return array<string, mixed> */
function coursePayload(): array
{
    return [
        'name' => 'Diplomado en Docencia Virtual',
        'category' => 'diplomado',
        'vicerrectorado' => 'extension',
        'description' => 'Diseña aulas virtuales efectivas y gestiona entornos LMS.',
        'modality' => 'online',
        'duration_weeks' => 12,
        'workload_hours' => 120,
        'price' => 'Certificado',
        'icon' => 'monitor',
        'audience' => 'publico',
        'color' => 'upel',
        'is_active' => true,
    ];
}

test('guests are redirected to the admin login', function () {
    $this->get(route('admin.courses.index'))
        ->assertRedirect(route('admin.login'));
});

test('staff without permission cannot manage courses', function () {
    $user = User::factory()->create();
    $user->assignRole(Role::PersonalAdministrativo->value);

    $this->actingAs($user)
        ->get(route('admin.courses.index'))
        ->assertForbidden();

    $this->actingAs($user)
        ->get(route('admin.courses.create'))
        ->assertForbidden();
});

test('administrator can list, create, edit, and delete courses', function () {
    $admin = courseManager();

    $this->actingAs($admin)
        ->get(route('admin.courses.index'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('admin/courses/index')
            ->where('can_manage', true)
            ->has('courses', 0));

    $this->actingAs($admin)
        ->post(route('admin.courses.store'), coursePayload())
        ->assertRedirect(route('admin.courses.index'));

    $course = Course::query()->firstOrFail();

    expect($course->name)->toBe('Diplomado en Docencia Virtual')
        ->and($course->category)->toBe('diplomado')
        ->and($course->vicerrectorado)->toBe('extension')
        ->and($course->modality)->toBe('online')
        ->and($course->audience)->toBe('publico')
        ->and($course->color)->toBe('upel')
        ->and($course->is_active)->toBeTrue();

    $this->actingAs($admin)
        ->put(route('admin.courses.update', $course), [
            ...coursePayload(),
            'name' => 'Diplomado actualizado',
            'category' => 'curso',
            'vicerrectorado' => 'docencia',
            'modality' => 'mixta',
            'audience' => 'postgrado',
            'color' => 'verde',
            'is_active' => false,
        ])
        ->assertRedirect(route('admin.courses.index'));

    expect($course->fresh()->name)->toBe('Diplomado actualizado')
        ->and($course->fresh()->category)->toBe('curso')
        ->and($course->fresh()->vicerrectorado)->toBe('docencia')
        ->and($course->fresh()->modality)->toBe('mixta')
        ->and($course->fresh()->audience)->toBe('postgrado')
        ->and($course->fresh()->color)->toBe('verde')
        ->and($course->fresh()->is_active)->toBeFalse();

    $this->actingAs($admin)
        ->delete(route('admin.courses.destroy', $course))
        ->assertRedirect(route('admin.courses.index'));

    expect(Course::query()->count())->toBe(0);
});

test('the form validates course data', function () {
    $admin = courseManager();

    $this->actingAs($admin)
        ->post(route('admin.courses.store'), [
            ...coursePayload(),
            'name' => '',
            'category' => 'inexistente',
            'vicerrectorado' => 'inexistente',
            'modality' => 'inexistente',
            'audience' => 'inexistente',
            'duration_weeks' => 0,
        ])
        ->assertSessionHasErrors(['name', 'category', 'vicerrectorado', 'modality', 'audience', 'duration_weeks']);
});

test('the landing page shows active offers for public, non-teaching professionals and teachers', function () {
    Course::factory()->create([
        'name' => 'Curso público',
        'category' => 'curso',
        'vicerrectorado' => 'extension',
        'audience' => 'publico',
        'is_active' => true,
    ]);
    Course::factory()->create([
        'name' => 'Componente Docente (Programa de Capacitación Pedagógica para Profesionales No Docentes)',
        'category' => 'diplomado',
        'vicerrectorado' => 'extension',
        'audience' => 'profesionales_no_docentes',
        'workload_hours' => 240,
        'price' => 'Bs. 3.500',
        'is_active' => true,
    ]);
    Course::factory()->create([
        'name' => 'Taller exclusivo docentes',
        'category' => 'taller',
        'vicerrectorado' => 'docencia',
        'audience' => 'docente',
        'is_active' => true,
    ]);
    Course::factory()->create([
        'name' => 'Postgrado privado',
        'audience' => 'postgrado',
        'is_active' => true,
    ]);
    Course::factory()->create([
        'name' => 'Curso inactivo',
        'audience' => 'publico',
        'is_active' => false,
    ]);

    $this->get(route('landing'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('landing/index')
            ->has('courses', 3)
            ->where('courses.0.audience', fn ($v) => in_array($v, ['publico', 'profesionales_no_docentes', 'docente'], true))
            ->where('courses.1.audience', fn ($v) => in_array($v, ['publico', 'profesionales_no_docentes', 'docente'], true))
            ->where('courses.2.audience', fn ($v) => in_array($v, ['publico', 'profesionales_no_docentes', 'docente'], true))
            ->where('courses', fn ($courses) => collect($courses)->contains('name', 'Componente Docente (Programa de Capacitación Pedagógica para Profesionales No Docentes)')
                && collect($courses)->contains('name', 'Curso público')
                && collect($courses)->contains('name', 'Taller exclusivo docentes')
                && ! collect($courses)->contains('name', 'Postgrado privado')
                && ! collect($courses)->contains('name', 'Curso inactivo'))
            ->where('courses', fn ($courses) => collect($courses)->contains(fn ($c) => $c['name'] === 'Componente Docente (Programa de Capacitación Pedagógica para Profesionales No Docentes)'
                && $c['category'] === 'diplomado'
                && $c['category_label'] === 'Diplomado / Programa'
                && $c['vicerrectorado'] === 'extension'
                && $c['vicerrectorado_label'] === 'Extensión'
                && $c['audience'] === 'profesionales_no_docentes'
                && $c['price'] === 'Bs. 3.500'
                && $c['hours'] === 240)));
});

test('the landing page exposes category and vicerrectorado labels for public cards', function () {
    Course::factory()->create([
        'name' => 'Curso visible',
        'category' => 'curso',
        'vicerrectorado' => 'docencia',
        'audience' => 'publico',
        'is_active' => true,
    ]);

    $this->get(route('landing'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('landing/index')
            ->has('courses', 1)
            ->where('courses.0.name', 'Curso visible')
            ->where('courses.0.category', 'curso')
            ->where('courses.0.category_label', 'Curso')
            ->where('courses.0.vicerrectorado', 'docencia')
            ->where('courses.0.vicerrectorado_label', 'Docencia')
            ->where('courses.0.audience_requirement', 'Todo público')
            ->where('courses.0.hours', Course::query()->where('name', 'Curso visible')->value('workload_hours')));
});

test('el egresado con título de docente ve los cursos de postgrado', function () {
    $user = User::factory()->create();
    $user->assignRole(Role::Graduado->value);

    StudentProfile::factory()->for($user)->create([
        'status' => 'egresado',
        'student_code' => 'EST-EGRESADO-001',
    ]);

    Course::factory()->create([
        'name' => 'Especialización en Evaluación',
        'category' => 'diplomado',
        'vicerrectorado' => 'investigacion_postgrado',
        'audience' => 'postgrado',
    ]);
    Course::factory()->create([
        'name' => 'Curso público',
        'audience' => 'publico',
    ]);

    $this->actingAs($user)
        ->get(route('graduate.programs'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->has('courses', 1)
            ->where('courses.0.name', 'Especialización en Evaluación'));
});
