<?php

namespace App\Mail;

use App\Enums\AdmissionStatus;
use App\Models\Admission;
use App\Services\EmailTemplateRenderer;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Attachment;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class AdmissionStatusChanged extends Mailable implements ShouldQueue
{
    use Queueable, SerializesModels;

    public function __construct(
        public Admission $admission,
        public AdmissionStatus $previousStatus,
        public ?string $note = null,
    ) {}

    /**
     * EN: Template key by admission status (approved/rejected get dedicated templates).
     * ES: Clave de plantilla según estado (aprobada/rechazada tienen plantilla propia).
     */
    private function templateKey(): string
    {
        return match ($this->admission->statusEnum()) {
            AdmissionStatus::Aprobada, AdmissionStatus::Convertida => 'admission_approved',
            AdmissionStatus::Rechazada => 'admission_rejected',
            default => 'admission_status_changed',
        };
    }

    /**
     * EN: Build the render variables for this mail.
     * ES: Construye las variables de renderizado para este correo.
     *
     * @return array<string, scalar|null>
     */
    private function variables(): array
    {
        $missing = collect($this->admission->missingRequiredDocuments())
            ->map(fn ($document) => '- '.$document->label())
            ->implode("\n");

        return [
            'estudiante' => $this->admission->fullName(),
            'codigo' => $this->admission->code,
            'carrera' => $this->admission->career?->name ?? 'la UPEL',
            'estado_anterior' => $this->previousStatus->label(),
            'estado_nuevo' => $this->admission->statusLabel(),
            'descripcion_estado' => $this->admission->statusEnum()->description(),
            'observacion' => $this->note ?? '',
            'documentos_pendientes' => $missing !== '' ? $missing : 'Ninguno.',
            'url_seguimiento' => $this->admission->trackingUrl((int) config('admissions.tracking_days')),
        ];
    }

    /**
     * Subject based on the new status.
     * Asunto según el nuevo estado.
     */
    public function envelope(): Envelope
    {
        $resolved = app(EmailTemplateRenderer::class)->resolve(
            $this->templateKey(),
            $this->variables(),
            ['subject' => 'Tu solicitud '.$this->admission->code.' está '.mb_strtolower($this->admission->statusLabel())],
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
        $resolved = app(EmailTemplateRenderer::class)->resolve($this->templateKey(), $variables, [
            'subject' => 'Tu solicitud '.$this->admission->code.' está '.mb_strtolower($this->admission->statusLabel()),
            'title' => 'Actualización de tu solicitud',
            'body' => "Hola {{estudiante}}:\n\nTu solicitud {{codigo}} pasó de {{estado_anterior}} a {{estado_nuevo}}.\n\n{{descripcion_estado}}\n\nObservación: {{observacion}}\n\nDocumentos pendientes:\n{{documentos_pendientes}}",
            'button_text' => 'Ver mi solicitud',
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
