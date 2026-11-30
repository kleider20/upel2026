<?php

namespace Database\Seeders;

use App\Enums\Role as RoleEnum;
use App\Models\Nucleo;
use App\Models\User;
use Database\Seeders\Concerns\SyncsRolePermissions;
use Illuminate\Database\Seeder;

class AdminSeeder extends Seeder
{
    use SyncsRolePermissions;

    /**
     * Correo institucional del administrador del sistema.
     */
    public const ADMIN_EMAIL = 'admin@upel.edu.ve';

    /**
     * Contraseña inicial del administrador.
     */
    public const ADMIN_PASSWORD = 'Admin12345!';

    /**
     * Nombre completo del administrador.
     */
    public const ADMIN_NAME = 'Administrador del Sistema';

    /**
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

        // El límite de núcleo del reseteo de contraseñas necesita un núcleo propio.
        $this->assignPrincipalNucleo($admin);
    }

    /**
     * Asigna el núcleo principal cuando el administrador aún no tiene uno.
     */
    private function assignPrincipalNucleo(User $admin): void
    {
        if ($admin->nucleo_id !== null) {
            return;
        }

        $nucleoId = Nucleo::query()->where('codigo', 'LG')->value('id');

        if ($nucleoId !== null) {
            $admin->forceFill(['nucleo_id' => $nucleoId])->save();
        }
    }
}
