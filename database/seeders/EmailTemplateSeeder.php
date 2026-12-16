<?php

namespace Database\Seeders;

use App\Models\EmailTemplate;
use App\Models\SystemSetting;
use Illuminate\Database\Seeder;

/**
 * EN: Seeds editable institutional email templates and mail layout defaults (idempotent).
 * ES: Siembra plantillas institucionales de correo editables y valores del marco de correo (idempotente).
 */
class EmailTemplateSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $this->seedMailLayout();
        $this->seedTemplates();
    }

    /**
     * EN: Store default mail header/footer settings without overwriting admin edits.
     * ES: Guarda valores por defecto del encabezado/pie sin sobrescribir ediciones del admin.
     */
    private function seedMailLayout(): void
    {
        $defaults = [
            'mail_header_title' => 'UPEL - IMPM',
            'mail_header_subtitle' => "Universidad Pedagógica Experimental Libertador\nInstituto de Mejoramiento Profesional del Magisterio",
            'mail_header_bg' => '#0B2C5F',
            'mail_footer_text' => 'Este es un mensaje automático generado por la Plataforma Académica UPEL - IMPM. Por favor, no responda directamente a este correo.',
            'mail_footer_copyright' => '© {{anio}} UPEL - IMPM. Todos los derechos reservados.',
        ];

        foreach ($defaults as $key => $value) {
            SystemSetting::query()->firstOrCreate(
                ['key' => $key],
                ['value' => $value, 'type' => 'text', 'group' => 'mail', 'description' => 'Configuración del marco de correo institucional.'],
            );
        }

        // EN: Normalize copyright year token for stored default; runtime footer already shows year.
        // ES: Normaliza el token de año para el valor guardado; el pie ya muestra el año en ejecución.
        $copyright = SystemSetting::query()->where('key', 'mail_footer_copyright')->first();
        if ($copyright && str_contains((string) $copyright->value, '{{year}}')) {
            $copyright->update(['value' => '© '.date('Y').' UPEL - IMPM. Todos los derechos reservados.']);
        }
    }

    /**
     * EN: Seed the default email templates (upsert by key).
     * ES: Siembra las plantillas de correo por defecto (upsert por clave).
     */
    private function seedTemplates(): void
    {
        $templates = [
            [
                'key' => 'procedure_status_changed',
                'name' => 'Actualización de trámite estudiantil',
                'subject' => 'Tu trámite {{codigo}} fue actualizado',
                'title' => 'Actualización de tu trámite',
                'body' => '<p>Hola {{estudiante}}:</p><p>Control de Estudios {{accion}} tu solicitud de {{tramite}} (<strong>{{codigo}}</strong>).</p><p>{{linea_estado}}</p><p>{{detalle_extra}}</p>',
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
            ],
            [
                'key' => 'admission_received',
                'name' => 'Preinscripción recibida',
                'subject' => 'Recibimos tu solicitud de preinscripción - {{codigo}}',
                'title' => 'Solicitud recibida',
                'body' => '<p>Hola {{estudiante}}:</p><p>Recibimos tu solicitud de preinscripción para la carrera de {{carrera}} en la modalidad {{modalidad}}.</p><p><strong>Código de aspirante:</strong> <strong>{{codigo}}</strong></p><p>Guarda este código como referencia de tu expediente. Para consultar el estado solo necesitas el correo y la cédula con los que te registraste.</p>',
                'button_text' => 'Consultar mi solicitud',
                'available_variables' => [
                    'estudiante' => 'Nombre completo del aspirante',
                    'codigo' => 'Código de aspirante',
                    'carrera' => 'Carrera seleccionada',
                    'modalidad' => 'Modalidad de estudio',
                    'url_seguimiento' => 'Enlace de seguimiento de la solicitud',
                ],
            ],
            [
                'key' => 'admission_approved',
                'name' => 'Admisión aprobada',
                'subject' => 'Tu solicitud <strong>{{codigo}}</strong> fue aprobada',
                'title' => 'Actualización de tu solicitud',
                'body' => '<p>Hola {{estudiante}}:</p><p>Tu solicitud <strong>{{codigo}}</strong> pasó de {{estado_anterior}} a {{estado_nuevo}}.</p><p>{{descripcion_estado}}</p><p>{{observacion}}</p>',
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
            ],
            [
                'key' => 'admission_rejected',
                'name' => 'Admisión rechazada / con observaciones',
                'subject' => 'Tu solicitud <strong>{{codigo}}</strong> tiene una actualización',
                'title' => 'Actualización de tu solicitud',
                'body' => '<p>Hola {{estudiante}}:</p><p>Tu solicitud <strong>{{codigo}}</strong> pasó de {{estado_anterior}} a {{estado_nuevo}}.</p><p>{{descripcion_estado}}</p><p><strong>Observación del equipo de admisión:</strong><br>{{observacion}}</p><p><strong>Documentos pendientes:</strong><br>{{documentos_pendientes}}</p>',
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
            ],
            [
                'key' => 'admission_status_changed',
                'name' => 'Cambio de estado de admisión (general)',
                'subject' => 'Tu solicitud <strong>{{codigo}}</strong> está {{estado_nuevo}}',
                'title' => 'Actualización de tu solicitud',
                'body' => '<p>Hola {{estudiante}}:</p><p>Tu solicitud <strong>{{codigo}}</strong> pasó de {{estado_anterior}} a {{estado_nuevo}}.</p><p>{{descripcion_estado}}</p><p>{{observacion}}</p><p><strong>Documentos pendientes:</strong><br>{{documentos_pendientes}}</p>',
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
            ],
            [
                'key' => 'student_account_created',
                'name' => 'Cuenta de estudiante creada',
                'subject' => '¡Bienvenido a la UPEL! Tus datos de acceso',
                'title' => '¡Bienvenido a la UPEL!',
                'body' => '<p>Hola {{estudiante}}:</p><p>Tu solicitud <strong>{{codigo}}</strong> fue aprobada y ya creamos tu cuenta de estudiante en el campus virtual.</p><p><strong>Correo de acceso:</strong> {{correo}}<br><strong>Contraseña inicial:</strong> {{contrasena}}<br><strong>Carrera:</strong> {{carrera}}<br><strong>Código de estudiante:</strong> {{codigo_estudiante}}<br><strong>Período de ingreso:</strong> {{periodo_ingreso}}</p><p>Ingresa al portal de estudiantes con tu correo y la contraseña inicial indicada. La primera vez te pediremos definir una contraseña personal.</p>',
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
            ],
            [
                'key' => 'password_reset',
                'name' => 'Restablecimiento de contraseña',
                'subject' => 'Restablecimiento de contraseña - UPEL',
                'title' => 'Restablecer contraseña',
                'body' => '<p>Hola {{usuario}}:</p><p>Recibimos una solicitud para restablecer la contraseña de tu cuenta en la Plataforma Académica UPEL.</p><p>Este enlace vence en {{minutos_expiracion}} minutos. Si no solicitaste este cambio, puedes ignorar este mensaje.</p>',
                'button_text' => 'Restablecer contraseña',
                'available_variables' => [
                    'usuario' => 'Nombre del usuario',
                    'correo' => 'Correo de la cuenta',
                    'url_restablecer' => 'Enlace seguro de restablecimiento',
                    'minutos_expiracion' => 'Minutos de vigencia del enlace',
                ],
            ],
        ];

        foreach ($templates as $template) {
            EmailTemplate::query()->updateOrCreate(
                ['key' => $template['key']],
                [
                    'name' => $template['name'],
                    'subject' => $template['subject'],
                    'title' => $template['title'],
                    'body' => $template['body'],
                    'button_text' => $template['button_text'],
                    'available_variables' => $template['available_variables'],
                    'is_active' => true,
                ],
            );
        }
    }
}
