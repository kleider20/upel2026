import { useCallback, useEffect, useRef, useState } from 'react';
import { router, usePage } from '@inertiajs/react';
import type { Auth } from '@/types';

/**
 * EN: Shared props refreshed by realtime events or by the polling fallback.
 * ES: Props compartidas que se refrescan por eventos en tiempo real o por el
 * sondeo de respaldo.
 */
const REALTIME_PROPS = [
    'studentBadges',
    'adminBadges',
    'studentNotifications',
    'adminReviewRequests',
    'recent_activity',
];

export const REALTIME_INTERVAL_MS = 12_000;

export const NEW_NOTIFICATION_MESSAGE = 'Tienes una nueva notificación académica';

type UseRealtimeBadgesResult = {
    toastMessage: string | null;
    dismissToast: () => void;
};

/**
 * EN: Subscribes to Laravel Echo private channels when Reverb is available.
 * On any realtime event it reloads the shared badge/notification props and
 * shows the toast immediately. When Echo is missing or not connected, it
 * falls back to 12-second polling so the UI keeps working locally.
 * ES: Se suscribe a canales privados de Laravel Echo cuando Reverb está
 * disponible. Ante cualquier evento en tiempo real recarga las props
 * compartidas de insignias/notificaciones y muestra el aviso al instante.
 * Cuando Echo no existe o no está conectado, usa sondeo cada 12 segundos como
 * respaldo para que la interfaz siga funcionando en local.
 */
export function useRealtimeBadges(notifications: number): UseRealtimeBadgesResult {
    const [toastMessage, setToastMessage] = useState<string | null>(null);
    const [isRealtimeConnected, setIsRealtimeConnected] = useState(false);
    const previousNotifications = useRef(notifications);
    const { auth } = usePage<{ auth: Auth }>().props;
    const userId = auth.user?.id;
    const campusId = auth.user?.campus_id ?? null;
    const isAdminPortal = auth.user?.is_admin_portal === true;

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
        if (typeof window === 'undefined' || !userId) {
            return;
        }

        let disposed = false;
        let userChannel: string | null = null;
        let campusChannel: string | null = null;

        const handleRealtimeEvent = () => {
            if (disposed) {
                return;
            }

            setToastMessage(NEW_NOTIFICATION_MESSAGE);
            refresh();
        };

        const bindConnectionState = () => {
            const connection = (window.Echo as unknown as {
                connector?: { pusher?: { connection?: { state: string; bind: (event: string, cb: (payload?: { current?: string }) => void) => void; unbind: (event: string, cb: (payload?: { current?: string }) => void) => void } } };
            } | undefined)?.connector?.pusher?.connection;

            if (!connection) {
                setIsRealtimeConnected(false);

                return () => {};
            }

            const syncState = (payload?: { current?: string }) => {
                const current = payload?.current ?? connection.state;
                setIsRealtimeConnected(current === 'connected');
            };

            syncState();
            connection.bind('state_change', syncState);

            return () => {
                connection.unbind('state_change', syncState);
            };
        };

        const subscribe = () => {
            const echo = window.Echo;

            if (!echo) {
                setIsRealtimeConnected(false);

                return () => {};
            }

            const unbindConnection = bindConnectionState();

            userChannel = `App.Models.User.${userId}`;
            echo.private(userChannel).listen('.realtime.updated', handleRealtimeEvent);

            if (isAdminPortal && campusId) {
                campusChannel = `campus.${campusId}`;
                echo.private(campusChannel).listen('.realtime.updated', handleRealtimeEvent);
            }

            return () => {
                unbindConnection();

                if (userChannel) {
                    echo.private(userChannel).stopListening('.realtime.updated', handleRealtimeEvent);
                }

                if (campusChannel) {
                    echo.private(campusChannel).stopListening('.realtime.updated', handleRealtimeEvent);
                }
            };
        };

        let cleanupSubscriptions = subscribe();

        // EN: Echo may boot asynchronously (dynamic import). Retry briefly until it
        // appears or we give up and stay on polling fallback.
        // ES: Echo puede iniciar de forma asíncrona (import dinámico). Reintenta
        // brevemente hasta que aparezca o se queda en sondeo de respaldo.
        const bootTimer = window.setInterval(() => {
            if (window.Echo) {
                cleanupSubscriptions();
                cleanupSubscriptions = subscribe();
                window.clearInterval(bootTimer);
            }
        }, 500);

        const stopBootTimer = window.setTimeout(() => window.clearInterval(bootTimer), 10_000);

        return () => {
            disposed = true;
            window.clearInterval(bootTimer);
            window.clearTimeout(stopBootTimer);
            cleanupSubscriptions();
        };
    }, [campusId, isAdminPortal, refresh, userId]);

    useEffect(() => {
        // EN: Polling is the automatic fallback when realtime is unavailable.
        // Admins without an active campus keep polling because campus events are
        // scoped to a specific campus channel.
        // ES: El sondeo es el respaldo automático cuando no hay tiempo real.
        // Los admins sin sede activa mantienen el sondeo porque los eventos de
        // sede van por un canal de sede específico.
        const hasCampusRealtime = !isAdminPortal || Boolean(campusId);
        const realtimeReady = isRealtimeConnected && hasCampusRealtime;

        if (realtimeReady || typeof window === 'undefined') {
            return;
        }

        const interval = window.setInterval(refresh, REALTIME_INTERVAL_MS);

        return () => window.clearInterval(interval);
    }, [campusId, isAdminPortal, isRealtimeConnected, refresh]);

    useEffect(() => {
        const refreshOnVisibilityChange = () => {
            if (document.visibilityState === 'visible') {
                refresh();
            }
        };

        window.addEventListener('focus', refresh);
        document.addEventListener('visibilitychange', refreshOnVisibilityChange);

        return () => {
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
