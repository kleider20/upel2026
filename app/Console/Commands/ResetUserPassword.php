<?php

namespace App\Console\Commands;

use App\Enums\Role;
use App\Models\User;
use App\Services\AuditLogger;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class ResetUserPassword extends Command
{
    protected $signature = 'users:reset-password
                            {email : Correo de la cuenta a rescatar}
                            {--force : Permite rescatar al superadministrador y omite la confirmación}';

    protected $description = 'Rescata una contraseña por emergencia y la muestra una sola vez en consola';

    /**
     * Resets the password without storing it in plain text or sending it by email.
     * Restablece la contraseña sin guardarla en claro ni enviarla por correo.
     */
    public function handle(): int
    {
        $email = (string) $this->argument('email');

        $user = User::query()->where('email', $email)->first();

        if ($user === null) {
            $this->error('No existe ninguna cuenta con el correo '.$email.'.');

            return self::FAILURE;
        }

        $isSuperAdmin = $user->hasRole(Role::SuperAdmin->value);

        if ($isSuperAdmin && ! $this->option('force')) {
            $this->error('La contraseña del superadministrador solo se rescata por Artisan con --force.');

            return self::FAILURE;
        }

        if (! $this->option('force')
            && ! $this->confirm('¿Restablecer la contraseña de '.$user->email.'?', false)) {
            $this->warn('Operación cancelada. No se modificó la contraseña.');

            return self::SUCCESS;
        }

        $password = Str::password(32);

        $user->forceFill([
            'password' => Hash::make($password),
            'must_change_password' => true,
        ])->save();

        app(AuditLogger::class)->log('Contraseña restablecida por Artisan', [
            'target_id' => $user->id,
            'target_email' => $user->email,
            'is_superadmin' => $isSuperAdmin,
        ]);

        $this->info('Contraseña temporal de '.$user->email.': '.$password);
        $this->warn('Se muestra una sola vez. El usuario deberá definir una contraseña nueva al ingresar.');

        return self::SUCCESS;
    }
}
