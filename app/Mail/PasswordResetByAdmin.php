<?php

namespace App\Mail;

use App\Models\User;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Attachment;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

/**
 * Temporary credentials sent after a password rescue.
 * Credenciales temporales enviadas tras un rescate de contraseña.
 */
class PasswordResetByAdmin extends Mailable implements ShouldQueue
{
    use Queueable, SerializesModels;

    public function __construct(
        public User $user,
        public string $password,
    ) {}

    /**
     * Notification subject.
     * Asunto de la notificación.
     */
    public function envelope(): Envelope
    {
        return new Envelope(
            subject: 'Restablecimos el acceso a tu cuenta UPEL',
        );
    }

    /**
     * Content with the temporary password.
     * Contenido con la contraseña temporal.
     */
    public function content(): Content
    {
        return new Content(
            markdown: 'mail.passwords.reset-by-admin',
            with: [
                'user' => $this->user,
                'password' => $this->password,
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
