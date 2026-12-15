<?php

namespace App\Mail;

use App\Enums\ProcedureRequestStatus;
use App\Models\ProcedureRequest;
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
     * Subject based on the new status.
     * Asunto según el nuevo estado.
     */
    public function envelope(): Envelope
    {
        return new Envelope(
            subject: 'Tu trámite '.$this->procedure->tracking_code.' está '.mb_strtolower($this->procedure->statusLabel()),
        );
    }

    /**
     * Institutional email content.
     * Contenido del correo institucional.
     */
    public function content(): Content
    {
        return new Content(
            markdown: 'mail.procedures.status-changed',
            with: [
                'procedure' => $this->procedure,
                'previousStatus' => $this->previousStatus,
                'note' => $this->note,
                'proceduresUrl' => route('student.procedures'),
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
