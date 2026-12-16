import { usePage } from '@inertiajs/react';
import {
    BookOpen,
    Calendar,
    ClipboardCheck,
    ClipboardList,
    FileSearch,
    FileText,
    GraduationCap,
    LayoutDashboard,
    ShieldCheck,
    User,
    Users,
    type LucideIcon,
} from 'lucide-react';
import {
    PortalSidebar,
    type PortalNavSection,
} from '@/components/portal/portal-sidebar';
import { CountBadge } from '@/components/ui/count-badge';
import { dashboard } from '@/routes';
import studentRoutes from '@/routes/student';
import type { StudentBadges, StudentEnrollmentNotice } from '@/types/student';

export type StudentTab =
    | 'inicio'
    | 'inscripciones'
    | 'solicitud'
    | 'materias'
    | 'calificaciones'
    | 'profesores'
    | 'curriculum'
    | 'schedule'
    | 'perfil'
    | 'seguridad'
    | 'tramites';

/**
 * URL de cada módulo del portal. Cada elemento de la barra lateral es una
 * página independiente, no una pestaña dentro del mismo componente.
 */
export const studentTabHrefs: Record<StudentTab, string> = {
    inicio: dashboard.url(),
    inscripciones: studentRoutes.enrollment.index.url(),
    solicitud: studentRoutes.application.url(),
    materias: studentRoutes.subjects.url(),
    calificaciones: studentRoutes.grades.url(),
    profesores: studentRoutes.professors.url(),
    curriculum: studentRoutes.curriculum.url(),
    schedule: studentRoutes.schedule.url(),
    perfil: studentRoutes.profile.url(),
    seguridad: studentRoutes.security.url(),
    tramites: studentRoutes.procedures.url(),
};

type SidebarProps = {
    activeTab: StudentTab;
    mobileOpen: boolean;
    onCloseMobile: () => void;
};

type StudentMenuItem = {
    id: StudentTab;
    label: string;
    icon: LucideIcon;
};

const mainMenuItems: StudentMenuItem[] = [
    { id: 'inicio', label: 'Inicio', icon: LayoutDashboard },
    {
        id: 'inscripciones',
        label: 'Inscripción de Materias',
        icon: ClipboardCheck,
    },
    { id: 'solicitud', label: 'Mi Solicitud', icon: FileSearch },
    { id: 'materias', label: 'Mis Materias', icon: BookOpen },
    { id: 'calificaciones', label: 'Mis Calificaciones', icon: ClipboardList },
    { id: 'profesores', label: 'Mis Profesores', icon: Users },
    { id: 'curriculum', label: 'Mi Carrera y Pénsum', icon: GraduationCap },
    { id: 'schedule', label: 'Mi Horario', icon: Calendar },
];

const accountMenuItems: StudentMenuItem[] = [
    { id: 'perfil', label: 'Mi Perfil', icon: User },
    { id: 'tramites', label: 'Mis Trámites', icon: FileText },
];

const securityMenuItems: StudentMenuItem[] = [
    {
        id: 'seguridad',
        label: 'Seguridad de la Cuenta',
        icon: ShieldCheck,
    },
];

export function Sidebar({
    activeTab,
    mobileOpen,
    onCloseMobile,
}: SidebarProps) {
    const { studentEnrollment, studentBadges } = usePage<{
        studentEnrollment: StudentEnrollmentNotice;
        studentBadges: StudentBadges;
    }>().props;
    const enrollmentVisible = studentEnrollment.is_open && !studentEnrollment.is_suspended;

    const sections: PortalNavSection[] = [
        {
            label: 'Mi vida académica',
            items: mainMenuItems
                .filter(
                    (item) => item.id !== 'inscripciones' || enrollmentVisible,
                )
                .map((item) => ({
                    key: item.id,
                    label: item.label,
                    href: studentTabHrefs[item.id],
                    icon: item.icon,
                    trailing:
                        item.id === 'inscripciones' &&
                        studentEnrollment.is_open ? (
                            <span
                                className="ml-auto h-1.5 w-1.5 rounded-full bg-upel-gold"
                                aria-hidden="true"
                            />
                        ) : undefined,
                })),
        },
        {
            label: 'Cuenta y Servicios',
            items: accountMenuItems.map((item) => ({
                key: item.id,
                label: item.label,
                href: studentTabHrefs[item.id],
                icon: item.icon,
                badge:
                    item.id === 'tramites' ? (
                        <CountBadge
                            count={studentBadges?.procedures ?? 0}
                            className="ml-auto"
                        />
                    ) : undefined,
            })),
        },
        {
            label: 'Seguridad',
            items: securityMenuItems.map((item) => ({
                key: item.id,
                label: item.label,
                href: studentTabHrefs[item.id],
                icon: item.icon,
            })),
        },
    ];

    return (
        <PortalSidebar
            portalLabel="Portal Estudiantil"
            sections={sections}
            activeKey={activeTab}
            mobileOpen={mobileOpen}
            onCloseMobile={onCloseMobile}
        />
    );
}

