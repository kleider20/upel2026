import { router, usePage } from '@inertiajs/react';
import { read, readAll } from '@/routes/student/notifications';
import type { StudentNotificationItem, StudentNotificationsData } from '@/types/student';

/**
 * EN: Actions and state of the student notification center, shared by the
 * bell and any future widget. Read actions are pure UI mirrors: the backend
 * re-authorizes every PATCH and only ever marks the authenticated student's
 * own notifications.
 * ES: Acciones y estado del centro de notificaciones del estudiante,
 * compartidos por la campana y cualquier widget futuro. Las acciones de
 * lectura son espejos de UI: el backend reautoriza cada PATCH y solo marca
 * las notificaciones del propio estudiante autenticado.
 */
export type UseNotifications = {
    /** EN: Latest notifications (newest first, backend-limited list). | ES: Últimas notificaciones (más recientes primero, lista limitada en backend). */
    items: StudentNotificationItem[];
    /** EN: Unread notifications counter. | ES: Contador de notificaciones sin leer. */
    unreadCount: number;
    /** EN: Marks one notification as read, keeping scroll position; the optional callback runs after the backend confirms. | ES: Marca una notificación como leída, conservando la posición de scroll; el callback opcional se ejecuta cuando el backend confirma. */
    markAsRead: (notificationId: string, onMarked?: () => void) => void;
    /** EN: Marks every notification as read, keeping scroll position. | ES: Marca todas las notificaciones como leídas, conservando la posición de scroll. */
    markAllAsRead: () => void;
};

/**
 * EN: Consumes the `studentNotifications` Inertia prop and centralizes the
 * read actions so the bell, timelines and dashboards stay in sync through the
 * same `router` calls (realtime refresh is handled by `useRealtimeBadges`,
 * which reloads the shared props after every mutation).
 * ES: Consume la prop de Inertia `studentNotifications` y centraliza las
 * acciones de lectura para que campana, líneas de tiempo y dashboards
 * permanezcan sincronizados con las mismas llamadas de `router` (el refresco
 * en tiempo real lo maneja `useRealtimeBadges`, que recarga las props
 * compartidas tras cada mutación).
 */
export function useNotifications(): UseNotifications {
    const { studentNotifications } = usePage<{
        studentNotifications?: StudentNotificationsData;
    }>().props;

    const markAsRead = (notificationId: string, onMarked?: () => void) => {
        router.patch(
            read.url(notificationId),
            {},
            { preserveScroll: true, onSuccess: () => onMarked?.() },
        );
    };

    const markAllAsRead = () => {
        router.patch(readAll.url(), {}, { preserveScroll: true });
    };

    return {
        items: studentNotifications?.items ?? [],
        unreadCount: studentNotifications?.unread_count ?? 0,
        markAsRead,
        markAllAsRead,
    };
}
