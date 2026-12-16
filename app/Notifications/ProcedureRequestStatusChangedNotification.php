<?php

namespace App\Notifications;

use App\Enums\ProcedureRequestStatus;
use App\Models\ProcedureRequest;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Notification;

/**
 * In-app notice sent to the student when Control de Estudios resolves a procedure.
 * Aviso en la aplicación enviado al estudiante cuando Control de Estudios atiende un trámite.
 */
class ProcedureRequestStatusChangedNotification extends Notification implements ShouldQueue
{
    use Queueable;

    /**
     * Create the notification for a resolved procedure request.
     * Crea la notificación para un trámite ya atendido.
     */
    public function __construct(
        private readonly ProcedureRequest $procedure,
        private readonly ProcedureRequestStatus $status,
        private readonly ?ProcedureRequestStatus $previousStatus = null,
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
        $statusChanged = ! $this->previousStatus instanceof ProcedureRequestStatus
            || $this->previousStatus !== $this->status;

        // EN: Avoid "Aprobado -> Aprobado" when only the official record was attached.
        // ES: Evita "Aprobado -> Aprobado" cuando solo se adjuntó la constancia oficial.
        $statusLine = $statusChanged && $this->previousStatus instanceof ProcedureRequestStatus
            ? 'Tu solicitud pasó de '.$this->previousStatus->label().' a '.$this->status->label().'.'
            : 'Estado actual de tu solicitud: '.$this->status->label().'.';

        return [
            'title' => 'Trámite estudiantil atendido',
            'message' => 'Control de Estudios '.$this->status->actionVerb()
                .' tu solicitud '.$this->procedure->typeLabel()
                .' ('.$this->procedure->tracking_code.'). '.$statusLine,
            'procedure_request_id' => $this->procedure->id,
            'tracking_code' => $this->procedure->tracking_code,
            'status' => $this->status->value,
            'destination' => 'tramites',
        ];
    }
}
