import { createElement } from 'react';
import type { InertiaLinkProps } from '@inertiajs/react';
import { ModuleIcon } from '@/components/admin/module-icon';
import type { NavConfig, NavItem } from '@/hooks/use-nav-filter';
import { toUrl } from '@/lib/utils';
import {
    dashboard as adminDashboard,
    module as adminModule,
} from '@/routes/admin';
import { index as admissionsIndex } from '@/routes/admin/admissions';
import { index as proceduresIndex } from '@/routes/admin/procedures';
import { index as bannersIndex } from '@/routes/admin/banners';
import { index as newsIndex } from '@/routes/admin/news';
import { index as inscripcionesIndex } from '@/routes/admin/enrollments';
import { index as preinscripcionesIndex } from '@/routes/admin/applications';
import { index as professorsIndex } from '@/routes/admin/professors';
import { index as classroomsIndex } from '@/routes/admin/classrooms';

import { index as nucleosIndex } from '@/routes/admin/campuses';
import { index as databaseManagerIndex } from '@/routes/admin/database-manager';
import { index as backupsIndex } from '@/routes/admin/backups';
import { index as coursesIndex } from '@/routes/admin/courses';
import { index as documentDirectoryIndex } from '@/routes/admin/document-directory';
import {
    create as careersCreate,
    index as careersIndex,
} from '@/routes/admin/careers';
import {
    create as schedulesCreate,
    index as schedulesIndex,
} from '@/routes/admin/schedules';
import { index as financeIndex } from '@/routes/admin/finance';
import { index as gradesIndex } from '@/routes/admin/grades';
import { index as honorRollIndex } from '@/routes/admin/honor-roll';
import { index as curriculaIndex } from '@/routes/admin/curricula';
import { index as studentsIndex } from '@/routes/admin/students';
import { index as suspensionsIndex } from '@/routes/admin/suspensions';
import { index as usersIndex } from '@/routes/admin/users';
import {
    create as subjectsCreate,
    index as subjectsIndex,
} from '@/routes/admin/subjects';

/**
 * EN: Resolves the icon of an administrative module from its key, keeping the
 * nav config free of JSX so it stays a plain `.ts` data file.
 * ES: Resuelve el icono de un módulo administrativo a partir de su clave, de
 * modo que la configuración de navegación se mantenga libre de JSX como un
 * archivo de datos `.ts` puro.
 */
const adminIcon =
    (name: string) =>
    (props: { className?: string }): ReturnType<typeof ModuleIcon> =>
        createElement(ModuleIcon, { name, ...props });

/**
 * EN: Badge keys shared with `admin-layout.tsx`, which composes the counters
 * from `adminBadges` and `adminReviewRequests`.
 * ES: Claves de badges compartidas con `admin-layout.tsx`, que compone los
 * contadores a partir de `adminBadges` y `adminReviewRequests`.
 */
export const adminBadgeKeys = {
    admissions: 'admissions',
    procedures: 'procedures',
    pendingStudents: 'pendingStudents',
} as const;

const item = (
    title: string,
    href: NonNullable<InertiaLinkProps['href']>,
    permission: string,
    iconName: string,
    badgeKey?: string,
): NavItem => ({
    key: toUrl(href),
    label: title,
    href,
    icon: adminIcon(iconName),
    permission: [permission],
    badgeKey,
});

/**
 * EN: Creates a container/group nav item (no direct link). / ES: Crea un ítem contenedor/grupo de navegación (sin enlace directo).
 */
const group = (
    key: string,
    title: string,
    iconName: string,
    children: NavItem[],
): NavItem => ({
    key,
    label: title,
    icon: adminIcon(iconName),
    children,
});

/**
 * EN: Declarative navigation of the administrative portal. Filtering happens
 * in `useNavFilter` (UI only); every route keeps its own `permission:*`
 * middleware in `routes/admin.php`.
 * ES: Navegación declarativa del portal administrativo. El filtrado ocurre en
 * `useNavFilter` (solo UI); cada ruta conserva su middleware `permission:*` en
 * `routes/admin.php`.
 */
export const adminNav: NavConfig = [
    {
        key: 'general',
        label: 'General',
        featured: true,
        collapsible: true,
        items: [
            item(
                'Resumen',
                adminDashboard(),
                'dashboard.view',
                'dashboard',
            ),
        ],
    },
    {
        key: 'academico',
        label: 'Académico',
        featured: true,
        collapsible: true,
        items: [
            item(
                'Admisiones',
                admissionsIndex(),
                'admissions.view',
                'inbox',
                adminBadgeKeys.admissions,
            ),
            item(
                'Trámites estudiantiles',
                proceduresIndex(),
                'admissions.manage',
                'clipboard-list',
                adminBadgeKeys.procedures,
            ),
            item(
                'Estudiantes',
                studentsIndex(),
                'students.view',
                'users',
                adminBadgeKeys.pendingStudents,
            ),
            item(
                'Profesores',
                professorsIndex(),
                'professors.view',
                'graduation-cap',
            ),
            item('Notas', gradesIndex(), 'grades.view', 'clipboard-list'),
            item(
                'Cuadro de Honor',
                honorRollIndex(),
                'grades.view',
                'award',
            ),
            item(
                'Cursos y talleres',
                coursesIndex(),
                'courses.view',
                'graduation-cap',
            ),
        ],
    },
    {
        key: 'carreras',
        label: 'Carreras',
        featured: true,
        collapsible: true,
        items: [
            item(
                'Listar carreras',
                careersIndex(),
                'careers.view',
                'library',
            ),
            item(
                'Agregar carrera',
                careersCreate(),
                'careers.manage',
                'plus-circle',
            ),
        ],
    },
    {
        key: 'materias',
        label: 'Materias',
        featured: true,
        collapsible: true,
        items: [
            item(
                'Listar materias',
                subjectsIndex(),
                'subjects.view',
                'book-open',
            ),
            item(
                'Agregar materia',
                subjectsCreate(),
                'subjects.manage',
                'plus-circle',
            ),
            item(
                'Gestionar curricula',
                curriculaIndex(),
                'subjects.view',
                'layers',
            ),
        ],
    },
    {
        key: 'horarios',
        label: 'Horarios',
        featured: true,
        collapsible: true,
        items: [
            item(
                'Listar horarios',
                schedulesIndex(),
                'schedules.view',
                'calendar-days',
            ),
            item(
                'Publicar horario',
                schedulesCreate(),
                'schedules.manage',
                'plus-circle',
            ),
            item('Aulas', classroomsIndex(), 'schedules.view', 'library'),
        ],
    },
    {
        key: 'publicaciones',
        label: 'Publicaciones',
        featured: true,
        collapsible: true,
        items: [
            item(
                'Publicaciones de banner',
                bannersIndex(),
                'banners.view',
                'images',
            ),
            item(
                'Noticias y novedades',
                newsIndex(),
                'news.view',
                'newspaper',
            ),
        ],
    },
    {
        key: 'inscripciones',
        label: 'Inscripciones',
        featured: true,
        collapsible: true,
        items: [
            item(
                'Habilitar Inscripciones',
                inscripcionesIndex(),
                'admissions.window',
                'calendar-days',
            ),
            item(
                'Habilitar Preinscripciones',
                preinscripcionesIndex(),
                'admissions.window',
                'calendar-days',
            ),
        ],
    },
    {
        key: 'administracion',
        label: 'Administración',
        featured: true,
        collapsible: true,
        items: [
            item('Finanzas', financeIndex(), 'finance.view', 'wallet'),
            item(
                'Suspensiones',
                suspensionsIndex(),
                'students.suspension.manage',
                'shield-alert',
            ),
            item(
                'Directorio documental',
                documentDirectoryIndex(),
                'documents.directory.manage',
                'folder-open',
            ),
        ],
    },
    {
        key: 'configuracion',
        label: 'Configuración',
        featured: true,
        collapsible: true,
        items: [
            group('sistema', 'Sistema', 'settings', [
                group('sistema-base-datos', 'Base de datos', 'database', [
                    item(
                        'Gestión de base de datos',
                        databaseManagerIndex(),
                        'settings.manage',
                        'database',
                    ),
                    item(
                        'Programar respaldos',
                        backupsIndex(),
                        'backups.manage',
                        'hard-drive',
                    ),
                ]),
                group('sistema-archivos', 'Archivos', 'folder-archive', [
                    item(
                        'Gestión de archivos',
                        '/administracion/panel/gestion-archivos',
                        'backups.manage',
                        'folder-open',
                    ),
                    {
                        key: '/administracion/panel/gestion-archivos#respaldo',
                        label: 'Respaldo de archivos',
                        href: '/administracion/panel/gestion-archivos',
                        icon: adminIcon('hard-drive'),
                        permission: ['backups.manage'],
                    },
                ]),
                group('sistema-nucleos', 'Núcleos', 'building-2', [
                    item(
                        'Sedes',
                        nucleosIndex(),
                        'nucleos.view',
                        'building-2',
                    ),
                    item(
                        'Usuarios',
                        usersIndex(),
                        'users.view',
                        'user-cog',
                    ),
                    item(
                        'Roles y permisos',
                        adminModule('roles'),
                        'roles.manage',
                        'shield-check',
                    ),
                    item(
                        'Plantillas de correo',
                        '/administracion/panel/plantillas-correo',
                        'settings.manage',
                        'mail',
                    ),
                ]),
            ]),
        ],
    },
];
