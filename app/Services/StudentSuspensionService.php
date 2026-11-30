<?php

namespace App\Services;

use App\Enums\SuspensionResolution;
use App\Models\StudentSuspension;
use App\Models\User;
use App\Notifications\StudentSuspendedNotification;
use App\Support\StudentEnrollment;

/**
 * Sincroniza el aviso de suspensión con el cálculo en vivo de StudentEnrollment.
 *
 * La regla que bloquea la inscripción sigue siendo StudentEnrollment::conditions().
 * Este servicio solo persiste el aviso, la decisión de control de estudios y la
 * notificación única, para que el panel y el portal muestren el mismo caso.
 */
class StudentSuspensionService
{
    public function __construct(private readonly AuditLogger $audit) {}

    /**
     * Crea el registro y avisa una sola vez cuando aparece el tercer reprobazo.
     */
    public function sync(User $student): ?StudentSuspension
    {
        if (! $student->isStudent()) {
            return null;
        }

        $subjects = StudentEnrollment::for($student)->suspendedSubjects();

        if ($subjects->isEmpty()) {
            return null;
        }

        $subjectIds = $subjects->pluck('id')->map(static fn ($id): int => (int) $id)->values()->all();

        $suspension = StudentSuspension::query()
            ->where('user_id', $student->id)
            ->latest()
            ->first();

        if ($suspension !== null) {
            return $suspension;
        }

        $suspension = StudentSuspension::query()->create([
            'user_id' => $student->id,
            'nucleo_id' => $student->nucleo_id,
            'subject_ids' => $subjectIds,
            'resolution' => SuspensionResolution::Pendiente,
        ]);

        $student->notify(new StudentSuspendedNotification($suspension));
        $suspension->forceFill(['notified_at' => now()])->save();

        $this->audit->log('Suspensión detectada por tercer reprobazo', [
            'student_id' => $student->id,
            'student_email' => $student->email,
            'subject_ids' => $subjectIds,
            'suspension_id' => $suspension->id,
        ]);

        return $suspension;
    }

    /**
     * Último registro del estudiante, sin crear uno nuevo.
     */
    public function forStudent(User $student): ?StudentSuspension
    {
        return StudentSuspension::query()
            ->where('user_id', $student->id)
            ->latest()
            ->first();
    }

    /**
     * Datos de la decisión para el portal del estudiante.
     *
     * @param  array<string, mixed>  $suspension
     * @return array<string, mixed>
     */
    public function present(?StudentSuspension $suspension, array $suspensionData): array
    {
        if ($suspension === null) {
            return $suspensionData;
        }

        $data = $suspensionData;
        $data['resolution'] = $suspension->resolution->value;
        $data['resolution_label'] = $suspension->resolution->label();
        $data['ends_at'] = $suspension->ends_at?->format('d/m/Y');
        $data['reviewed'] = $suspension->resolution !== SuspensionResolution::Pendiente;

        $data['detail'] = match ($suspension->resolution) {
            SuspensionResolution::Pendiente => 'Control de estudios está revisando tu caso.',
            SuspensionResolution::Indefinida => 'Tu inactividad es indefinida hasta que control de estudios te reactive.',
            SuspensionResolution::HastaFecha => 'Podrás inscribirte nuevamente desde el '.$suspension->ends_at?->format('d/m/Y').'.',
            SuspensionResolution::Levantada => 'Tu suspensión fue levantada.',
        };

        return $data;
    }
}
