import { useState } from 'react';
import { Link, usePage } from '@inertiajs/react';
import { ModuleIcon } from '@/components/admin/module-icon';
import { ReviewNotifications } from '@/components/admin/review-notifications';
import { FlashMessages } from '@/components/flash-messages';
import { PortalSidebar } from '@/components/portal/portal-sidebar';
import { PortalTopbar } from '@/components/portal/portal-topbar';
import { ToastBanner } from '@/components/ui/toast-banner';
import { adminNav } from '@/data/admin-nav';
import { useAccess } from '@/hooks/use-access';
import { useNavFilter } from '@/hooks/use-nav-filter';
import { useRealtimeBadges } from '@/hooks/use-realtime-badges';
import { landing } from '@/routes';
import type {
    AdminBadges,
    AdminReviewRequestsData,
    Auth,
} from '@/types';

/**
 * EN: Administrative portal shell. The navigation comes from the declarative
 * `adminNav` config and is filtered by `useNavFilter` (UI only); the real
 * authorization stays in the backend route middleware.
 * ES: Estructura del portal administrativo. La navegación proviene de la
 * configuración declarativa `adminNav` y se filtra con `useNavFilter` (solo
 * UI); la autorización real sigue en el middleware de rutas del backend.
 */
export default function AdminLayout({
    children,
}: {
    children: React.ReactNode;
}) {
    const { auth, adminReviewRequests, adminBadges } = usePage<{
        auth: Auth;
        adminReviewRequests: AdminReviewRequestsData;
        adminBadges: AdminBadges;
    }>().props;
    const [sidebarOpen, setSidebarOpen] = useState(false);
    const { toastMessage, dismissToast } = useRealtimeBadges(
        adminBadges?.notifications ?? 0,
    );

    // EN: Counters keyed by the stable badge keys declared in the nav config;
    // no menu label is compared against literal text anymore.
    // ES: Contadores indexados por las claves estables declaradas en la
    // configuración de navegación; ya no se compara ninguna etiqueta del menú
    // contra texto literal.
    const badges = {
        admissions:
            (adminBadges?.admissions ?? 0) + (adminBadges?.documents ?? 0),
        procedures: adminBadges?.procedures ?? 0,
        pendingStudents: adminReviewRequests?.pending_students ?? 0,
        notifications: adminBadges?.notifications ?? 0,
    };

    const access = useAccess();
    const { sections, activeKey } = useNavFilter(adminNav, access, {
        badges,
    });

    return (
        <div className="min-h-screen bg-upel-cloud text-foreground dark:bg-background print:bg-white">
            <FlashMessages />
            <ToastBanner
                message={toastMessage}
                tone="success"
                onClose={dismissToast}
            />

            <PortalSidebar
                portalLabel="Portal administrativo"
                sections={sections}
                activeKey={activeKey}
                mobileOpen={sidebarOpen}
                onCloseMobile={() => setSidebarOpen(false)}
                footerExtra={
                    <Link
                        href={landing.url()}
                        onClick={() => setSidebarOpen(false)}
                        className="mb-1 flex items-center gap-3 rounded-xl px-3 py-2.5 text-xs font-bold text-white/70 transition-colors hover:bg-white/10 hover:text-white"
                    >
                        <ModuleIcon
                            name="library"
                            className="h-4 w-4 shrink-0"
                        />
                        <span>Volver al portal web</span>
                    </Link>
                }
            />

            <div className="lg:pl-[268px] print:pl-0">
                <PortalTopbar
                    portalLabel="Portal administrativo"
                    title="Gestión institucional"
                    onOpenMobile={() => setSidebarOpen(true)}
                >
                    <ReviewNotifications
                        requests={adminReviewRequests}
                        notificationCount={adminBadges?.notifications ?? 0}
                    />
                </PortalTopbar>

                <main className="mx-auto max-w-[1400px] px-4 py-8 sm:px-6 lg:px-8 print:max-w-none print:p-0">
                    {children}
                </main>
            </div>
        </div>
    );
}
