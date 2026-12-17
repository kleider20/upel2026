<?php

namespace Database\Seeders\EmailTemplates;

use App\Models\EmailTemplate;
use Illuminate\Database\Seeder;

/**
 * EN: Seeds the "admission rejected / observations" email template (idempotent).
 * ES: Siembra la plantilla de correo "admisión rechazada / con observaciones" (idempotente).
 */
class AdmissionRejectedTemplateSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        EmailTemplate::query()->updateOrCreate(
            ['key' => 'admission_rejected'],
            [
                'name' => 'Admisión rechazada / con observaciones',
                'subject' => 'Tu solicitud {{codigo}} tiene una actualización',
                'title' => 'Actualización de tu solicitud',
                'body' => '<p>Hola <strong>{{estudiante}}</strong>: Tu solicitud <strong>{{codigo}}</strong> pasó de <strong>{{estado_anterior}}</strong> a <strong>{{estado_nuevo}}</strong>. {{descripcion_estado}} Observación del equipo de admisión: {{observacion}} Documentos pendientes: <strong>{{documentos_pendientes}}</strong></p>',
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
