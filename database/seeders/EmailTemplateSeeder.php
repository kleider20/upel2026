<?php

namespace Database\Seeders;

use Database\Seeders\EmailTemplates\EmailTemplatesSeeder;
use Illuminate\Database\Seeder;

/**
 * EN: Backward-compatible wrapper that delegates to the modular email template seeders.
 * ES: Envoltorio compatible hacia atrás que delega en los seeders modulares de plantillas de correo.
 */
class EmailTemplateSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $this->call(EmailTemplatesSeeder::class);
    }
}
