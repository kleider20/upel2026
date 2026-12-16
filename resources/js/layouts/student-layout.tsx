import { useState } from 'react';
import { usePage } from '@inertiajs/react';
import { FlashMessages } from '@/components/flash-messages';
import { PortalTopbar } from '@/components/portal/portal-topbar';
import { Sidebar } from '@/components/student/Sidebar';
import { StudentNotificationBell } from '@/components/student/notification-bell';
import { ToastBanner } from '@/components/ui/toast-banner';
import {
    studentTabHrefs,
    studentTabTitles,
    type StudentTab,
} from '@/data/student-nav';
import { useRealtimeBadges } from '@/hooks/use-realtime-badges';
import { useStudentActiveTab } from '@/hooks/use-student-tab';
import type { StudentBadges } from '@/types/student';

type StudentLayoutProps = {
    /**
     * EN: Optional fallback tab for pages outside the nav tree (e.g. the
     * confirm-password screen). By default the active tab is derived from the
     * current URL, so pages no longer need to pass it.
     * ES: PestaÃ±a de respaldo opcional para pÃ¡ginas fuera del Ã¡rbol de
     * navegaciÃ³n (p. ej. confirmar contraseÃ±a). Por defecto la pestaÃ±a activa
     * se deriva de la URL actual, asÃ­ que las pÃ¡ginas ya no necesitan pasarla.
     */
    activeTab?: StudentTab;
    children: React.ReactNode;
};

/**
 * EN: Student portal shell. The navigation comes from the declarative
 * `studentNav` config (see `components/student/Sidebar.tsx`); the topbar is
 * the shared `PortalTopbar` hosting the student notification bell.
 * ES: Estructura del portal estudiantil. La navegaciÃ³n proviene de la
 * configuraciÃ³n declarativa `studentNav` (ver
 * `components/student/Sidebar.tsx`); el topbar es el `PortalTopbar` compartido
 * que aloja la campana de notificaciones del estudiante.
 */
export default function StudentLayout({
    activeTab: explicitTab,
    children,
}: StudentLayoutProps) {
    const [mobileOpen, setMobileOpen] = useState(false);
    const activeTab = useStudentActiveTab(explicitTab);
    const { studentBadges, photo_url } = usePage<{
        studentBadges: StudentBadges;
        photo_url?: string | null;
    }>().props;
    const { toastMessage, dismissToast } = useRealtimeBadges(
        studentBadges?.notifications ?? 0,
    );

    return (
        <div className="min-h-screen bg-upel-cloud dark:bg-background print:bg-white">
            <FlashMessages />
            <ToastBanner
                message={toastMessage}
                tone="success"
                onClose={dismissToast}
            />
            <Sidebar
                activeTab={activeTab}
                mobileOpen={mobileOpen}
                onCloseMobile={() => setMobileOpen(false)}
            />

            <div className="lg:pl-72 print:pl-0">
                <PortalTopbar
                    portalLabel="Portal Estudiantil"
                    title={activeTab ? studentTabTitles[activeTab] : ''}
                    onOpenMobile={() => setMobileOpen(true)}
                    photoUrl={photo_url ?? null}
                    avatarHref={studentTabHrefs.perfil}
                    subtitle={
                        <p className="text-[0.62rem] font-semibold text-emerald-600 dark:text-emerald-400">
                            â— Estudiante activo
                        </p>
                    }
                >
                    <StudentNotificationBell />
                </PortalTopbar>

                <main className="mx-auto max-w-[1400px] px-4 py-8 sm:px-6 lg:px-8 print:max-w-none print:p-0">
                    {children}
                </main>
            </div>
        </div>
    );
}

