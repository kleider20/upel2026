<?php

namespace Database\Seeders\EmailTemplates;

use App\Models\EmailTemplate;
use Illuminate\Database\Seeder;

/**
 * EN: Seeds the "password reset" email template (idempotent).
 * ES: Siembra la plantilla de correo "restablecimiento de contraseña" (idempotente).
 */
class PasswordResetTemplateSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        EmailTemplate::query()->updateOrCreate(
            ['key' => 'password_reset'],
            [
                'name' => 'Restablecimiento de contraseña',
                'subject' => 'Restablecimiento de contraseña - UPEL',
                'title' => 'Restablecer contraseña',
                'body' => '<p>Hola <strong>{{usuario}}</strong>: Recibimos una solicitud para restablecer la contraseña de tu cuenta en la Plataforma Académica UPEL. Este enlace vence en <strong>{{minutos_expiracion}}</strong> minutos. Si no solicitaste este cambio, puedes ignorar este mensaje.</p>',
                'button_text' => 'Restablecer contraseña',
                'available_variables' => [
                    'usuario' => 'Nombre del usuario',
                    'correo' => 'Correo de la cuenta',
                    'url_restablecer' => 'Enlace seguro de restablecimiento',
                    'minutos_expiracion' => 'Minutos de vigencia del enlace',
                ],
                'is_active' => true,
            ],
        );
    }
}
