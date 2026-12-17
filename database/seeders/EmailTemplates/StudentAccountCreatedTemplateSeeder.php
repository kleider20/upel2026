<?php

namespace Database\Seeders\EmailTemplates;

use App\Models\EmailTemplate;
use Illuminate\Database\Seeder;

/**
 * EN: Seeds the "student account created" email template (idempotent).
 * ES: Siembra la plantilla de correo "cuenta de estudiante creada" (idempotente).
 */
class StudentAccountCreatedTemplateSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        EmailTemplate::query()->updateOrCreate(
            ['key' => 'student_account_created'],
            [
                'name' => 'Cuenta de estudiante creada',
                'subject' => '¡Bienvenido a la UPEL! Tus datos de acceso',
                'title' => '¡Bienvenido a la UPEL!',
                'body' => '<p>Hola <strong>{{estudiante}}</strong>: Tu solicitud <strong>{{codigo}}</strong> fue aprobada y ya creamos tu cuenta de estudiante en el campus virtual. Correo de acceso: <strong>{{correo}}</strong> Contraseña inicial: <strong>{{contrasena}}</strong> Carrera: <strong>{{carrera}}</strong> Código de estudiante: <strong>{{codigo_estudiante}}</strong> Período de ingreso: <strong>{{periodo_ingreso}}</strong> Ingresa al portal de estudiantes con tu correo y la contraseña inicial indicada. La primera vez te pediremos definir una contraseña personal.</p>',
                'button_text' => 'Ingresar al campus',
                'available_variables' => [
                    'estudiante' => 'Nombre del estudiante',
                    'codigo' => 'Código de solicitud',
                    'correo' => 'Correo de acceso',
                    'contrasena' => 'Contraseña inicial',
                    'carrera' => 'Carrera',
                    'codigo_estudiante' => 'Código de estudiante',
                    'periodo_ingreso' => 'Período de ingreso',
                    'url_ingreso' => 'Enlace al portal',
                ],
                'is_active' => true,
            ],
        );
    }
}
