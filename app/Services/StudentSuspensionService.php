<?php

namespace App\Services;

use App\Enums\SuspensionResolution;
use App\Models\StudentSuspension;
use App\Models\User;
use App\Notifications\StudentSuspendedNotification;
use App\Support\StudentEnrollment;

/**
 * Syncs the suspension notice with StudentEnrollment's live calculation.
 * Sincroniza el aviso de suspensión con el cálculo en vivo de StudentEnrollment.
 *
 * The rule that blocks enrollment remains StudentEnrollment::conditions().
 * This service only persists the notice, the academic-control decision, and the
 * one-time notification, so the admin panel and student portal show the same case.
 * La regla que bloquea la inscripción sigue siendo StudentEnrollment::conditions().
 * Este servicio solo persiste el aviso, la decisión de control de estudios y la
 * notificación única, para que el panel y el portal muestren el mismo caso.
 */
class StudentSuspensionService
{
    public function __construct(private readonly AuditLogger $audit) {}

    /**
     * Creates the record and notifies once when the third failure appears.
     * Crea el registro y avisa una sola vez cuando aparece el tercer reprobado.
     *
     * Business rule / Regla de negocio: a student is suspended when they reach
     * 3 failed attempts in the same subject (see StudentEnrollment::MAX_ATTEMPTS).
     * We only create one suspension record (latest existing wins) and notify once.
     * Un estudiante se suspende al alcanzar 3 reprobados en la misma materia
     * (ver StudentEnrollment::MAX_ATTEMPTS). Solo se crea un registro (el último
     * existente prevalece) y se notifica una sola vez.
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
            'campus_id' => $student->campus_id,
            'subject_ids' => $subjectIds,
            'resolution' => SuspensionResolution::Pendiente,
        ]);

        $student->notify(new StudentSuspendedNotification($suspension));
        $suspension->forceFill(['notified_at' => now()])->save();

        $this->audit->log('Suspensión detectada por tercer reprobado', [
            'student_id' => $student->id,
            'student_email' => $student->email,
            'subject_ids' => $subjectIds,
            'suspension_id' => $suspension->id,
        ]);

        return $suspension;
    }

    /**
     * Latest record for the student, without creating a new one.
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
     * Decision data for the student portal.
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
