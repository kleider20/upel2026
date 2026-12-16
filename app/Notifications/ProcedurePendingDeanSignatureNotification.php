<?php

namespace App\Notifications;

use App\Models\ProcedureRequest;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Notification;

/**
 * EN: In-app notice sent to Dean when a procedure is ready for signature.
 * ES: Aviso en la aplicación enviado al Decano cuando un trámite está listo para firma.
 */
class ProcedurePendingDeanSignatureNotification extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(private readonly ProcedureRequest $procedure) {}

    /**
     * @return array<int, string>
     */
    public function via(object $notifiable): array
    {
        return ['database'];
    }

    /**
     * @return array<string, int|string>
     */
    public function toDatabase(object $notifiable): array
    {
        return [
            'title' => 'Constancia pendiente por firma',
            'message' => 'La solicitud '.$this->procedure->typeLabel().' ('.$this->procedure->tracking_code.') fue verificada por Control de Estudios y está pendiente por tu firma y sello.',
            'procedure_request_id' => $this->procedure->id,
            'tracking_code' => $this->procedure->tracking_code,
            'status' => $this->procedure->status,
            'destination' => 'tramites',
        ];
    }
}
