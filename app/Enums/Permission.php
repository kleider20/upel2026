<?php

namespace App\Enums;

enum Permission: string
{
    case StudentPortal = 'portal.estudiante';
    case ProfessorPortal = 'portal.profesor';
    case GraduatePortal = 'portal.graduado';

    case DashboardView = 'dashboard.view';

    case StudentsView = 'students.view';
    case StudentsViewPrivate = 'students.private.view';
    case StudentsManage = 'students.manage';
    case StudentsSuspensionManage = 'students.suspension.manage';
    case EnrollmentsManage = 'enrollments.manage';

    case ProfessorsView = 'professors.view';
    case ProfessorsManage = 'professors.manage';
    case ProfessorsDelete = 'professors.delete';

    case CareersView = 'careers.view';
    case CareersManage = 'careers.manage';

    case SubjectsView = 'subjects.view';
    case SubjectsManage = 'subjects.manage';

    case SchedulesView = 'schedules.view';
    case SchedulesManage = 'schedules.manage';

    case GradesView = 'grades.view';
    case GradesManage = 'grades.manage';
    case EvaluationPlansDelete = 'plans.delete';

    case AdmissionsView = 'admissions.view';
    case AdmissionsManage = 'admissions.manage';
    case AdmissionsEdit = 'admissions.edit';
    case AdmissionsDelete = 'admissions.delete';
    case AdmissionsReview = 'admissions.review';
    case AdmissionsWindow = 'admissions.window';
    case AdmissionsMoveCampus = 'admissions.move-nucleo';
    case UsersMoveCampus = 'users.move-nucleo';
    case DocumentsDirectoryManage = 'documents.directory.manage';

    case FinanceView = 'finance.view';
    case FinanceManage = 'finance.manage';

    case ProgramsView = 'programs.view';
    case ProgramsManage = 'programs.manage';

    case CoursesView = 'courses.view';
    case CoursesManage = 'courses.manage';

    case BannersView = 'banners.view';
    case BannersManage = 'banners.manage';

    case NewsView = 'news.view';
    case NewsManage = 'news.manage';

    case UsersView = 'users.view';
    case UsersManage = 'users.manage';
    case PasswordReset = 'users.password.reset';

    case CampusesView = 'nucleos.view';
    case CampusesManage = 'nucleos.manage';
    case RolesManage = 'roles.manage';
    case SettingsManage = 'settings.manage';
    case BackupsManage = 'backups.manage';

    /**
     * Human-readable label for the administrative interface.
     * Etiqueta legible para la interfaz administrativa.
     */
    public function label(): string
    {
        return match ($this) {
            self::StudentPortal => 'Acceso al portal de estudiantes',
            self::ProfessorPortal => 'Acceso al portal de profesores',
            self::GraduatePortal => 'Acceso al portal de graduados',
            self::DashboardView => 'Ver panel administrativo',
            self::StudentsView => 'Ver estudiantes',
            self::StudentsViewPrivate => 'Ver información privada de estudiantes',
            self::StudentsManage => 'Gestionar estudiantes',
            self::StudentsSuspensionManage => 'Gestionar suspensiones de estudiantes',
            self::EnrollmentsManage => 'Inscribir estudiantes manualmente',
            self::ProfessorsView => 'Ver profesores',
            self::ProfessorsManage => 'Gestionar profesores',
            self::ProfessorsDelete => 'Eliminar profesores',
            self::CareersView => 'Ver carreras',
            self::CareersManage => 'Gestionar carreras',
            self::SubjectsView => 'Ver materias',
            self::SubjectsManage => 'Gestionar materias',
            self::SchedulesView => 'Ver horarios',
            self::SchedulesManage => 'Gestionar horarios',
            self::GradesView => 'Ver notas',
            self::GradesManage => 'Gestionar notas',
            self::EvaluationPlansDelete => 'Eliminar planes de evaluación finalizados',
            self::AdmissionsView => 'Ver admisiones',
            self::AdmissionsManage => 'Gestionar admisiones',
            self::AdmissionsEdit => 'Editar solicitudes de admisión',
            self::AdmissionsDelete => 'Eliminar solicitudes de admisión',
            self::AdmissionsReview => 'Revisar solicitudes de admisión',
            self::AdmissionsWindow => 'Habilitar o deshabilitar las inscripciones',
            self::AdmissionsMoveCampus => 'Cambiar expedientes de núcleo',
            self::UsersMoveCampus => 'Cambiar usuarios de núcleo',
            self::DocumentsDirectoryManage => 'Gestionar el directorio documental de admisiones',
            self::FinanceView => 'Ver finanzas',
            self::FinanceManage => 'Gestionar finanzas',
            self::ProgramsView => 'Ver postgrados y cursos',
            self::ProgramsManage => 'Gestionar postgrados y cursos',
            self::CoursesView => 'Ver los cursos y talleres de la landing',
            self::CoursesManage => 'Gestionar los cursos y talleres de la landing',
            self::BannersView => 'Ver las publicaciones del baner',
            self::BannersManage => 'Gestionar las publicaciones del baner',
            self::NewsView => 'Ver las noticias de la landing',
            self::NewsManage => 'Gestionar las noticias de la landing',
            self::UsersView => 'Ver usuarios',
            self::UsersManage => 'Gestionar usuarios',
            self::CampusesView => 'Ver sedes',
            self::CampusesManage => 'Gestionar sedes y decanos',
            self::PasswordReset => 'Restablecer contraseñas de estudiantes y profesores',
            self::RolesManage => 'Gestionar roles y permisos',
            self::SettingsManage => 'Gestionar configuración',
            self::BackupsManage => 'Gestionar respaldos cifrados',
        };
    }

    /**
     * Administrative portal permissions (all except user portal ones).
     * Permisos del portal administrativo (todos salvo los de los portales de usuario).
     *
     * @return array<int, self>
     */
    public static function administrative(): array
    {
        return array_values(array_filter(
            self::cases(),
            static fn (self $permission): bool => ! in_array($permission, [
                self::StudentPortal,
                self::ProfessorPortal,
                self::GraduatePortal,
            ], true),
        ));
    }

    /**
     * Academic permissions shared by dean and coordinator.
     * Permisos académicos compartidos por decano y coordinador.
     *
     * @return array<int, self>
     */
    public static function academic(): array
    {
        return [
            self::DashboardView,
            self::ProfessorsView,
            self::ProfessorsManage,
            self::CareersView,
            self::CareersManage,
            self::SubjectsView,
            self::SubjectsManage,
            self::SchedulesView,
            self::SchedulesManage,
            self::GradesView,
            self::GradesManage,
            self::EvaluationPlansDelete,
            self::StudentsSuspensionManage,
            self::EnrollmentsManage,
            self::DocumentsDirectoryManage,
            self::ProgramsView,
            self::ProgramsManage,
        ];
    }

    /**
     * Financial permissions.
     * Permisos financieros.
     *
     * @return array<int, self>
     */
    public static function finance(): array
    {
        return [
            self::DashboardView,
            self::FinanceView,
            self::FinanceManage,
        ];
    }

    /**
     * Permissions exclusive to the system administrator.
     * Permisos exclusivos del administrador del sistema.
     *
     * @return array<int, self>
     */
    public static function system(): array
    {
        return [
            self::UsersView,
            self::UsersManage,
            self::CampusesView,
            self::CampusesManage,
            self::RolesManage,
            self::SettingsManage,
        ];
    }

    /**
     * Permissions reserved for the superadministrator and not grantable from the editor.
     * Permisos reservados al superadministrador y no otorgables desde el editor.
     *
     * @return array<int, self>
     */
    public static function superAdminOnly(): array
    {
        return [
            self::BackupsManage,
        ];
    }

    /**
     * All permissions as strings for Spatie.
     * Todos los permisos como cadenas para Spatie.
     *
     * @param  array<int, self>  $permissions
     * @return array<int, string>
     */
    public static function values(array $permissions): array
    {
        return array_map(
            static fn (self $permission): string => $permission->value,
            $permissions,
        );
    }
}
