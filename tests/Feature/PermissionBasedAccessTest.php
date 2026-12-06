<?php

use App\Enums\Permission as PermissionEnum;
use App\Enums\Role as RoleEnum;
use App\Models\User;
use Database\Seeders\Core\RolePermissionSeeder;
use Spatie\Permission\Models\Role;

beforeEach(function () {
    $this->seed(RolePermissionSeeder::class);
});

function userWithPermissions(array $permissions): User
{
    $role = Role::create(['name' => 'rol_prueba_'.uniqid(), 'guard_name' => 'web']);
    $role->syncPermissions($permissions);

    $user = User::factory()->create();
    $user->assignRole($role);

    return $user;
}

test('the super admin answers true to any permission through the gate', function () {
    $superAdmin = User::factory()->create();
    $superAdmin->assignRole(RoleEnum::SuperAdmin->value);

    expect($superAdmin->can('permiso.que.no.existe'))->toBeTrue()
        ->and($superAdmin->can(PermissionEnum::SettingsManage->value))->toBeTrue();
});

test('a role enters an admin module when it holds the permission', function () {
    $user = userWithPermissions([
        PermissionEnum::DashboardView->value,
        PermissionEnum::StudentsView->value,
    ]);

    $this->actingAs($user)
        ->get(route('admin.module', ['module' => 'students']))
        ->assertOk();
});

test('a role without the permission cannot enter the module', function () {
    $user = userWithPermissions([PermissionEnum::DashboardView->value]);

    $this->actingAs($user)
        ->get(route('admin.module', ['module' => 'students']))
        ->assertForbidden();
});

test('a role without the permission cannot open a module route', function () {
    $user = userWithPermissions([PermissionEnum::DashboardView->value]);

    $this->actingAs($user)
        ->get(route('admin.news.index'))
        ->assertForbidden();

    $this->actingAs($user)
        ->get(route('admin.system-settings.index'))
        ->assertForbidden();
});

test('view permission is not enough to perform write actions', function () {
    $user = userWithPermissions([
        PermissionEnum::DashboardView->value,
        PermissionEnum::CareersView->value,
    ]);

    $this->actingAs($user)
        ->get(route('admin.careers.index'))
        ->assertOk();

    $this->actingAs($user)
        ->post(route('admin.careers.store'), [
            'code' => 'TEST',
            'name' => 'Carrera de prueba',
            'level' => 'Pregrado',
            'duration' => 10,
        ])
        ->assertForbidden();
});

test('admin portal access is granted by the dashboard permission', function () {
    $user = userWithPermissions([PermissionEnum::DashboardView->value]);

    $this->actingAs($user)
        ->get(route('admin.dashboard'))
        ->assertOk();
});

test('admin portal access is denied without the dashboard permission', function () {
    $user = User::factory()->create();
    $user->assignRole(RoleEnum::Estudiante->value);

    $this->actingAs($user)
        ->get(route('admin.dashboard'))
        ->assertRedirect(route('dashboard'));
});
