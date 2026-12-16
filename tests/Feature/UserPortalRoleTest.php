<?php

use App\Enums\Role;
use App\Models\User;
use Database\Seeders\Core\RolePermissionSeeder;

beforeEach(function () {
    $this->seed(RolePermissionSeeder::class);
});

test('resolves the principal role by institutional hierarchy, not insertion order', function () {
    $deanFirst = User::factory()->create()->assignRole([
        Role::Decano->value,
        Role::Profesor->value,
    ]);
    $professorFirst = User::factory()->create()->assignRole([
        Role::Profesor->value,
        Role::Decano->value,
    ]);

    expect($deanFirst->portalRole())->toBe(Role::Decano)
        ->and($professorFirst->portalRole())->toBe(Role::Decano);
});

test('composes the portal role label for multi-role users in hierarchy order', function () {
    $dean = User::factory()->create()->assignRole([
        Role::Profesor->value,
        Role::Decano->value,
    ]);

    expect($dean->portalRoleLabel())->toBe('Decano · Profesor');
});

test('returns the plain label for single-role users and null for roleless users', function () {
    $professor = User::factory()->create()->assignRole(Role::Profesor->value);
    $roleless = User::factory()->create();

    expect($professor->portalRoleLabel())->toBe('Profesor')
        ->and($professor->portalRole())->toBe(Role::Profesor)
        ->and($roleless->portalRole())->toBeNull()
        ->and($roleless->portalRoleLabel())->toBeNull();
});

test('ranks the super administrator above every other active role', function () {
    $superAdmin = User::factory()->create()->assignRole([
        Role::Profesor->value,
        Role::Admin->value,
        Role::SuperAdmin->value,
    ]);

    expect($superAdmin->portalRole())->toBe(Role::SuperAdmin)
        ->and($superAdmin->portalRoleLabel())->toBe('Superadministrador · Administrador del sistema · Profesor');
});
