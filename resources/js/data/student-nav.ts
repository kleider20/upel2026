import type { LucideIcon } from 'lucide-react';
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
} from 'lucide-react';
import type { NavConfig, NavItem } from '@/hooks/use-nav-filter';
import { dashboard } from '@/routes';
import studentRoutes from '@/routes/student';

/**
 * EN: Tabs of the student portal. Each sidebar entry is its own page, not a
 * tab inside the same component.
 * ES: Pestañas del portal estudiantil. Cada entrada del menú es una página
 * propia, no una pestaña dentro del mismo componente.
 */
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

/** EN: URL of every portal module. | ES: URL de cada módulo del portal. */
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

/** EN: Header title for the active tab. | ES: Título del encabezado para la pestaña activa. */
export const studentTabTitles: Record<StudentTab, string> = {
    inicio: 'Resumen Personal',
    inscripciones: 'Inscripción de Materias',
    solicitud: 'Mi Solicitud de Admisión',
    materias: 'Mis Materias',
    calificaciones: 'Mis Calificaciones',
    profesores: 'Mis Profesores',
    curriculum: 'Mi Carrera y Pénsum',
    schedule: 'Mi Horario',
    perfil: 'Mi Perfil',
    seguridad: 'Seguridad de la Cuenta',
    tramites: 'Mis Trámites y Constancias',
};

const item = (
    id: StudentTab,
    label: string,
    icon: LucideIcon,
    badgeKey?: string,
): NavItem => ({
    key: id,
    label,
    href: studentTabHrefs[id],
    icon,
    badgeKey,
});

/**
 * EN: Declarative navigation of the student portal. The enrollment entry is
 * toggled from `student-layout.tsx` via the `isItemVisible` option of
 * `useNavFilter` (contextual rule, UI only).
 * ES: Navegación declarativa del portal estudiantil. La entrada de
 * inscripciones se activa desde `student-layout.tsx` mediante la opción
 * `isItemVisible` de `useNavFilter` (regla contextual, solo UI).
 */
export const studentNav: NavConfig = [
    {
        key: 'vida-academica',
        label: 'Mi vida académica',
        items: [
            item('inicio', 'Inicio', LayoutDashboard),
            item(
                'inscripciones',
                'Inscripción de Materias',
                ClipboardCheck,
            ),
            item('solicitud', 'Mi Solicitud', FileSearch),
            item('materias', 'Mis Materias', BookOpen),
            item('calificaciones', 'Mis Calificaciones', ClipboardList),
            item('profesores', 'Mis Profesores', Users),
            item('curriculum', 'Mi Carrera y Pénsum', GraduationCap),
            item('schedule', 'Mi Horario', Calendar),
        ],
    },
    {
        key: 'cuenta',
        label: 'Cuenta y Servicios',
        items: [
            item('perfil', 'Mi Perfil', User),
            item('tramites', 'Mis Trámites', FileText, 'procedures'),
        ],
    },
    {
        key: 'seguridad',
        label: 'Seguridad',
        items: [
            item(
                'seguridad',
                'Seguridad de la Cuenta',
                ShieldCheck,
            ),
        ],
    },
];
