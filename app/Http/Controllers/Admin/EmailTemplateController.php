<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\EmailTemplate;
use App\Models\SystemSetting;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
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
            'mail_header_title' => (string) SystemSetting::get('mail_header_title', 'UPEL - IMPM'),
            'mail_header_subtitle' => (string) SystemSetting::get('mail_header_subtitle', "Universidad Pedagógica Experimental Libertador\nInstituto de Mejoramiento Profesional del Magisterio"),
            'mail_header_bg' => (string) SystemSetting::get('mail_header_bg', '#0B2C5F'),
            'mail_accent_color' => (string) SystemSetting::get('mail_accent_color', '#F59E0B'),
            'mail_button_color' => (string) SystemSetting::get('mail_button_color', '#0B2C5F'),
            'mail_footer_text' => (string) SystemSetting::get('mail_footer_text', 'Este es un mensaje automático generado por la Plataforma Académica UPEL - IMPM. Por favor, no responda directamente a este correo.'),
            'mail_footer_copyright' => (string) SystemSetting::get('mail_footer_copyright', '© '.date('Y').' UPEL - IMPM. Todos los derechos reservados.'),
            'mail_logo_left_path' => (string) SystemSetting::get('mail_logo_left_path', 'images/logos/upel-logo.png'),
            'mail_logo_right_path' => (string) SystemSetting::get('mail_logo_right_path', 'images/logos/impm-logo.png'),
            'mail_logo_left_url' => $this->logoUrl((string) SystemSetting::get('mail_logo_left_path', 'images/logos/upel-logo.png')),
            'mail_logo_right_url' => $this->logoUrl((string) SystemSetting::get('mail_logo_right_path', 'images/logos/impm-logo.png')),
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
     * EN: Update the institutional mail frame (header/footer/colors/logos) settings.
     * ES: Actualiza el marco institucional del correo (encabezado/pie/colores/logos).
     */
    public function updateLayout(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'mail_header_title' => ['required', 'string', 'max:120'],
            'mail_header_subtitle' => ['required', 'string', 'max:500'],
            'mail_header_bg' => ['required', 'string', 'regex:/^#[0-9A-Fa-f]{6}$/'],
            'mail_accent_color' => ['nullable', 'string', 'regex:/^#[0-9A-Fa-f]{6}$/'],
            'mail_button_color' => ['nullable', 'string', 'regex:/^#[0-9A-Fa-f]{6}$/'],
            'mail_footer_text' => ['required', 'string', 'max:500'],
            'mail_footer_copyright' => ['required', 'string', 'max:200'],
            'mail_logo_left' => ['nullable', 'image', 'mimes:png,jpg,jpeg,webp', 'max:2048'],
            'mail_logo_right' => ['nullable', 'image', 'mimes:png,jpg,jpeg,webp', 'max:2048'],
            'restore_logo_left' => ['nullable', 'boolean'],
            'restore_logo_right' => ['nullable', 'boolean'],
        ], [
            'mail_header_title.required' => 'El título del encabezado es obligatorio.',
            'mail_header_subtitle.required' => 'El subtítulo del encabezado es obligatorio.',
            'mail_header_bg.regex' => 'El color debe ser un valor hexadecimal válido (ej. #0B2C5F).',
            'mail_accent_color.regex' => 'El color de acento debe ser un valor hexadecimal válido (ej. #F59E0B).',
            'mail_button_color.regex' => 'El color del botón debe ser un valor hexadecimal válido (ej. #0B2C5F).',
            'mail_footer_text.required' => 'El texto del pie es obligatorio.',
            'mail_footer_copyright.required' => 'El copyright es obligatorio.',
            'mail_logo_left.image' => 'El logo izquierdo debe ser una imagen válida.',
            'mail_logo_right.image' => 'El logo derecho debe ser una imagen válida.',
        ]);

        $validated['mail_accent_color'] = $validated['mail_accent_color'] ?? (string) SystemSetting::get('mail_accent_color', '#F59E0B');
        $validated['mail_button_color'] = $validated['mail_button_color'] ?? (string) SystemSetting::get('mail_button_color', '#0B2C5F');

        foreach (['mail_header_title', 'mail_header_subtitle', 'mail_header_bg', 'mail_accent_color', 'mail_button_color', 'mail_footer_text', 'mail_footer_copyright'] as $key) {
            SystemSetting::set($key, $validated[$key], 'mail');
        }

        // EN: Restore or upload left logo. / ES: Restaura o sube el logo izquierdo.
        $this->resolveLogoSetting($request, 'mail_logo_left_path', 'mail_logo_left', 'restore_logo_left', 'images/logos/upel-logo.png');
        // EN: Restore or upload right logo. / ES: Restaura o sube el logo derecho.
        $this->resolveLogoSetting($request, 'mail_logo_right_path', 'mail_logo_right', 'restore_logo_right', 'images/logos/impm-logo.png');

        return back()->with('success', 'Marco institucional del correo actualizado.');
    }

    /**
     * EN: Resolve logo setting from restore/upload/default. / ES: Resuelve la configuración del logo por restauración/carga/defecto.
     */
    private function resolveLogoSetting(Request $request, string $settingKey, string $fileKey, string $restoreKey, string $defaultPath): void
    {
        if ($request->boolean($restoreKey)) {
            $current = (string) SystemSetting::get($settingKey, $defaultPath);
            if (str_starts_with($current, 'mail-logos/')) {
                Storage::disk('public')->delete($current);
            }

            SystemSetting::set($settingKey, $defaultPath, 'mail');

            return;
        }

        if (! $request->hasFile($fileKey)) {
            return;
        }

        $current = (string) SystemSetting::get($settingKey, $defaultPath);
        $path = $request->file($fileKey)->store('mail-logos', 'public');

        if (str_starts_with($current, 'mail-logos/') && $current !== $path) {
            Storage::disk('public')->delete($current);
        }

        SystemSetting::set($settingKey, $path, 'mail');
    }

    /**
     * EN: Resolve a public URL for a mail logo setting. / ES: Resuelve URL pública para un logo de correo.
     */
    private function logoUrl(string $path): string
    {
        if (str_starts_with($path, 'mail-logos/')) {
            return Storage::disk('public')->url($path);
        }

        return asset($path !== '' ? $path : 'images/logos/upel-logo.png');
    }
}
