<?php

use App\Enums\Role;
use App\Models\User;
use Database\Seeders\Core\RolePermissionSeeder;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Inertia\Testing\AssertableInertia as Assert;
use Laravel\Fortify\Features;

beforeEach(function () {
    $this->seed(RolePermissionSeeder::class);
});

function securityStudent(): User
{
    $user = User::factory()->create(['must_change_password' => false]);
    $user->assignRole(Role::Estudiante->value);

    return $user;
}

test('el estudiante ve el apartado de seguridad con el estado real de la 2FA', function () {
    $this->skipUnlessFortifyHas(Features::twoFactorAuthentication());

    Features::twoFactorAuthentication([
        'confirm' => true,
        'confirmPassword' => true,
    ]);

    $user = securityStudent();
    $user->forceFill([
        'two_factor_secret' => 'test-secret',
        'two_factor_confirmed_at' => now(),
    ])->save();

    $this->actingAs($user)
        ->withSession(['auth.password_confirmed_at' => time()])
        ->get(route('student.security'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('student/security/index')
            ->where('email', $user->email)
            ->where('canManageTwoFactor', true)
            ->where('twoFactorEnabled', true)
            ->where('requiresConfirmation', true)
            ->where('passwordRules', fn (string $rules): bool => $rules !== '')
        );
});

test('la confirmación de contraseña usa el layout del portal del estudiante', function () {
    $this->actingAs(securityStudent())
        ->get(route('password.confirm'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('student/confirm-password/index')
        );
});

test('el apartado de seguridad exige confirmar la contraseña', function () {
    $this->actingAs(securityStudent())
        ->get(route('student.security'))
        ->assertRedirect(route('password.confirm'));
});

test('un usuario que no es estudiante no puede acceder a la seguridad', function () {
    $user = User::factory()->create(['must_change_password' => false]);
    $user->assignRole(Role::PersonalAdministrativo->value);

    $this->actingAs($user)
        ->withSession(['auth.password_confirmed_at' => time()])
        ->get(route('student.security'))
        ->assertForbidden();
});

test('el estudiante puede cambiar su contraseña desde el portal', function () {
    $user = securityStudent();

    $this->actingAs($user)
        ->put(route('security.password.update'), [
            'current_password' => 'password',
            'password' => 'Nueva-Clave-Segura-123',
            'password_confirmation' => 'Nueva-Clave-Segura-123',
        ])
        ->assertRedirect();

    expect(Hash::check('Nueva-Clave-Segura-123', $user->fresh()->password))->toBeTrue();
});

test('el estudiante puede solicitar el restablecimiento de su contraseña', function () {
    Notification::fake();

    $user = securityStudent();

    $this->actingAs($user)
        ->post(route('student.security.reset'))
        ->assertRedirect()
        ->assertSessionHas('success', fn (string $message): bool => str_contains($message, 'enlace'));

    Notification::assertSentTo($user, ResetPassword::class);
});
