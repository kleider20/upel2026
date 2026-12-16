import { useState } from 'react';
import { Link } from '@inertiajs/react';
import { BookOpen } from 'lucide-react';
import { FlashMessages } from '@/components/flash-messages';
import { PortalSidebar } from '@/components/portal/portal-sidebar';
import { PortalTopbar } from '@/components/portal/portal-topbar';
import { accountSection } from '@/data/account-nav';
import { professorNav } from '@/data/professor-nav';
import { useAccess } from '@/hooks/use-access';
import { useNavFilter } from '@/hooks/use-nav-filter';
import { landing } from '@/routes';
import professorProfile from '@/routes/professor/profile';

/**
 * EN: Professor portal shell. The navigation comes from the declarative
 * `professorNav` config plus the shared account section, filtered by
 * `useNavFilter` (UI only). Multi-role users (docente + decano) would also see
 * the administrative sections their permissions grant.
 * ES: Estructura del portal docente. La navegaciÃ³n proviene de la
 * configuraciÃ³n declarativa `professorNav` mÃ¡s la secciÃ³n de cuenta
 * compartida, filtradas por `useNavFilter` (solo UI). Los usuarios multi-rol
 * (docente + decano) verÃ­an ademÃ¡s las secciones administrativas que sus
 * permisos autoricen.
 */
export default function ProfessorLayout({
    children,
}: {
    children: React.ReactNode;
}) {
    const [mobileOpen, setMobileOpen] = useState(false);
    const access = useAccess();
    const { sections, activeKey } = useNavFilter(
        [...professorNav, accountSection(professorProfile.edit.url())],
        access,
    );

    const activeItem = sections
        .flatMap((section) => section.items)
        .find((item) => item.key === activeKey);
    const pageTitle =
        activeItem?.label === 'Resumen' || !activeItem
            ? 'Mi cÃ¡tedra'
            : activeItem.label;

    return (
        <div className="min-h-screen bg-upel-cloud dark:bg-background print:bg-white">
            <FlashMessages />

            <PortalSidebar
                portalLabel="Portal Docente"
                sections={sections}
                activeKey={activeKey}
                mobileOpen={mobileOpen}
                onCloseMobile={() => setMobileOpen(false)}
                footerExtra={
                    <Link
                        href={landing.url()}
                        onClick={() => setMobileOpen(false)}
                        className="mb-1 flex items-center gap-3 rounded-xl px-3 py-2.5 text-xs font-bold text-white/70 transition-colors hover:bg-white/10 hover:text-white"
                    >
                        <BookOpen className="h-4 w-4 shrink-0" />
                        <span>Portal web</span>
                    </Link>
                }
            />

            <div className="mx-auto lg:pl-72 print:pl-0">
                <PortalTopbar
                    portalLabel="Portal Docente"
                    title={pageTitle}
                    onOpenMobile={() => setMobileOpen(true)}
                    photoUrl={access.user?.avatar_url ?? null}
                />

                <main className="mx-auto w-full max-w-[1400px] px-4 py-8 sm:px-6 lg:px-8 print:max-w-none print:p-0">
                    {children}
                </main>
            </div>
        </div>
    );
}

