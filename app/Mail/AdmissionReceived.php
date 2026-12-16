<?php

namespace App\Mail;

use App\Models\Admission;
use App\Services\EmailTemplateRenderer;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Attachment;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class AdmissionReceived extends Mailable implements ShouldQueue
{
    use Queueable, SerializesModels;

    public function __construct(public Admission $admission) {}

    /**
     * EN: Build the render variables for this mail.
     * ES: Construye las variables de renderizado para este correo.
     *
     * @return array<string, scalar|null>
     */
    private function variables(): array
    {
        return [
            'estudiante' => $this->admission->fullName(),
            'codigo' => $this->admission->code,
            'carrera' => $this->admission->career?->name ?? 'la UPEL',
            'modalidad' => $this->admission->modalityLabel(),
            'url_seguimiento' => $this->admission->trackingUrl((int) config('admissions.tracking_days')),
        ];
    }

    /**
     * Confirmation email subject.
     * Asunto del correo de confirmación.
     */
    public function envelope(): Envelope
    {
        $resolved = app(EmailTemplateRenderer::class)->resolve(
            'admission_received',
            $this->variables(),
            ['subject' => 'Recibimos tu solicitud de preinscripción - '.$this->admission->code],
        );

        return new Envelope(subject: $resolved['subject']);
    }

    /**
     * Email content.
     * Contenido del correo.
     */
    public function content(): Content
    {
        $variables = $this->variables();
        $resolved = app(EmailTemplateRenderer::class)->resolve('admission_received', $variables, [
            'subject' => 'Recibimos tu solicitud de preinscripción - '.$this->admission->code,
            'title' => 'Solicitud recibida',
            'body' => "Hola {{estudiante}}:\n\nRecibimos tu solicitud de preinscripción para la carrera de {{carrera}} en la modalidad {{modalidad}}.\n\nCódigo de aspirante: {{codigo}}\n\nGuarda este código como referencia de tu expediente. Para consultar el estado solo necesitas el correo y la cédula con los que te registraste.",
            'button_text' => 'Consultar mi solicitud',
        ]);

        return new Content(
            markdown: 'mail.templates.generic',
            with: [
                'title' => $resolved['title'],
                'body' => $resolved['body'],
                'buttonText' => $resolved['button_text'],
                'buttonUrl' => $variables['url_seguimiento'],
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
