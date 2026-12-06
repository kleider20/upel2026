<?php

use App\Enums\Role as RoleEnum;
use App\Models\User;
use Database\Seeders\Core\RolePermissionSeeder;

beforeEach(function () {
    $this->seed(RolePermissionSeeder::class);
});

test('super admin can open the database manager', function () {
    $superAdmin = User::factory()->create();
    $superAdmin->assignRole(RoleEnum::SuperAdmin->value);

    $this->actingAs($superAdmin)
        ->get(route('admin.database-manager.index'))
        ->assertOk();
});

test('administrators can open the database manager', function () {
    $administrator = User::factory()->create();
    $administrator->assignRole(RoleEnum::Admin->value);

    $this->actingAs($administrator)
        ->get(route('admin.database-manager.index'))
        ->assertOk();
});

test('deans cannot open the database manager', function () {
    $dean = User::factory()->create();
    $dean->assignRole(RoleEnum::Decano->value);

    $this->actingAs($dean)
        ->get(route('admin.database-manager.index'))
        ->assertForbidden();
});
