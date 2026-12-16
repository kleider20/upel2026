<?php

namespace App\Services;

use App\Enums\ProcedureRequestStatus;
use App\Models\ProcedureRequest;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Cache;

/**
 * Counters for the student sidebar badges and notification bell.
 * Contadores para las insignias del menú y la campana del estudiante.
 *
 * EN: Extracted from HandleInertiaRequests with the same short-cache strategy
 * as AdminBadgeService: results cached per user with a 45-second TTL and
 * invalidated immediately by `flush()` whenever a procedure is resolved or a
 * notification is marked as read, so the existing badge contracts (tests and
 * UI) keep holding without changes.
 * ES: Extraído de HandleInertiaRequests con la misma estrategia de caché
 * corta que AdminBadgeService: resultados cacheados por usuario con TTL de 45
 * segundos e invalidados al instante por `flush()` cuando se resuelve un
 * trámite o se marca una notificación como leída, así los contratos de
 * insignias existentes (pruebas e interfaz) se mantienen sin cambios.
 */
class StudentBadgeService
{
    private const CACHE_PREFIX = 'student-badges';

    private const GENERATION_KEY = 'student-badges:generation';

    private const TTL_SECONDS = 45;

    /**
     * Badge payload shared with the student portal (same shape as before).
     * Payload de insignias compartido con el portal estudiantil (misma forma que antes).
     *
     * EN: `notifications` counts unread database notifications; `procedures`
     * counts resolutions the student has not opened yet plus requests still in
     * process, so the badge disappears after visiting «Mis Trámites».
     * ES: `notifications` cuenta las notificaciones no leídas; `procedures`
     * cuenta las resoluciones aún no abiertas más los trámites en proceso, así
     * la insignia desaparece después de visitar «Mis Trámites».
     *
     * @return array{notifications: int, procedures: int}
     */
    public function badges(?User $user): array
    {
        $empty = [
            'notifications' => 0,
            'procedures' => 0,
        ];

        if ($user === null || ! $user->isStudent()) {
            return $empty;
        }

        return $this->cached($user, static function () use ($user): array {
            // EN: A resolution counts as unseen while the student has not
            // opened it after the last admin review.
            // ES: Una resolución cuenta como no vista mientras el estudiante
            // no la haya abierto después de la última revisión del admin.
            $unseenResolutions = ProcedureRequest::query()
                ->where('student_id', $user->id)
                ->whereIn('status', [
                    ProcedureRequestStatus::Aprobado->value,
                    ProcedureRequestStatus::Rechazado->value,
                    ProcedureRequestStatus::Entregado->value,
                ])
                ->where(static function (Builder $query): void {
                    $query->whereNull('student_seen_at')
                        ->orWhereColumn('student_seen_at', '<', 'reviewed_at');
                })
                ->count();

            $inProcess = ProcedureRequest::query()
                ->where('student_id', $user->id)
                ->where('status', ProcedureRequestStatus::EnProceso->value)
                ->count();

            return [
                'notifications' => $user->unreadNotifications()->count(),
                'procedures' => $unseenResolutions + $inProcess,
            ];
        });
    }

    /**
     * EN: Invalidates every cached student badge entry; call after any
     * mutation that changes procedures or notifications.
     * ES: Invalida todas las entradas de insignias estudiantiles cacheadas;
     * invocar tras cualquier mutación que cambie trámites o notificaciones.
     */
    public static function flush(): void
    {
        Cache::increment(self::GENERATION_KEY);
    }

    /**
     * @param  callable(): array{notifications: int, procedures: int}  $compute
     * @return array{notifications: int, procedures: int}
     */
    private function cached(User $user, callable $compute): array
    {
        $generation = (int) Cache::get(self::GENERATION_KEY, 0);

        return Cache::remember(
            self::CACHE_PREFIX.'.'.$user->id.'.'.$generation,
            self::TTL_SECONDS,
            $compute,
        );
    }
}
