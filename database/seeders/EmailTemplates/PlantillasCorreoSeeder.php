<?php

namespace Database\Seeders\EmailTemplates;

use App\Models\SystemSetting;
use Illuminate\Database\Seeder;

/**
 * EN: Orchestrates institutional mail templates and mail frame defaults.
 * ES: Orquesta las plantillas de correo institucionales y los valores por defecto del marco.
 */
class PlantillasCorreoSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $this->seedMailLayout();

        $this->call([
            ProcedureStatusChangedTemplateSeeder::class,
            AdmissionApprovedTemplateSeeder::class,
            AdmissionRejectedTemplateSeeder::class,
            AdmissionStatusChangedTemplateSeeder::class,
            StudentAccountCreatedTemplateSeeder::class,
            AdmissionReceivedTemplateSeeder::class,
            PasswordResetTemplateSeeder::class,
        ]);
    }

    /**
     * EN: Store default mail header/footer settings without overwriting admin edits.
     * ES: Guarda valores por defecto del encabezado/pie sin sobrescribir ediciones del admin.
     */
    private function seedMailLayout(): void
    {
        $defaults = [
            'mail_header_title' => 'UPEL · IMPM',
            'mail_header_subtitle' => "Universidad Pedagógica Experimental Libertador\nInstituto de Mejoramiento Profesional del Magisterio",
            'mail_header_bg' => '#0B2C5F',
            'mail_accent_color' => '#F59E0B',
            'mail_button_color' => '#0B2C5F',
            'mail_footer_text' => 'Este es un mensaje automático generado por la Plataforma Académica UPEL · IMPM. Por favor, no responda directamente a este correo.',
            'mail_footer_copyright' => '© {{anio}} UPEL · IMPM. Todos los derechos reservados.',
            'mail_logo_left_path' => 'images/logos/upel-logo.png',
            'mail_logo_right_path' => 'images/logos/impm-logo.png',
        ];

        foreach ($defaults as $key => $value) {
            SystemSetting::query()->firstOrCreate(
                ['key' => $key],
                ['value' => $value, 'type' => 'text', 'group' => 'mail', 'description' => 'Configuración del marco de correo institucional.'],
            );
        }
    }
}
