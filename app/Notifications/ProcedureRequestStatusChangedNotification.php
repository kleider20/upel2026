<?php

namespace App\Notifications;

use App\Enums\ProcedureRequestStatus;
use App\Models\ProcedureRequest;
use Illuminate\Notifications\Notification;

/**
 * In-app notice sent to the student when Control de Estudios resolves a procedure.
 * Aviso en la aplicación enviado al estudiante cuando Control de Estudios atiende un trámite.
 */
class ProcedureRequestStatusChangedNotification extends Notification
{
    /**
     * Create the notification for a resolved procedure request.
     * Crea la notificación para un trámite ya atendido.
     */
    public function __construct(
        private readonly ProcedureRequest $procedure,
        private readonly ProcedureRequestStatus $status,
    ) {}

    /**
     * Delivery channels for the notification.
     * Canales de entrega de la notificación.
     *
     * @return array<int, string>
     */
    public function via(object $notifiable): array
    {
        return ['database'];
    }

    /**
     * Database representation of the notification.
     * Representación en base de datos de la notificación.
     *
     * @return array<string, int|string>
     */
    public function toDatabase(object $notifiable): array
    {
        return [
            'title' => 'Trámite estudiantil atendido',
            'message' => 'Control de Estudios '.$this->status->actionVerb()
                .' tu solicitud '.$this->procedure->typeLabel()
                .' ('.$this->procedure->tracking_code.').',
            'procedure_request_id' => $this->procedure->id,
            'tracking_code' => $this->procedure->tracking_code,
            'status' => $this->status->value,
            'destination' => 'tramites',
        ];
    }
}
