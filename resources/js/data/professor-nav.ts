import type { LucideIcon } from 'lucide-react';
import {
    BookOpen,
    CalendarDays,
    ClipboardCheck,
    ClipboardList,
    LayoutDashboard,
    Users,
} from 'lucide-react';
import type { NavConfig, NavItem } from '@/hooks/use-nav-filter';
import { dashboard } from '@/routes';
import professorRoutes from '@/routes/professor';
import plans from '@/routes/professor/plans';

const item = (
    label: string,
    href: string,
    icon: LucideIcon,
): NavItem => ({
    key: href,
    label,
    href,
    icon,
});

/**
 * EN: Declarative navigation of the professor portal ("Mi cátedra"). Every
 * multi-role user (e.g. docente + decano) also sees the administrative
 * sections their permissions grant, handled by `useNavFilter`.
 * ES: Navegación declarativa del portal docente («Mi cátedra»). Todo usuario
 * multi-rol (p. ej. docente + decano) ve además las secciones administrativas
 * que sus permisos autoricen, resuelto por `useNavFilter`.
 */
export const professorNav: NavConfig = [
    {
        key: 'catedra',
        label: 'Mi cátedra',
        items: [
            item('Resumen', dashboard.url(), LayoutDashboard),
            item(
                'Estudiantes',
                professorRoutes.students.url(),
                Users,
            ),
            item(
                'Cargar notas',
                professorRoutes.grades.index.url(),
                ClipboardList,
            ),
            item(
                'Mis carreras',
                professorRoutes.careers.url(),
                BookOpen,
            ),
            item(
                'Mi horario',
                professorRoutes.schedule.url(),
                CalendarDays,
            ),
            item(
                'Planes de evaluación',
                plans.index.url(),
                ClipboardCheck,
            ),
        ],
    },
];
