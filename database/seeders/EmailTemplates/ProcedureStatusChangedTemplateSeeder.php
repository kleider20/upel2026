<?php

namespace Database\Seeders\EmailTemplates;

use App\Models\EmailTemplate;
use Illuminate\Database\Seeder;

/**
 * EN: Seeds the "procedure status changed" email template (idempotent).
 * ES: Siembra la plantilla de correo "actualización de trámite" (idempotente).
 */
class ProcedureStatusChangedTemplateSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        EmailTemplate::query()->updateOrCreate(
            ['key' => 'procedure_status_changed'],
            [
                'name' => 'Actualización de trámite estudiantil',
                'subject' => 'Tu trámite {{codigo}} fue actualizado',
                'title' => 'Actualización de tu trámite',
                'body' => '<p>Hola <strong>{{estudiante}}</strong>: Control de Estudios <strong>{{accion}}</strong> tu solicitud de <strong>{{tramite}} ({{codigo}})</strong>. {{linea_estado}} {{detalle_extra}}</p>',
                'button_text' => 'Ver mis trámites',
                'available_variables' => [
                    'estudiante' => 'Nombre del estudiante',
                    'codigo' => 'Código de seguimiento del trámite',
                    'tramite' => 'Tipo de trámite solicitado',
                    'estado_anterior' => 'Estado anterior del trámite',
                    'estado_nuevo' => 'Estado actual del trámite',
                    'linea_estado' => 'Resumen del cambio de estado',
                    'accion' => 'Acción realizada (aprobó, rechazó, etc.)',
                    'observacion' => 'Observación de Control de Estudios',
                    'detalle_extra' => 'Detalle adicional (observación/documento)',
                    'url_tramites' => 'Enlace al portal de trámites',
                ],
                'is_active' => true,
            ],
        );
    }
}
