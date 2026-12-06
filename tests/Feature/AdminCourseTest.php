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

test('los invitados son redirigidos al login del administrador', function () {
    $this->get(route('admin.courses.index'))
        ->assertRedirect(route('admin.login'));
});

test('el personal sin permiso no puede gestionar los cursos', function () {
    $user = User::factory()->create();
    $user->assignRole(Role::PersonalAdministrativo->value);

    $this->actingAs($user)
        ->get(route('admin.courses.index'))
        ->assertForbidden();

    $this->actingAs($user)
        ->get(route('admin.courses.create'))
        ->assertForbidden();
});

test('el administrador puede listar, crear, editar y eliminar cursos', function () {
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
        ->and($course->modality)->toBe('online')
        ->and($course->audience)->toBe('publico')
        ->and($course->color)->toBe('upel')
        ->and($course->is_active)->toBeTrue();

    $this->actingAs($admin)
        ->put(route('admin.courses.update', $course), [
            ...coursePayload(),
            'name' => 'Diplomado actualizado',
            'modality' => 'mixta',
            'audience' => 'postgrado',
            'color' => 'verde',
            'is_active' => false,
        ])
        ->assertRedirect(route('admin.courses.index'));

    expect($course->fresh()->name)->toBe('Diplomado actualizado')
        ->and($course->fresh()->modality)->toBe('mixta')
        ->and($course->fresh()->audience)->toBe('postgrado')
        ->and($course->fresh()->color)->toBe('verde')
        ->and($course->fresh()->is_active)->toBeFalse();

    $this->actingAs($admin)
        ->delete(route('admin.courses.destroy', $course))
        ->assertRedirect(route('admin.courses.index'));

    expect(Course::query()->count())->toBe(0);
});

test('el formulario valida los datos del curso', function () {
    $admin = courseManager();

    $this->actingAs($admin)
        ->post(route('admin.courses.store'), [
            ...coursePayload(),
            'name' => '',
            'modality' => 'inexistente',
            'duration_weeks' => 0,
        ])
        ->assertSessionHasErrors(['name', 'modality', 'duration_weeks']);
});

test('la landing solo publica los cursos de todo público', function () {
    Course::factory()->create([
        'name' => 'Curso público',
        'audience' => 'publico',
    ]);
    Course::factory()->create([
        'name' => 'Postgrado privado',
        'audience' => 'postgrado',
    ]);
    Course::factory()->create([
        'name' => 'Taller para docentes',
        'audience' => 'docente',
    ]);

    $this->get(route('landing'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->has('courses', 1)
            ->where('courses.0.name', 'Curso público'));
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

test('la landing muestra solo los cursos activos desde la base de datos', function () {
    Course::factory()->create([
        'name' => 'Curso visible',
        'is_active' => true,
    ]);
    Course::factory()->create([
        'name' => 'Curso oculto',
        'is_active' => false,
    ]);

    $this->get(route('landing'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('landing/index')
            ->has('courses', 1)
            ->where('courses.0.name', 'Curso visible')
            ->where('courses.0.hours', Course::query()->where('name', 'Curso visible')->value('workload_hours')));
});
