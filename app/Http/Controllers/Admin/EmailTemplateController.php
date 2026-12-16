<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\EmailTemplate;
use App\Models\SystemSetting;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/**
 * EN: Admin editor for DB-backed email templates and institutional mail frame.
 * ES: Editor administrativo de plantillas de correo en BD y marco institucional.
 */
class EmailTemplateController extends Controller
{
    /**
     * EN: Show the email templates editor with live-preview data.
     * ES: Muestra el editor de plantillas con datos para vista previa en vivo.
     */
    public function index(): Response
    {
        $templates = EmailTemplate::query()
            ->orderBy('name')
            ->get()
            ->map(fn (EmailTemplate $template): array => [
                'id' => $template->id,
                'key' => $template->key,
                'name' => $template->name,
                'subject' => $template->subject,
                'title' => $template->title,
                'body' => $template->body,
                'button_text' => $template->button_text,
                'available_variables' => $template->available_variables ?? [],
                'is_active' => $template->is_active,
                'updated_at' => $template->updated_at?->format('d/m/Y H:i'),
            ])
            ->values();

        $layout = [
            'mail_header_title' => (string) SystemSetting::get('mail_header_title', 'UPEL · IMPM'),
            'mail_header_subtitle' => (string) SystemSetting::get('mail_header_subtitle', "Universidad Pedagógica Experimental Libertador\nInstituto de Mejoramiento Profesional del Magisterio"),
            'mail_header_bg' => (string) SystemSetting::get('mail_header_bg', '#0B2C5F'),
            'mail_footer_text' => (string) SystemSetting::get('mail_footer_text', 'Este es un mensaje automático generado por la Plataforma Académica UPEL · IMPM. Por favor, no responda directamente a este correo.'),
            'mail_footer_copyright' => (string) SystemSetting::get('mail_footer_copyright', '© '.date('Y').' UPEL · IMPM. Todos los derechos reservados.'),
        ];

        return Inertia::render('admin/email-templates/index', [
            'templates' => $templates,
            'layout' => $layout,
        ]);
    }

    /**
     * EN: Update a single email template.
     * ES: Actualiza una plantilla de correo individual.
     */
    public function update(Request $request, EmailTemplate $emailTemplate): RedirectResponse
    {
        $validated = $request->validate([
            'subject' => ['required', 'string', 'max:255'],
            'title' => ['required', 'string', 'max:255'],
            'body' => ['required', 'string', 'max:5000'],
            'button_text' => ['nullable', 'string', 'max:100'],
            'is_active' => ['required', 'boolean'],
        ], [
            'subject.required' => 'El asunto es obligatorio.',
            'title.required' => 'El título es obligatorio.',
            'body.required' => 'El mensaje es obligatorio.',
        ]);

        $emailTemplate->update($validated);
        EmailTemplate::forgetCache($emailTemplate->key);

        return back()->with('success', 'Plantilla de correo actualizada.');
    }

    /**
     * EN: Update the institutional mail frame (header/footer) settings.
     * ES: Actualiza la configuración del marco institucional del correo (encabezado/pie).
     */
    public function updateLayout(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'mail_header_title' => ['required', 'string', 'max:120'],
            'mail_header_subtitle' => ['required', 'string', 'max:500'],
            'mail_header_bg' => ['required', 'string', 'regex:/^#[0-9A-Fa-f]{6}$/'],
            'mail_footer_text' => ['required', 'string', 'max:500'],
            'mail_footer_copyright' => ['required', 'string', 'max:200'],
        ], [
            'mail_header_title.required' => 'El título del encabezado es obligatorio.',
            'mail_header_subtitle.required' => 'El subtítulo del encabezado es obligatorio.',
            'mail_header_bg.regex' => 'El color debe ser un valor hexadecimal válido (ej. #0B2C5F).',
            'mail_footer_text.required' => 'El texto del pie es obligatorio.',
            'mail_footer_copyright.required' => 'El copyright es obligatorio.',
        ]);

        foreach ($validated as $key => $value) {
            SystemSetting::set($key, $value, 'mail');
        }

        return back()->with('success', 'Marco institucional del correo actualizado.');
    }
}
