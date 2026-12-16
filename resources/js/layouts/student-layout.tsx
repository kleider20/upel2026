import { useState } from 'react';
import { usePage } from '@inertiajs/react';
import { FlashMessages } from '@/components/flash-messages';
import { Sidebar, type StudentTab } from '@/components/student/Sidebar';
import { Topbar } from '@/components/student/Topbar';
import { ToastBanner } from '@/components/ui/toast-banner';
import { useRealtimeBadges } from '@/hooks/use-realtime-badges';
import type { StudentBadges } from '@/types/student';

type StudentLayoutProps = {
    activeTab: StudentTab;
    children: React.ReactNode;
};

export default function StudentLayout({
    activeTab,
    children,
}: StudentLayoutProps) {
    const [mobileOpen, setMobileOpen] = useState(false);
    const { studentBadges } = usePage<{
        studentBadges: StudentBadges;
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

            <div className="lg:pl-[268px] print:pl-0">
                <Topbar
                    activeTab={activeTab}
                    onOpenMobile={() => setMobileOpen(true)}
                />

                <main className="mx-auto max-w-[1400px] px-4 py-8 sm:px-6 lg:px-8 print:max-w-none print:p-0">
                    {children}
                </main>
            </div>
        </div>
    );
}
