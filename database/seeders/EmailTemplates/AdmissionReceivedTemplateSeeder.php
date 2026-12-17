<?php

namespace Database\Seeders\EmailTemplates;

use App\Models\EmailTemplate;
use Illuminate\Database\Seeder;

/**
 * EN: Seeds the "admission received" email template (idempotent).
 * ES: Siembra la plantilla de correo "preinscripción recibida" (idempotente).
 */
class AdmissionReceivedTemplateSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        EmailTemplate::query()->updateOrCreate(
            ['key' => 'admission_received'],
            [
                'name' => 'Preinscripción recibida',
                'subject' => 'Recibimos tu solicitud de preinscripción - {{codigo}}',
                'title' => 'Solicitud recibida',
                'body' => '<p>Hola <strong>{{estudiante}}</strong>: Recibimos tu solicitud de preinscripción para la carrera de <strong>{{carrera}}</strong> en la modalidad <strong>{{modalidad}}</strong>. Código de aspirante: <strong>{{codigo}}</strong> Guarda este código como referencia de tu expediente. Para consultar el estado solo necesitas el correo y la cédula con los que te registraste.</p>',
                'button_text' => 'Consultar mi solicitud',
                'available_variables' => [
                    'estudiante' => 'Nombre completo del aspirante',
                    'codigo' => 'Código de aspirante',
                    'carrera' => 'Carrera seleccionada',
                    'modalidad' => 'Modalidad de estudio',
                    'url_seguimiento' => 'Enlace de seguimiento de la solicitud',
                ],
                'is_active' => true,
            ],
        );
    }
}
