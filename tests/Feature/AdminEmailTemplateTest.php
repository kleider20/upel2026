<?php

use App\Enums\ProcedureRequestStatus;
use App\Enums\Role;
use App\Models\EmailTemplate;
use App\Models\ProcedureRequest;
use App\Models\User;
use App\Notifications\ProcedureRequestStatusChangedNotification;
use App\Services\EmailTemplateRenderer;
use Database\Seeders\Core\RolePermissionSeeder;
use Database\Seeders\EmailTemplateSeeder;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function () {
    $this->seed(RolePermissionSeeder::class);
    $this->seed(EmailTemplateSeeder::class);
});

function emailTemplatesAdmin(): User
{
    $user = User::factory()->create();
    $user->assignRole(Role::Admin->value);

    return $user;
}

test('guests are redirected from the email templates editor', function () {
    $this->get('/administracion/panel/plantillas-correo')
        ->assertRedirect(route('admin.login'));
});

test('staff without settings permission cannot access email templates editor', function () {
    $user = User::factory()->create();
    $user->assignRole(Role::PersonalAdministrativo->value);

    $this->actingAs($user)
        ->get('/administracion/panel/plantillas-correo')
        ->assertForbidden();
});

test('administrator can view the email templates editor', function () {
    $admin = emailTemplatesAdmin();

    $this->actingAs($admin)
        ->get('/administracion/panel/plantillas-correo')
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('admin/email-templates/index')
            ->has('templates', 7)
            ->has('layout.mail_header_title'));
});

test('administrator can update an email template', function () {
    $admin = emailTemplatesAdmin();
    $template = EmailTemplate::query()->where('key', 'admission_received')->firstOrFail();

    $this->actingAs($admin)
        ->from('/administracion/panel/plantillas-correo')
        ->put("/administracion/panel/plantillas-correo/{$template->id}", [
            'subject' => 'Nuevo asunto {{codigo}}',
            'title' => 'Nuevo título',
            'body' => 'Hola {{estudiante}}, tu código es {{codigo}}.',
            'button_text' => 'Ver solicitud',
            'is_active' => true,
        ])
        ->assertRedirect('/administracion/panel/plantillas-correo')
        ->assertSessionHas('success');

    $template->refresh();

    expect($template->subject)->toBe('Nuevo asunto {{codigo}}')
        ->and($template->title)->toBe('Nuevo título')
        ->and($template->body)->toContain('{{codigo}}');
});

test('administrator can update the institutional mail layout', function () {
    $admin = emailTemplatesAdmin();

    $this->actingAs($admin)
        ->from('/administracion/panel/plantillas-correo')
        ->put('/administracion/panel/plantillas-correo/marco', [
            'mail_header_title' => 'UPEL IMPM',
            'mail_header_subtitle' => "Linea 1\nLinea 2",
            'mail_header_bg' => '#112233',
            'mail_footer_text' => 'Pie de prueba.',
            'mail_footer_copyright' => '© 2026 UPEL',
        ])
        ->assertRedirect('/administracion/panel/plantillas-correo')
        ->assertSessionHas('success');

    $this->assertDatabaseHas('system_settings', [
        'key' => 'mail_header_title',
        'value' => 'UPEL IMPM',
        'group' => 'mail',
    ]);
});

test('email template renderer replaces variables and escapes user content', function () {
    $renderer = app(EmailTemplateRenderer::class);

    $rendered = $renderer->renderString('Hola {{estudiante}} <b>ok</b>', [
        'estudiante' => '<script>alert(1)</script>',
    ]);

    expect($rendered)->toContain('&lt;script&gt;alert(1)&lt;/script&gt;')
        ->and($rendered)->not->toContain('<script>')
        ->and($rendered)->toContain('&lt;b&gt;ok&lt;/b&gt;');
});

test('procedure status notification avoids approved to approved wording when status did not change', function () {
    $procedure = ProcedureRequest::factory()->create([
        'status' => ProcedureRequestStatus::Aprobado->value,
    ]);

    $notification = new ProcedureRequestStatusChangedNotification(
        $procedure,
        ProcedureRequestStatus::Aprobado,
        ProcedureRequestStatus::Aprobado,
    );

    $data = $notification->toDatabase($procedure->student);

    expect($data['message'])->toContain('Estado actual de tu solicitud: Aprobado')
        ->and($data['message'])->not->toContain('pasó de Aprobado a Aprobado');
});
