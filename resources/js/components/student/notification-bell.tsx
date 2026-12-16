import { router } from '@inertiajs/react';
import { useEffect, useRef, useState } from 'react';
import { Bell } from 'lucide-react';
import { CountBadge } from '@/components/ui/count-badge';
import { OverlayBadge } from '@/components/ui/overlay-badge';
import { studentTabHrefs, type StudentTab } from '@/data/student-nav';
import { useNotifications } from '@/hooks/use-notifications';

/**
 * EN: Notification bell of the student portal, extracted from the old student
 * topbar so the shared `PortalTopbar` can host it as an extra control.
 * ES: Campana de notificaciones del portal estudiantil, extraída del antiguo
 * topbar del estudiante para que el `PortalTopbar` compartido la acoja como
 * control adicional.
 */
export function StudentNotificationBell() {
    const {
        items: notifications,
        unreadCount,
        markAsRead,
        markAllAsRead,
    } = useNotifications();
    const [notificationsOpen, setNotificationsOpen] = useState(false);
    const notificationsRef = useRef<HTMLDivElement>(null);

    useEffect(() => {
        if (!notificationsOpen) {
            return;
        }

        const closeOnOutsideClick = (event: PointerEvent) => {
            if (
                event.target instanceof Node &&
                !notificationsRef.current?.contains(event.target)
            ) {
                setNotificationsOpen(false);
            }
        };

        document.addEventListener('pointerdown', closeOnOutsideClick);

        return () =>
            document.removeEventListener('pointerdown', closeOnOutsideClick);
    }, [notificationsOpen]);

    const openNotification = (
        notificationId: string,
        destination?: string | null,
    ) => {
        markAsRead(notificationId, () => {
            setNotificationsOpen(false);
            const tab =
                destination !== null &&
                destination !== undefined &&
                destination in studentTabHrefs
                    ? (destination as StudentTab)
                    : 'schedule';
            router.visit(studentTabHrefs[tab]);
        });
    };

    return (
        <div ref={notificationsRef} className="relative">
            <OverlayBadge>
                <button
                    type="button"
                    onClick={() =>
                        setNotificationsOpen((isOpen) => !isOpen)
                    }
                    className="relative flex h-10 w-10 items-center justify-center rounded-xl border border-border bg-white text-upel-navy transition-colors hover:bg-upel-cloud dark:bg-card dark:text-foreground dark:hover:bg-muted"
                    aria-label={`Notificaciones${unreadCount > 0 ? `: ${unreadCount} sin leer` : ''}`}
                    aria-expanded={notificationsOpen}
                    aria-haspopup="dialog"
                >
                    <Bell className="h-5 w-5" aria-hidden="true" />
                </button>
                <CountBadge count={unreadCount} compact />
            </OverlayBadge>

            {notificationsOpen && (
                <section
                    className="absolute top-full right-0 z-50 mt-3 w-[min(22rem,calc(100vw-2rem))] overflow-hidden rounded-2xl border border-border bg-white shadow-xl dark:bg-card"
                    role="dialog"
                    aria-label="Notificaciones"
                >
                    <div className="flex items-center justify-between gap-3 border-b border-border px-4 py-3">
                        <h3 className="text-sm font-bold text-upel-navy dark:text-foreground">
                            Notificaciones
                        </h3>
                        {unreadCount > 0 ? (
                            <button
                                type="button"
                                onClick={() => markAllAsRead()}
                                className="text-[0.65rem] font-bold text-upel-blue transition-colors hover:text-upel-navy dark:hover:text-foreground"
                            >
                                Marcar todas como leídas
                            </button>
                        ) : null}
                    </div>

                    {notifications.length === 0 ? (
                        <p className="px-4 py-6 text-center text-xs text-muted-foreground">
                            No tienes notificaciones.
                        </p>
                    ) : (
                        <ul className="max-h-80 divide-y divide-border overflow-y-auto">
                            {notifications.map(
                                (notification) => (
                                    <li key={notification.id}>
                                        <button
                                            type="button"
                                            onClick={() =>
                                                openNotification(
                                                    notification.id,
                                                    notification.destination,
                                                )
                                            }
                                            className="flex w-full gap-3 px-4 py-3 text-left transition-colors hover:bg-upel-cloud/70 dark:hover:bg-muted/70"
                                        >
                                            <span
                                                className={`mt-1.5 h-2 w-2 shrink-0 rounded-full ${
                                                    notification.is_read
                                                        ? 'bg-transparent'
                                                        : 'bg-upel-blue'
                                                }`}
                                                aria-hidden="true"
                                            />
                                            <span className="min-w-0">
                                                <span className="block text-xs font-bold text-upel-navy dark:text-foreground">
                                                    {notification.title}
                                                </span>
                                                <span className="mt-1 block text-xs leading-relaxed text-muted-foreground">
                                                    {notification.message}
                                                </span>
                                            </span>
                                        </button>
                                    </li>
                                ),
                            )}
                        </ul>
                    )}
                </section>
            )}
        </div>
    );
}
