import { usePage } from '@inertiajs/react';
import {
    Award,
    BookOpen,
    GraduationCap,
    LayoutDashboard,
    Users,
} from 'lucide-react';
import { PortalSidebar } from '@/components/portal/portal-sidebar';
import { PortalTopbar } from '@/components/portal/portal-topbar';
import { accountSection } from '@/data/account-nav';
import {
    studentNav,
    type StudentTab,
} from '@/data/student-nav';
import { useAccess } from '@/hooks/use-access';
import { useEnrollmentWindow } from '@/hooks/use-enrollment-window';
import {
    useNavFilter,
    type NavSection,
} from '@/hooks/use-nav-filter';
import { useStudentActiveTab } from '@/hooks/use-student-tab';
import { dashboard } from '@/routes';
import { dashboard as adminDashboard } from '@/routes/admin';
import graduateRoutes from '@/routes/graduate';
import professorRoutes from '@/routes/professor';
import professorProfile from '@/routes/professor/profile';
import { edit as editProfile } from '@/routes/profile';
import type { StudentBadges } from '@/types/student';

type SidebarProps = {
    /**
     * EN: Optional fallback tab for pages outside the nav tree; when omitted
     * the active entry is derived from the current URL.
     * ES: Pestaña de respaldo opcional para páginas fuera del árbol de
     * navegación; si se omite, la entrada activa se deriva de la URL actual.
     */
    activeTab?: StudentTab | null;
    mobileOpen: boolean;
    onCloseMobile: () => void;
};

/**
 * EN: Student sidebar built from the declarative `studentNav` config through
 * `useNavFilter` (UI only). The enrollment entry is a contextual rule: it only
 * shows while the enrollment window is open and the student is not suspended;
 * the backend keeps enforcing the window on every route.
 * ES: Menú lateral del estudiante construido desde la configuración
 * declarativa `studentNav` mediante `useNavFilter` (solo UI). La entrada de
 * inscripciones es una regla contextual: solo aparece con la ventana de
 * inscripción abierta y sin suspensión; el backend sigue validando la ventana
 * en cada ruta.
 */
export function Sidebar({
    activeTab: explicitTab,
    mobileOpen,
    onCloseMobile,
}: SidebarProps) {
    const { studentBadges } = usePage<{
        studentBadges: StudentBadges;
    }>().props;
    const enrollment = useEnrollmentWindow();
    const enrollmentVisible = enrollment.canEnroll;

    const access = useAccess();
    const activeTab = useStudentActiveTab(explicitTab);
    const { sections } = useNavFilter(studentNav, access, {
        badges: { procedures: studentBadges?.procedures ?? 0 },
        activeKey: activeTab,
        isItemVisible: (item) =>
            item.key !== 'inscripciones' || enrollmentVisible,
    });

    // EN: Keeps the gold "open window" dot next to the enrollment entry.
    // ES: Conserva el punto dorado de «ventana abierta» junto a la entrada de inscripciones.
    const sectionsWithTrailing = sections.map((section) => ({
        ...section,
        items: section.items.map((item) =>
            item.key === 'inscripciones' && enrollment.isOpen
                ? {
                      ...item,
                      trailing: (
                          <span
                              className="ml-auto h-1.5 w-1.5 rounded-full bg-upel-gold"
                              aria-hidden="true"
                          />
                      ),
                  }
                : item,
        ),
    }));

    return (
        <PortalSidebar
            portalLabel="Portal Estudiantil"
            sections={sectionsWithTrailing}
            activeKey={activeTab}
            mobileOpen={mobileOpen}
            onCloseMobile={onCloseMobile}
        />
    );
}
