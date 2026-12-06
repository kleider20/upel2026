<?php

namespace Database\Seeders\Administration;

use App\Enums\Role as RoleEnum;
use App\Models\Campus;
use App\Models\User;
use Database\Seeders\Concerns\ManagesUsersProfiles;
use Illuminate\Database\Seeder;

class AdminSeeder extends Seeder
{
    use ManagesUsersProfiles;

    /**
     * Institutional email of the system administrator.
     *
     * Correo institucional del administrador del sistema.
     */
    public const ADMIN_EMAIL = 'admin@upel.edu.ve';

    /**
     * Initial administrator password.
     *
     * Contraseña inicial del administrador.
     */
    public const ADMIN_PASSWORD = 'Admin12345!';

    /**
     * Full name of the administrator.
     *
     * Nombre completo del administrador.
     */
    public const ADMIN_NAME = 'Administrador del Sistema';

    /**
     * Creates the system administrator user.
     *
     * Crea el usuario administrador del sistema.
     */
    public function run(): void
    {
        $admin = $this->createUserWithRole(
            self::ADMIN_NAME,
            self::ADMIN_EMAIL,
            self::ADMIN_PASSWORD,
            RoleEnum::Admin,
        );

        // The nucleo scope for password resets requires its own nucleo.
        // El límite de núcleo del reseteo de contraseñas necesita un núcleo propio.
        $this->assignPrincipalCampus($admin);
    }

    /**
     * Assigns the principal nucleo when the administrator does not yet have one.
     *
     * Asigna el núcleo principal cuando el administrador aún no tiene uno.
     */
    private function assignPrincipalCampus(User $admin): void
    {
        if ($admin->campus_id !== null) {
            return;
        }

        $nucleoId = Campus::query()->where('code', 'LG')->value('id');

        if ($nucleoId !== null) {
            $admin->forceFill(['campus_id' => $nucleoId])->save();
        }
    }
}
