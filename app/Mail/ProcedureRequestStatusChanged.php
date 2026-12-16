<?php

namespace App\Mail;

use App\Enums\ProcedureRequestStatus;
use App\Models\ProcedureRequest;
use App\Services\EmailTemplateRenderer;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Attachment;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class ProcedureRequestStatusChanged extends Mailable implements ShouldQueue
{
    use Queueable, SerializesModels;

    public function __construct(
        public ProcedureRequest $procedure,
        public ProcedureRequestStatus $previousStatus,
        public ?string $note = null,
    ) {}

    /**
     * EN: Build the render variables for this mail.
     * ES: Construye las variables de renderizado para este correo.
     *
     * @return array<string, scalar|null>
     */
    private function variables(): array
    {
        $statusChanged = $this->previousStatus !== $this->procedure->statusEnum();

        // EN: Avoid "Aprobado -> Aprobado" when only the official record was attached.
        // ES: Evita "Aprobado -> Aprobado" cuando solo se adjuntó la constancia oficial.
        $statusLine = $statusChanged
            ? 'Tu solicitud pasó de '.$this->previousStatus->label().' a '.$this->procedure->statusLabel().'.'
            : 'Estado actual de tu solicitud: '.$this->procedure->statusLabel().'.';

        $observation = filled($this->note)
            ? "Observación de Control de Estudios:\n".$this->note
            : '';

        $documentLine = $this->procedure->hasResponseDocument()
            ? 'Ya está disponible el documento oficial emitido por Control de Estudios. Puedes descargarlo desde tu portal estudiantil, en la sección Mis Trámites.'
            : '';

        $bodyExtra = trim(implode("\n\n", array_filter([$observation, $documentLine])));

        return [
            'estudiante' => $this->procedure->student->name ?? 'Estudiante',
            'codigo' => $this->procedure->tracking_code,
            'tramite' => $this->procedure->typeLabel(),
            'estado_anterior' => $this->previousStatus->label(),
            'estado_nuevo' => $this->procedure->statusLabel(),
            'linea_estado' => $statusLine,
            'observacion' => $this->note ?? '',
            'detalle_extra' => $bodyExtra,
            'url_tramites' => route('student.procedures.index'),
        ];
    }

    /**
     * Subject based on the new status.
     * Asunto según el nuevo estado.
     */
    public function envelope(): Envelope
    {
        $resolved = app(EmailTemplateRenderer::class)->resolve(
            'procedure_status_changed',
            $this->variables(),
            ['subject' => 'Tu trámite '.$this->procedure->tracking_code.' está '.mb_strtolower($this->procedure->statusLabel())],
        );

        return new Envelope(subject: $resolved['subject']);
    }

    /**
     * Institutional email content.
     * Contenido del correo institucional.
     */
    public function content(): Content
    {
        $variables = $this->variables();
        $resolved = app(EmailTemplateRenderer::class)->resolve('procedure_status_changed', $variables, [
            'subject' => 'Tu trámite '.$this->procedure->tracking_code.' está '.mb_strtolower($this->procedure->statusLabel()),
            'title' => 'Actualización de tu trámite',
            'body' => "Hola {{estudiante}}:\n\nTu solicitud {{codigo}} ({{tramite}}).\n\n{{linea_estado}}\n\n{{detalle_extra}}",
            'button_text' => 'Ver mis trámites',
        ]);

        return new Content(
            markdown: 'mail.templates.generic',
            with: [
                'title' => $resolved['title'],
                'body' => $resolved['body'],
                'buttonText' => $resolved['button_text'],
                'buttonUrl' => $variables['url_tramites'],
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
