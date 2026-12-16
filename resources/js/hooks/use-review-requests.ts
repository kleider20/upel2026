import { usePage } from '@inertiajs/react';
import type { AdminBadges, AdminReviewRequestsData } from '@/types';

/**
 * EN: Shared access to the review requests that students submit from their
 * profile, plus the notification counters distributed by Inertia. This hook is
 * a pure UI convenience: it never decides what the user may do — `canReview`
 * only mirrors the backend-computed flag so the bell can hide itself.
 * ES: Acceso compartido a las solicitudes de revisión que los estudiantes
 * envían desde su perfil, junto con los contadores de notificaciones
 * distribuidos por Inertia. Este hook es una conveniencia pura de UI: nunca
 * decide lo que el usuario puede hacer; `canReview` solo refleja la bandera
 * calculada en backend para que la campana pueda ocultarse.
 */
export type UseReviewRequests = {
    /** EN: Raw payload shared by Inertia. | ES: Payload crudo compartido por Inertia. */
    requests: AdminReviewRequestsData | undefined;
    /** EN: Total pending review requests. | ES: Total de solicitudes de revisión pendientes. */
    pendingTotal: number;
    /** EN: Distinct students with pending requests (drives the sidebar badge). | ES: Estudiantes distintos con solicitudes pendientes (alimenta el badge de la sidebar). */
    pendingStudents: number;
    /** EN: Realtime notification counter for the bell badge. | ES: Contador de notificaciones en tiempo real para el badge de la campana. */
    notificationCount: number;
    /** EN: Backend-computed visibility flag for the bell. | ES: Bandera de visibilidad de la campana calculada en backend. */
    canReview: boolean;
};

/**
 * EN: Consumes the `adminReviewRequests` / `adminBadges` Inertia props in one
 * place so layouts and widgets stay in sync.
 * ES: Consume las props de Inertia `adminReviewRequests` / `adminBadges` en un
 * único lugar para mantener layouts y widgets sincronizados.
 */
export function useReviewRequests(): UseReviewRequests {
    const { adminReviewRequests, adminBadges } = usePage<{
        adminReviewRequests?: AdminReviewRequestsData;
        adminBadges?: AdminBadges;
    }>().props;

    return {
        requests: adminReviewRequests,
        pendingTotal: adminReviewRequests?.pending_total ?? 0,
        pendingStudents: adminReviewRequests?.pending_students ?? 0,
        notificationCount: adminBadges?.notifications ?? 0,
        canReview: adminReviewRequests?.can_review ?? false,
    };
}
