<?php

use App\Enums\Role;
use App\Models\User;
use Database\Seeders\Core\RolePermissionSeeder;
use Inertia\Testing\AssertableInertia as Assert;
use Laravel\Fortify\Features;

beforeEach(function () {
    $this->skipUnlessFortifyHas(Features::twoFactorAuthentication());
    $this->seed(RolePermissionSeeder::class);
});

test('two factor challenge redirects to login when not authenticated', function () {
    $response = $this->get(route('two-factor.login'));

    $response->assertRedirect(route('login'));
});

test('two factor challenge can be rendered', function () {
    Features::twoFactorAuthentication([
        'confirm' => true,
        'confirmPassword' => true,
    ]);

    $user = User::factory()->withTwoFactor()->create();
    $user->assignRole(Role::Estudiante->value);

    $this->post(route('login'), [
        'email' => $user->email,
        'password' => 'password',
        'portal' => Role::Estudiante->value,
    ]);

    $this->get(route('two-factor.login'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('auth/two-factor-challenge'),
        );
});
