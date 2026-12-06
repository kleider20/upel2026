<?php

namespace App\Notifications;

use App\Models\StudentSuspension;
use Illuminate\Notifications\Notification;

/**
 * Notice to the student when the third failed attempt of a subject is detected.
 * Aviso al estudiante cuando se detecta el tercer reprobazo de una materia.
 */
class StudentSuspendedNotification extends Notification
{
    public function __construct(private readonly StudentSuspension $suspension) {}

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
            'title' => 'Inscripción suspendida',
            'message' => 'Has reprobado una materia por tercera vez. Debes dirigirte a control de estudios antes de inscribirte.',
            'student_suspension_id' => $this->suspension->id,
            'destination' => 'inscripciones',
        ];
    }
}
