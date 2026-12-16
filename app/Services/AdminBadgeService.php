<?php

namespace App\Services;

use App\Enums\AdmissionDocumentStatus;
use App\Enums\AdmissionStatus;
use App\Enums\Permission;
use App\Enums\ProcedureRequestStatus;
use App\Models\Admission;
use App\Models\AdmissionDocument;
use App\Models\ProcedureRequest;
use App\Models\User;
use Illuminate\Support\Facades\Cache;

/**
 * Pending counters for the admin sidebar and notification bell.
 * Contadores pendientes para el menú lateral administrativo y la campana.
 *
 * EN: Extracted from HandleInertiaRequests so controllers can invalidate the
 * cache at the same mutation points that push realtime events. Results are
 * cached per user and active campus for a short TTL: the 12-second badge
 * polling no longer re-runs the Eloquent counts on every request, while
 * `flush()` (called on admissions/procedures/documents mutations) makes the
 * badges fresh again immediately after any change. Campus isolation keeps
 * being enforced by the BelongsToCampus global scopes at query time.
 * ES: Extraído de HandleInertiaRequests para que los controladores invaliden
 * la caché en los mismos puntos de mutación que empujan eventos en tiempo
 * real. Los resultados se cachean por usuario y sede activa con un TTL corto:
 * el sondeo de insignias cada 12 segundos ya no repite los conteos Eloquent en
 * cada petición, mientras que `flush()` (invocado al mutar admisiones,
 * trámites y documentos) devuelve las insignias a su valor fresco de inmediato.
 * El aislamiento por sede sigue aplicándose en la consulta mediante los scopes
 * globales de BelongsToCampus.
 */
class AdminBadgeService
{
    /**
     * EN: Cache key prefix; the numeric generation suffix invalidates every
     * user entry at once.
     * ES: Prefijo de clave de caché; el sufijo numérico de generación
     * invalida todas las entradas de usuarios de golpe.
     */
    private const CACHE_PREFIX = 'admin-badges';

    private const GENERATION_KEY = 'admin-badges:generation';

    /**
     * EN: Short TTL so any mutation point missed by `flush()` self-heals
     * quickly during badge polling.
     * ES: TTL corto para que cualquier punto de mutación que `flush()` no
     * cubra se autocorrija rápido durante el sondeo de insignias.
     */
    private const TTL_SECONDS = 45;

    public function __construct(private readonly CampusContextResolver $campusContext) {}

    /**
     * Badge payload shared with the admin portal (same shape as before).
     * Payload de insignias compartido con el portal administrativo (misma forma que antes).
     *
     * @return array{notifications: int, admissions: int, procedures: int, pending_signatures: int, documents: int}
     */
    public function badges(?User $user): array
    {
        $empty = [
            'notifications' => 0,
            'admissions' => 0,
            'procedures' => 0,
            'documents' => 0,
        ];

        if ($user === null) {
            return $empty;
        }

        $isAdminContext = $user->getRoleNames()->isNotEmpty() || $user->getAllPermissions()->isNotEmpty();

        if (! $isAdminContext) {
            return $empty;
        }

        // EN: Scope key keeps users with campus switching (matrix admins) from
        // reading counters computed under a different campus context.
        // ES: La clave de scope evita que usuarios con cambio de sede (admins
        // matriz) lean contadores calculados bajo otro contexto de sede.
        $scope = (string) ($this->campusContext->currentId() ?? 'all');

        return $this->cached($user, $scope, static function () use ($user): array {
            return [
                'notifications' => $user->unreadNotifications()->count(),
                'admissions' => $user->can(Permission::AdmissionsView->value)
                    ? Admission::query()
                        ->whereIn('status', [AdmissionStatus::Recibida->value, AdmissionStatus::EnRevision->value])
                        ->count()
                    : 0,
                'procedures' => $user->can(Permission::AdmissionsManage->value)
                    ? ProcedureRequest::query()
                        ->whereIn('status', [
                            ProcedureRequestStatus::Pendiente->value,
                            ProcedureRequestStatus::EnProceso->value,
                        ])
                        ->count()
                    : 0,
                'documents' => $user->can(Permission::AdmissionsView->value)
                    ? AdmissionDocument::query()
                        ->where('status', AdmissionDocumentStatus::Pendiente->value)
                        ->whereHas('admission')
                        ->count()
                    : 0,
            ];
        });
    }

    /**
     * EN: Invalidates every cached admin badge entry; call after any mutation
     * that changes admissions, procedures or pending documents.
     * ES: Invalida todas las entradas de insignias administrativas cacheadas;
     * invocar tras cualquier mutación que cambie admisiones, trámites o
     * documentos pendientes.
     */
    public static function flush(): void
    {
        Cache::increment(self::GENERATION_KEY);
    }

    /**
     * @param  callable(): array{notifications: int, admissions: int, procedures: int, documents: int}  $compute
     * @return array{notifications: int, admissions: int, procedures: int, pending_signatures: int, documents: int}
     */
    private function cached(User $user, string $scope, callable $compute): array
    {
        $generation = (int) Cache::get(self::GENERATION_KEY, 0);

        return Cache::remember(
            self::CACHE_PREFIX.'.'.$user->id.'.'.$scope.'.'.$generation,
            self::TTL_SECONDS,
            $compute,
        );
    }
}
