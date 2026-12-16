import { useState } from 'react';
import { Link } from '@inertiajs/react';
import {
    Award,
    BookOpen,
    GraduationCap,
    LayoutDashboard,
    Users,
} from 'lucide-react';
import { FlashMessages } from '@/components/flash-messages';
import { PortalSidebar } from '@/components/portal/portal-sidebar';
import { PortalTopbar } from '@/components/portal/portal-topbar';
import { accountSection } from '@/data/account-nav';
import { useAccess } from '@/hooks/use-access';
import {
    useNavFilter,
    type NavSection,
} from '@/hooks/use-nav-filter';
import { dashboard, landing } from '@/routes';
import { dashboard as adminDashboard } from '@/routes/admin';
import graduateRoutes from '@/routes/graduate';
import professorRoutes from '@/routes/professor';
import professorProfile from '@/routes/professor/profile';
import { edit as editProfile } from '@/routes/profile';

/**
 * EN: Shared shell for the portals without a dedicated layout (graduates and
 * account pages). Sections are declarative `NavSection`s resolved by role
 * through `useAccess` and filtered by `useNavFilter` (UI only).
 * ES: Estructura compartida de los portales sin layout propio (graduados y
 * pÃ¡ginas de cuenta). Las secciones son `NavSection` declarativas resueltas
 * por rol mediante `useAccess` y filtradas por `useNavFilter` (solo UI).
 */
export default function AppLayout({ children }: { children: React.ReactNode }) {
    const [mobileOpen, setMobileOpen] = useState(false);

    const access = useAccess();
    const role = access.portalRole;
    const isGraduate = role === 'graduado';
    const isAdmin = role === 'admin';
    const isProfessor = role === 'profesor';
    const portalLabel = isGraduate
        ? 'Portal de Graduados'
        : isAdmin
          ? 'Portal administrativo'
          : isProfessor
            ? 'Portal Docente'
            : 'Portal UPEL';

    const summaryItem = (
        href: string,
        label: string,
        icon: typeof LayoutDashboard,
    ): NavSection['items'][number] => ({
        key: href,
        label,
        href,
        icon,
    });

    const sections = (() => {
        if (isAdmin) {
            return [
                {
                    key: 'gestion',
                    label: 'GestiÃ³n institucional',
                    items: [
                        summaryItem(
                            adminDashboard.url(),
                            'Resumen',
                            LayoutDashboard,
                        ),
                    ],
                },
                accountSection(editProfile.url()),
            ];
        }

        if (isProfessor) {
            return [
                {
                    key: 'catedra',
                    label: 'Mi cÃ¡tedra',
                    items: [
                        summaryItem(dashboard.url(), 'Resumen', LayoutDashboard),
                        summaryItem(
                            professorRoutes.students.url(),
                            'Estudiantes',
                            Users,
                        ),
                        summaryItem(
                            professorRoutes.grades.index.url(),
                            'Cargar notas',
                            BookOpen,
                        ),
                        summaryItem(
                            professorRoutes.careers.url(),
                            'Mis carreras',
                            BookOpen,
                        ),
                    ],
                },
                accountSection(professorProfile.edit.url()),
            ];
        }

        if (isGraduate) {
            return [
                {
                    key: 'comunidad',
                    label: 'Mi comunidad',
                    items: [
                        summaryItem(dashboard.url(), 'Resumen', LayoutDashboard),
                        summaryItem(
                            graduateRoutes.record.url(),
                            'RÃ©cord acadÃ©mico',
                            GraduationCap,
                        ),
                        summaryItem(
                            graduateRoutes.programs.url(),
                            'Postgrados y cursos',
                            Award,
                        ),
                    ],
                },
                accountSection(editProfile.url()),
            ];
        }

        return [
            {
                key: 'campus',
                label: 'Mi campus',
                items: [
                    summaryItem(dashboard.url(), 'Resumen', LayoutDashboard),
                ],
            },
            accountSection(editProfile.url()),
        ];
    })();

    const { sections: portalSections, activeKey } = useNavFilter(
        sections,
        access,
    );

    const summaryTitle = isProfessor
        ? 'Mi cÃ¡tedra'
        : isGraduate
          ? 'Mi comunidad'
          : 'Mi campus';
    const activeItem = portalSections
        .flatMap((section) => section.items)
        .find((item) => item.key === activeKey);
    const portalTitle = isAdmin
        ? 'GestiÃ³n institucional'
        : activeKey === dashboard.url()
          ? summaryTitle
          : (activeItem?.label ?? summaryTitle);

    return (
        <div className="min-h-screen bg-upel-cloud dark:bg-background print:bg-white">
            <FlashMessages />

            <PortalSidebar
                portalLabel={portalLabel}
                sections={portalSections}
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

            <div className="lg:pl-72 print:pl-0">
                <PortalTopbar
                    portalLabel={portalLabel}
                    title={portalTitle}
                    onOpenMobile={() => setMobileOpen(true)}
                    photoUrl={access.user?.avatar_url ?? null}
                />

                <main className="mx-auto max-w-[1400px] px-4 py-8 sm:px-6 lg:px-8 print:max-w-none print:p-0">
                    {children}
                </main>
            </div>
        </div>
    );
}

