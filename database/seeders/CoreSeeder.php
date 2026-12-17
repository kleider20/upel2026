<?php

namespace Database\Seeders;

use Database\Seeders\Careers\PregradoSeeder;
use Database\Seeders\Core\RolePermissionSeeder;
use Database\Seeders\EmailTemplates\PlantillasCorreoSeeder;
use Database\Seeders\SuperAdmin\SuperAdminSeeder;
use Illuminate\Database\Seeder;

/**
 * EN: Minimal production data: roles, permissions, geography, campuses and superadmin.
 * ES: Datos mínimos de producción: roles, permisos, geografía, sedes y superadmin.
 *
 * EN: Does not create demo users. A fresh install is completed with
 * `php artisan migrate` + `php artisan db:seed --class=CoreSeeder`; the
 * superadmin creates deans and operational users from the panel or CLI.
 * ES: No crea usuarios demo. Una instalación nueva se completa con
 * `php artisan migrate` + `php artisan db:seed --class=CoreSeeder`; el
 * superadministrador crea decanos y usuarios operativos desde el panel o por CLI.
 */
class CoreSeeder extends Seeder
{
    public function run(): void
    {
        $this->call([
            RolePermissionSeeder::class,
            StatesSeeder::class,
            CampusesSeeder::class,
            PregradoSeeder::class,
            PlantillasCorreoSeeder::class,
            SuperAdminSeeder::class,
        ]);
    }
}
