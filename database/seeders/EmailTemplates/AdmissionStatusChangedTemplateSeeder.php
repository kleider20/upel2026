<?php

namespace Database\Seeders\EmailTemplates;

use App\Models\EmailTemplate;
use Illuminate\Database\Seeder;

/**
 * EN: Seeds the "admission status changed (general)" email template (idempotent).
 * ES: Siembra la plantilla de correo "cambio de estado de admisión (general)" (idempotente).
 */
class AdmissionStatusChangedTemplateSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        EmailTemplate::query()->updateOrCreate(
            ['key' => 'admission_status_changed'],
            [
                'name' => 'Cambio de estado de admisión (general)',
                'subject' => 'Tu solicitud {{codigo}} está {{estado_nuevo}}',
                'title' => 'Actualización de tu solicitud',
                'body' => '<p>Hola <strong>{{estudiante}}</strong>: Tu solicitud <strong>{{codigo}}</strong> pasó de <strong>{{estado_anterior}}</strong> a <strong>{{estado_nuevo}}</strong>. {{descripcion_estado}} {{observacion}} Documentos pendientes: <strong>{{documentos_pendientes}}</strong></p>',
                'button_text' => 'Ver mi solicitud',
                'available_variables' => [
                    'estudiante' => 'Nombre completo del aspirante',
                    'codigo' => 'Código de aspirante',
                    'carrera' => 'Carrera seleccionada',
                    'estado_anterior' => 'Estado anterior',
                    'estado_nuevo' => 'Estado nuevo',
                    'descripcion_estado' => 'Descripción del estado',
                    'observacion' => 'Observación del equipo de admisión',
                    'documentos_pendientes' => 'Listado de documentos pendientes',
                    'url_seguimiento' => 'Enlace de seguimiento',
                ],
                'is_active' => true,
            ],
        );
    }
}
