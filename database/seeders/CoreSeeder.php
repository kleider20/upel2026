<?php

namespace Database\Seeders;

use Database\Seeders\Core\RolePermissionSeeder;
use Database\Seeders\SuperAdmin\SuperAdminSeeder;
use Illuminate\Database\Seeder;

/**
 * Minimal production data: roles, permissions, geography and superadmin.
 * Datos m?nimos de producci?n: roles, permisos, geograf?a y superadmin.
 *
 * Does not create demo campuses or demo users. A fresh install is completed with
 * `php artisan migrate` + `php artisan db:seed --class=CoreSeeder`; the
 * superadmin creates campuses and deans from the panel or CLI.
 * No crea sedes demo ni usuarios demo. Una instalaci?n nueva se completa con
 * `php artisan migrate` + `php artisan db:seed --class=CoreSeeder`; el
 * superadministrador crea las sedes y decanos desde el panel o por CLI.
 */
class CoreSeeder extends Seeder
{
    public function run(): void
    {
        $this->call([
            RolePermissionSeeder::class,
            StatesSeeder::class,
            SuperAdminSeeder::class,
        ]);
    }
}
