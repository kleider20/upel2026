<?php

namespace App\Notifications;

use App\Models\StudentSuspension;
use Illuminate\Notifications\Notification;

/**
 * Aviso al estudiante cuando se detecta el tercer reprobazo de una materia.
 */
class StudentSuspendedNotification extends Notification
{
    public function __construct(private readonly StudentSuspension $suspension) {}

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
            'title' => 'Inscripción suspendida',
            'message' => 'Has reprobado una materia por tercera vez. Debes dirigirte a control de estudios antes de inscribirte.',
            'student_suspension_id' => $this->suspension->id,
            'destination' => 'inscripciones',
        ];
    }
}
