<?php

use App\Console\Commands\ResetUserPassword;
use App\Enums\Permission;
use App\Enums\Role;
use App\Mail\PasswordResetByAdmin;
use App\Models\Campus;
use App\Models\User;
use App\Services\CampusContextResolver;
use Database\Seeders\Core\RolePermissionSeeder;
use Database\Seeders\SuperAdmin\SuperAdminSeeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Spatie\Permission\Models\Role as SpatieRole;

beforeEach(function () {
    $this->seed(RolePermissionSeeder::class);
});

/**
 * Create a user with a specific role and nucleus.
 * Crea un usuario con un rol y un núcleo concretos.
 */
function createPasswordResetUser(Role $role, ?int $nucleoId = 1): User
{
    $user = User::factory()->create(['campus_id' => $nucleoId]);
    $user->assignRole($role->value);

    return $user;
}

test('los roles con permiso de reseteo son admin, decano, coordinador y superadministrador', function () {
    foreach ([Role::SuperAdmin, Role::Admin, Role::Decano, Role::CoordinadorAcademico] as $role) {
        expect(SpatieRole::findByName($role->value)->hasPermissionTo(Permission::PasswordReset->value))->toBeTrue();
    }

    expect(SpatieRole::findByName(Role::PersonalAdministrativo->value)->hasPermissionTo(Permission::PasswordReset->value))->toBeFalse();
});

test('el seeder crea un superadministrador con contraseña aleatoria y la muestra una vez', function () {
    $this->artisan('db:seed', [
        '--class' => SuperAdminSeeder::class,
        '--force' => true,
    ])
        ->expectsOutputToContain('Contraseña inicial del superadministrador:')
        ->assertSuccessful();

    app(CampusContextResolver::class)->seeAll();

    $superAdmin = User::query()->where('email', SuperAdminSeeder::SUPERADMIN_EMAIL)->firstOrFail();

    expect($superAdmin->hasRole(Role::SuperAdmin->value))->toBeTrue()
        ->and($superAdmin->sees_all_campuses)->toBeTrue()
        ->and($superAdmin->must_change_password)->toBeTrue()
        ->and(Hash::check('Admin12345!', $superAdmin->password))->toBeFalse();
});

test('el seeder no sobrescribe la contraseña de un superadministrador existente', function () {
    $superAdmin = createPasswordResetUser(Role::SuperAdmin);
    $superAdmin->forceFill(['email' => SuperAdminSeeder::SUPERADMIN_EMAIL])->save();
    $originalHash = $superAdmin->password;

    $this->artisan('db:seed', [
        '--class' => SuperAdminSeeder::class,
        '--force' => true,
    ])
        ->expectsOutputToContain('ya existía')
        ->assertSuccessful();

    expect($superAdmin->fresh()->password)->toBe($originalHash);
});

test('un administrador restablece la contraseña de un estudiante de su núcleo', function () {
    Mail::fake();

    $admin = createPasswordResetUser(Role::Admin);
    $student = createPasswordResetUser(Role::Estudiante);

    $response = $this->actingAs($admin)
        ->post(route('admin.users.password.reset', ['user' => $student->id]));

    $response->assertRedirect();
    $student->refresh();

    expect($student->must_change_password)->toBeTrue()
        ->and(Hash::check('password', $student->password))->toBeFalse();

    Mail::assertQueued(PasswordResetByAdmin::class, static fn (PasswordResetByAdmin $mail): bool => $mail->user->id === $student->id
        && Hash::check($mail->password, $student->password));

    expect($response->getSession()->get('initial_password_token'))->toBeString();
});

it('niega el reseteo de cuentas administrativas', function (Role $targetRole) {
    Mail::fake();

    $admin = createPasswordResetUser(Role::Admin);
    $target = createPasswordResetUser($targetRole);

    $this->actingAs($admin)
        ->post(route('admin.users.password.reset', ['user' => $target->id]))
        ->assertForbidden();

    Mail::assertNothingQueued();
})->with([
    'admin' => Role::Admin,
    'decano' => Role::Decano,
    'coordinador' => Role::CoordinadorAcademico,
    'personal administrativo' => Role::PersonalAdministrativo,
]);

test('el administrador con sees_all_campuses sigue limitado a su núcleo', function () {
    Mail::fake();

    $admin = createPasswordResetUser(Role::Admin);
    $admin->forceFill(['sees_all_campuses' => true])->save();
    app(CampusContextResolver::class)->seeAll();

    $otroCampus = Campus::query()->where('code', 'IPC-01')->firstOrFail();
    $student = createPasswordResetUser(Role::Estudiante, $otroCampus->id);

    $this->actingAs($admin)
        ->post(route('admin.users.password.reset', ['user' => $student->id]))
        ->assertForbidden();

    Mail::assertNothingQueued();
});

test('el superadministrador puede socorrer a un decano de otro núcleo', function () {
    Mail::fake();

    $superAdmin = createPasswordResetUser(Role::SuperAdmin);
    $superAdmin->forceFill(['sees_all_campuses' => true])->save();
    app(CampusContextResolver::class)->seeAll();

    $otroCampus = Campus::query()->where('code', 'IPC-01')->firstOrFail();
    $dean = createPasswordResetUser(Role::Decano, $otroCampus->id);

    $this->actingAs($superAdmin)
        ->post(route('admin.users.password.reset', ['user' => $dean->id]))
        ->assertRedirect();

    expect($dean->fresh()->must_change_password)->toBeTrue();

    Mail::assertQueued(PasswordResetByAdmin::class);
});

test('el panel nunca permite restablecer al superadministrador', function () {
    Mail::fake();

    $actor = createPasswordResetUser(Role::SuperAdmin);
    $target = createPasswordResetUser(Role::SuperAdmin);

    $this->actingAs($actor)
        ->post(route('admin.users.password.reset', ['user' => $target->id]))
        ->assertForbidden();

    Mail::assertNothingQueued();
});

test('la contraseña restablecida se revela una sola vez', function () {
    Mail::fake();

    $coordinator = createPasswordResetUser(Role::CoordinadorAcademico);
    $professor = createPasswordResetUser(Role::Profesor);

    $response = $this->actingAs($coordinator)
        ->post(route('admin.users.password.reset', ['user' => $professor->id]));

    $token = $response->getSession()->get('initial_password_token');
    $url = route('admin.users.password.credentials', ['user' => $professor->id]);

    $first = $this->actingAs($coordinator)
        ->get($url.'?token='.$token)
        ->assertOk()
        ->json();

    expect($first['email'])->toBe($professor->email)
        ->and(Hash::check($first['password'], $professor->fresh()->password))->toBeTrue();

    $this->actingAs($coordinator)
        ->get($url.'?token='.$token)
        ->assertNotFound();
});

test('el panel no permite asignar el rol superadministrador', function () {
    $admin = createPasswordResetUser(Role::Admin);
    $target = createPasswordResetUser(Role::Estudiante);
    $superAdminRole = SpatieRole::findByName(Role::SuperAdmin->value);

    $this->actingAs($admin)
        ->put(route('admin.roles.users.update', $target), [
            'roles' => [$superAdminRole->id],
            'permissions' => [],
        ])
        ->assertSessionHasErrors('roles');

    expect($target->fresh()->hasRole(Role::SuperAdmin->value))->toBeFalse();
});

test('el panel no permite modificar la cuenta ni el rol del superadministrador', function () {
    $superAdmin = createPasswordResetUser(Role::SuperAdmin);
    $admin = createPasswordResetUser(Role::Admin);
    $superAdminRole = SpatieRole::findByName(Role::SuperAdmin->value);

    $this->actingAs($admin)
        ->put(route('admin.roles.users.update', $superAdmin), [
            'roles' => [$superAdminRole->id],
            'permissions' => [],
        ])
        ->assertForbidden();

    $this->actingAs($admin)
        ->put(route('admin.roles.update', $superAdminRole), ['permissions' => []])
        ->assertForbidden();
});

test('el comando exige --force para rescatar al superadministrador', function () {
    $superAdmin = createPasswordResetUser(Role::SuperAdmin);

    $this->artisan(ResetUserPassword::class, ['email' => $superAdmin->email])
        ->assertFailed();

    expect($superAdmin->fresh()->must_change_password)->toBeFalse();

    $this->artisan(ResetUserPassword::class, [
        'email' => $superAdmin->email,
        '--force' => true,
    ])
        ->expectsOutputToContain('Contraseña temporal de')
        ->assertSuccessful();

    expect($superAdmin->fresh()->must_change_password)->toBeTrue();
});

test('el comando rescata al superadministrador sin enviar correo y deja auditoría', function () {
    Mail::fake();

    $superAdmin = createPasswordResetUser(Role::SuperAdmin);

    $this->artisan(ResetUserPassword::class, [
        'email' => $superAdmin->email,
        '--force' => true,
    ])->assertSuccessful();

    Mail::assertNothingQueued();

    expect(DB::table('system_logs')
        ->where('message', 'Contraseña restablecida por Artisan')
        ->exists())->toBeTrue();
});
