<?php

namespace App\Console\Commands;

use App\Enums\Role;
use App\Models\User;
use Database\Seeders\Concerns\SyncsRolePermissions;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

/**
 * Create or update the superadministrator via CLI. Never from the browser.
 * Crea o actualiza el superadministrador por CLI. Nunca desde el navegador.
 *
 * Prints the temporary password once; it is not stored in plain text nor
 * sent by email. The user must define a new password upon logging in.
 * Imprime la contraseña temporal una sola vez; no la guarda en claro ni la
 * envía por correo. El usuario debe definir una contraseña nueva al ingresar.
 */
class CreateSuperAdmin extends Command
{
    use SyncsRolePermissions;

    protected $signature = 'superadmin:create
                            {email=superadmin@upel.edu.ve : Correo del superadministrador}
                            {--name=Superadministrador UPEL : Nombre completo}
                            {--force : Sobrescribe la contraseña si el usuario ya existe}';

    protected $description = 'Crea el superadministrador con contraseña temporal de un solo uso';

    public function handle(): int
    {
        $email = (string) $this->argument('email');
        $name = (string) $this->option('name');

        $this->syncPermissions();
        $role = $this->syncRolePermissions(Role::SuperAdmin);

        $user = User::query()->where('email', $email)->first();

        if ($user !== null && ! $this->option('force')) {
            $this->warn('El superadministrador ya existe. Usa --force para generar una nueva contraseña temporal.');
            $user->assignRole($role->name);
            $user->forceFill(['sees_all_campuses' => true])->save();

            return self::SUCCESS;
        }

        $password = Str::password(32);

        if ($user === null) {
            $user = new User(['email' => $email, 'name' => $name]);
        }

        $user->forceFill([
            'name' => $name,
            'email' => $email,
            'password' => Hash::make($password),
            'must_change_password' => true,
            'sees_all_campuses' => true,
            'email_verified_at' => $user->email_verified_at ?? now(),
        ])->save();

        $user->assignRole($role->name);

        $this->info('Superadministrador: '.$email);
        $this->info('Contraseña temporal: '.$password);
        $this->warn('Cópiala ahora: no se volverá a mostrar. Cambia obligatorio al primer ingreso.');

        return self::SUCCESS;
    }
}
