<?php

namespace Database\Seeders\SuperAdmin;

use App\Enums\Role as RoleEnum;
use App\Models\User;
use Database\Seeders\Concerns\SyncsRolePermissions;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class SuperAdminSeeder extends Seeder
{
    use SyncsRolePermissions;

    /**
     * Correo institucional del superadministrador.
     */
    public const SUPERADMIN_EMAIL = 'superadmin@upel.edu.ve';

    /**
     * Nombre completo del superadministrador.
     */
    public const SUPERADMIN_NAME = 'Superadministrador UPEL';

    /**
     * Crea la única cuenta superadministradora con una contraseña aleatoria.
     *
     * La contraseña se muestra una sola vez en consola: no se guarda en claro,
     * no viaja por correo y no se sobrescribe si el usuario ya existe.
     */
    public function run(): void
    {
        $this->syncPermissions();
        $this->syncRolePermissions(RoleEnum::SuperAdmin);

        $password = Str::password(32);

        $user = User::query()->firstOrCreate(
            ['email' => self::SUPERADMIN_EMAIL],
            [
                'name' => self::SUPERADMIN_NAME,
                'password' => Hash::make($password),
                'must_change_password' => true,
                'sees_all_campuses' => true,
            ],
        );

        if (! $user->hasVerifiedEmail()) {
            $user->markEmailAsVerified();
        }

        $this->assignExistingRoles($user, [RoleEnum::SuperAdmin]);

        if (! $user->sees_all_campuses) {
            $user->forceFill(['sees_all_campuses' => true])->save();
        }

        if (! $user->wasRecentlyCreated) {
            $this->command?->warn('El superadministrador ya existía; su contraseña no fue modificada.');

            return;
        }

        $this->command?->info('Contraseña inicial del superadministrador: '.$password);
        $this->command?->warn('Cópiala ahora: no se volverá a mostrar. Debes cambiarla en el primer ingreso.');
    }
}
