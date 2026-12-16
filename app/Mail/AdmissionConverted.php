<?php

namespace App\Mail;

use App\Models\Admission;
use App\Models\User;
use App\Services\EmailTemplateRenderer;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Attachment;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class AdmissionConverted extends Mailable implements ShouldQueue
{
    use Queueable, SerializesModels;

    public function __construct(
        public Admission $admission,
        public User $user,
        public ?string $password = null,
    ) {}

    /**
     * EN: Build the render variables for this mail.
     * ES: Construye las variables de renderizado para este correo.
     *
     * @return array<string, scalar|null>
     */
    private function variables(): array
    {
        return [
            'estudiante' => $this->user->name,
            'codigo' => $this->admission->code,
            'correo' => $this->user->email,
            'contrasena' => $this->password ?? '—',
            'carrera' => $this->admission->career?->name ?? '—',
            'codigo_estudiante' => $this->user->studentProfile?->student_code ?? '—',
            'periodo_ingreso' => $this->admission->period_year,
            'url_ingreso' => route('login'),
        ];
    }

    /**
     * Welcome subject.
     * Asunto de bienvenida.
     */
    public function envelope(): Envelope
    {
        $resolved = app(EmailTemplateRenderer::class)->resolve(
            'student_account_created',
            $this->variables(),
            ['subject' => '¡Bienvenido a la UPEL! Tus datos de acceso'],
        );

        return new Envelope(subject: $resolved['subject']);
    }

    /**
     * Email content with the initial credentials.
     * Contenido del correo con las credenciales iniciales.
     */
    public function content(): Content
    {
        $variables = $this->variables();
        $resolved = app(EmailTemplateRenderer::class)->resolve('student_account_created', $variables, [
            'subject' => '¡Bienvenido a la UPEL! Tus datos de acceso',
            'title' => '¡Bienvenido a la UPEL!',
            'body' => "Hola {{estudiante}}:\n\nTu solicitud {{codigo}} fue aprobada y ya creamos tu cuenta de estudiante en el campus virtual.\n\nCorreo de acceso: {{correo}}\nContraseña inicial: {{contrasena}}\nCarrera: {{carrera}}\nCódigo de estudiante: {{codigo_estudiante}}\nPeríodo de ingreso: {{periodo_ingreso}}\n\nIngresa al portal de estudiantes con tu correo y la contraseña inicial indicada. La primera vez te pediremos definir una contraseña personal.",
            'button_text' => 'Ingresar al campus',
        ]);

        return new Content(
            markdown: 'mail.templates.generic',
            with: [
                'title' => $resolved['title'],
                'body' => $resolved['body'],
                'buttonText' => $resolved['button_text'],
                'buttonUrl' => $variables['url_ingreso'],
                'subcopy' => null,
            ],
        );
    }

    /**
     * Attachments for the email.
     * Adjuntos del correo.
     *
     * @return array<int, Attachment>
     */
    public function attachments(): array
    {
        return [];
    }
}
