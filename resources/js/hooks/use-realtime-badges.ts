import { useCallback, useEffect, useRef, useState } from 'react';
import { router } from '@inertiajs/react';

/**
 * EN: Shared props refreshed while the tab stays visible. The administrative
 * panel and the student portal reuse the same list.
 * ES: Props compartidas que se refrescan mientras la pestaña siga visible. El
 * panel administrativo y el portal del estudiante reutilizan la misma lista.
 */
const REALTIME_PROPS = [
    'studentBadges',
    'adminBadges',
    'studentNotifications',
    'adminNotifications',
    'recent_activity',
];

export const REALTIME_INTERVAL_MS = 12_000;

export const NEW_NOTIFICATION_MESSAGE = 'Tienes una nueva notificación académica';

type UseRealtimeBadgesResult = {
    toastMessage: string | null;
    dismissToast: () => void;
};

/**
 * EN: Reloads the badge and notification props every 12 seconds while the tab
 * is visible (and when it regains focus). When the unread counter grows, it
 * fires an informational toast so the bell, sidebar badges and timeline react
 * without a manual refresh.
 * ES: Recarga las props de insignias y notificaciones cada 12 segundos
 * mientras la pestaña está visible (y al recuperar el foco). Cuando el
 * contador de no leídas crece, dispara un aviso informativo para que la
 * campana, las insignias del menú y la línea de tiempo reaccionen sin recargar
 * la página.
 */
export function useRealtimeBadges(notifications: number): UseRealtimeBadgesResult {
    const [toastMessage, setToastMessage] = useState<string | null>(null);
    const previousNotifications = useRef(notifications);

    const refresh = useCallback(() => {
        if (typeof document === 'undefined' || document.visibilityState !== 'visible') {
            return;
        }

        // EN: In Inertia v3 reload already preserves scroll position and state.
        // ES: En Inertia v3 reload ya preserva el scroll y el estado.
        router.reload({
            only: REALTIME_PROPS,
        });
    }, []);

    useEffect(() => {
        const interval = window.setInterval(refresh, REALTIME_INTERVAL_MS);

        const refreshOnVisibilityChange = () => {
            if (document.visibilityState === 'visible') {
                refresh();
            }
        };

        window.addEventListener('focus', refresh);
        document.addEventListener('visibilitychange', refreshOnVisibilityChange);

        return () => {
            window.clearInterval(interval);
            window.removeEventListener('focus', refresh);
            document.removeEventListener('visibilitychange', refreshOnVisibilityChange);
        };
    }, [refresh]);

    useEffect(() => {
        if (notifications > previousNotifications.current) {
            setToastMessage(NEW_NOTIFICATION_MESSAGE);
        }

        previousNotifications.current = notifications;
    }, [notifications]);

    const dismissToast = useCallback(() => setToastMessage(null), []);

    return { toastMessage, dismissToast };
}
