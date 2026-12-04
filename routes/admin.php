<?php

use App\Http\Controllers\Admin\DatabaseManagerController;
use App\Http\Controllers\Admin\SystemSettingsController;
use App\Http\Controllers\AdminAdmissionController;
use App\Http\Controllers\AdminAdmissionWindowController;
use App\Http\Controllers\AdminBannerController;
use App\Http\Controllers\AdminCareerController;
use App\Http\Controllers\AdminClassroomController;
use App\Http\Controllers\AdminCourseController;
use App\Http\Controllers\AdminDashboardController;
use App\Http\Controllers\AdminDocumentDirectoryController;
use App\Http\Controllers\AdminEntryController;
use App\Http\Controllers\AdminHonorRollController;
use App\Http\Controllers\AdminLoginController;
use App\Http\Controllers\AdminModuleController;
use App\Http\Controllers\AdminNewsController;
use App\Http\Controllers\AdminNucleoMoveOperationController;
use App\Http\Controllers\AdminPensumController;
use App\Http\Controllers\AdminProfessorController;
use App\Http\Controllers\AdminRoleController;
use App\Http\Controllers\AdminScheduleController;
use App\Http\Controllers\AdminStudentProfileController;
use App\Http\Controllers\AdminStudentSuspensionController;
use App\Http\Controllers\AdminSubjectController;
use App\Http\Controllers\AdminUserNucleoController;
use App\Http\Controllers\AdminUserPasswordController;
use App\Http\Middleware\EnsureAdminPortal;
use Illuminate\Support\Facades\Route;

Route::prefix('admin')->group(function () {
    Route::get('/', AdminEntryController::class)->name('admin.entry');
    Route::get('login', [AdminLoginController::class, 'show'])->name('admin.login');

    // El acceso al portal se resuelve con permisos administrativos: cualquier
    // rol que reciba uno entra, y cada página exige su propio permiso.
    Route::middleware(['auth', EnsureAdminPortal::class])
        ->prefix('dashboard')
        ->name('admin.')
        ->group(function () {
            Route::get('/', [AdminDashboardController::class, 'index'])->name('dashboard');

            Route::middleware('permission:admissions.view')->group(function () {
                Route::get('admissions', [AdminAdmissionController::class, 'index'])
                    ->name('admissions.index');
                Route::get('admissions/{admission:code}/edit', [AdminAdmissionController::class, 'edit'])
                    ->name('admissions.edit');
                Route::put('admissions/{admission:code}', [AdminAdmissionController::class, 'update'])
                    ->name('admissions.update');
                Route::delete('admissions/{admission:code}', [AdminAdmissionController::class, 'destroy'])
                    ->name('admissions.destroy');
                Route::get('admissions/{admission:code}', [AdminAdmissionController::class, 'show'])
                    ->name('admissions.show');
                Route::patch('admissions/{admission:code}/status', [AdminAdmissionController::class, 'updateStatus'])
                    ->name('admissions.status');
                Route::post('admissions/{admission:code}/convert', [AdminAdmissionController::class, 'convert'])
                    ->name('admissions.convert');
                Route::get('admissions/{admission:code}/credenciales', [AdminAdmissionController::class, 'revealCredentials'])
                    ->name('admissions.credentials');
                Route::post('admissions/{admission:code}/regenerate-password', [AdminAdmissionController::class, 'regeneratePassword'])
                    ->name('admissions.regenerate-password');
                Route::get('admissions/{admission:code}/documents/{document}', [AdminAdmissionController::class, 'downloadDocument'])
                    ->name('admissions.documents.download');
                Route::get('admissions/{admission:code}/documents/{document}/ver', [AdminAdmissionController::class, 'previewDocument'])
                    ->name('admissions.documents.preview');
                Route::patch('admissions/{admission:code}/documents/{document}', [AdminAdmissionController::class, 'reviewDocument'])
                    ->name('admissions.documents.review');
            });

            Route::middleware('permission:enrollments.manage')->group(function () {
                Route::post('students/{student:student_code}/inscripcion-manual', [AdminStudentSuspensionController::class, 'manualEnrollment'])
                    ->name('students.manual-enrollment');
            });

            Route::middleware('permission:students.suspension.manage')->group(function () {
                Route::get('suspensions', [AdminStudentSuspensionController::class, 'index'])
                    ->name('suspensions.index');
                Route::put('suspensions/{suspension}', [AdminStudentSuspensionController::class, 'update'])
                    ->name('suspensions.update');
            });

            Route::middleware('permission:students.view')->group(function () {
                Route::get('students/{student:student_code}/foto', [AdminStudentProfileController::class, 'photo'])
                    ->name('students.photo');
                Route::get('students/{student:student_code}/edit', [AdminStudentProfileController::class, 'edit'])
                    ->name('students.edit');
                Route::put('students/{student:student_code}', [AdminStudentProfileController::class, 'update'])
                    ->name('students.update');
                Route::delete('students/{student:student_code}', [AdminStudentProfileController::class, 'destroy'])
                    ->name('students.destroy');
                Route::get('students/{student:student_code}', [AdminStudentProfileController::class, 'show'])
                    ->name('students.show');
            });

            Route::middleware('permission:professors.view')->group(function () {
                Route::get('professors', [AdminProfessorController::class, 'index'])
                    ->name('professors.index');
                Route::get('professors/create', [AdminProfessorController::class, 'create'])
                    ->name('professors.create');
                Route::post('professors', [AdminProfessorController::class, 'store'])
                    ->name('professors.store');
                Route::get('professors/{professor}/edit', [AdminProfessorController::class, 'edit'])
                    ->name('professors.edit');
                Route::put('professors/{professor}', [AdminProfessorController::class, 'update'])
                    ->name('professors.update');
                Route::delete('professors/{professor}', [AdminProfessorController::class, 'destroy'])
                    ->name('professors.destroy');
                Route::get('professors/{professor}', [AdminProfessorController::class, 'show'])
                    ->name('professors.show');
            });

            Route::middleware('permission:subjects.view')->group(function () {
                Route::get('subjects', [AdminSubjectController::class, 'index'])
                    ->name('subjects.index');
                Route::get('subjects/create', [AdminSubjectController::class, 'create'])
                    ->name('subjects.create');
                Route::post('subjects', [AdminSubjectController::class, 'store'])
                    ->name('subjects.store');
                Route::get('subjects/{subject}/edit', [AdminSubjectController::class, 'edit'])
                    ->name('subjects.edit');
                Route::put('subjects/{subject}', [AdminSubjectController::class, 'update'])
                    ->name('subjects.update');
                Route::delete('subjects/{subject}', [AdminSubjectController::class, 'destroy'])
                    ->name('subjects.destroy');

                Route::get('pensums', [AdminPensumController::class, 'index'])
                    ->name('pensums.index');
                Route::get('pensums/{career:code}', [AdminPensumController::class, 'show'])
                    ->name('pensums.show');
                Route::get('pensums/{career:code}/pdf', [AdminPensumController::class, 'pdf'])
                    ->name('pensums.pdf');
            });

            Route::middleware('permission:schedules.view')->group(function () {
                Route::get('schedules', [AdminScheduleController::class, 'index'])
                    ->name('schedules.index');
                Route::get('schedules/create', [AdminScheduleController::class, 'create'])
                    ->name('schedules.create');
                Route::post('schedules', [AdminScheduleController::class, 'store'])
                    ->name('schedules.store');
                Route::get('schedules/{schedule}/edit', [AdminScheduleController::class, 'edit'])
                    ->name('schedules.edit');
                Route::put('schedules/{schedule}', [AdminScheduleController::class, 'update'])
                    ->name('schedules.update');
                Route::get('schedules/{schedule}', [AdminScheduleController::class, 'show'])
                    ->name('schedules.show');
                Route::get('schedules/{schedule}/pdf', [AdminScheduleController::class, 'pdf'])
                    ->name('schedules.pdf');
                Route::get('schedules/{schedule}/ics', [AdminScheduleController::class, 'ics'])
                    ->name('schedules.ics');
                Route::delete('schedules/{schedule}', [AdminScheduleController::class, 'destroy'])
                    ->name('schedules.destroy');

                Route::get('classrooms', [AdminClassroomController::class, 'index'])
                    ->name('classrooms.index');
                Route::get('classrooms/create', [AdminClassroomController::class, 'create'])
                    ->name('classrooms.create');
                Route::post('classrooms', [AdminClassroomController::class, 'store'])
                    ->name('classrooms.store');
                Route::get('classrooms/{classroom}/edit', [AdminClassroomController::class, 'edit'])
                    ->name('classrooms.edit');
                Route::put('classrooms/{classroom}', [AdminClassroomController::class, 'update'])
                    ->name('classrooms.update');
                Route::delete('classrooms/{classroom}', [AdminClassroomController::class, 'destroy'])
                    ->name('classrooms.destroy');
            });

            Route::middleware('permission:careers.view')->group(function () {
                Route::get('careers', [AdminCareerController::class, 'index'])
                    ->name('careers.index');
                Route::get('careers/create', [AdminCareerController::class, 'create'])
                    ->name('careers.create');
                Route::post('careers', [AdminCareerController::class, 'store'])
                    ->name('careers.store');
                Route::get('careers/{career}/edit', [AdminCareerController::class, 'edit'])
                    ->name('careers.edit');
                Route::put('careers/{career}', [AdminCareerController::class, 'update'])
                    ->name('careers.update');
                Route::delete('careers/{career}', [AdminCareerController::class, 'destroy'])
                    ->name('careers.destroy');
            });

            Route::middleware('permission:banners.view')->group(function () {
                Route::get('banners', [AdminBannerController::class, 'index'])
                    ->name('banners.index');
                Route::get('banners/create', [AdminBannerController::class, 'create'])
                    ->name('banners.create');
                Route::post('banners', [AdminBannerController::class, 'store'])
                    ->name('banners.store');
                Route::get('banners/{banner}/edit', [AdminBannerController::class, 'edit'])
                    ->name('banners.edit');
                Route::put('banners/{banner}', [AdminBannerController::class, 'update'])
                    ->name('banners.update');
                Route::delete('banners/{banner}', [AdminBannerController::class, 'destroy'])
                    ->name('banners.destroy');
            });

            Route::middleware('permission:courses.view')->group(function () {
                Route::get('courses', [AdminCourseController::class, 'index'])
                    ->name('courses.index');
                Route::get('courses/create', [AdminCourseController::class, 'create'])
                    ->name('courses.create');
                Route::post('courses', [AdminCourseController::class, 'store'])
                    ->name('courses.store');
                Route::get('courses/{course}/edit', [AdminCourseController::class, 'edit'])
                    ->name('courses.edit');
                Route::put('courses/{course}', [AdminCourseController::class, 'update'])
                    ->name('courses.update');
                Route::delete('courses/{course}', [AdminCourseController::class, 'destroy'])
                    ->name('courses.destroy');
            });

            Route::middleware('permission:news.view')->group(function () {
                Route::get('news', [AdminNewsController::class, 'index'])
                    ->name('news.index');
                Route::get('news/create', [AdminNewsController::class, 'create'])
                    ->name('news.create');
                Route::post('news', [AdminNewsController::class, 'store'])
                    ->name('news.store');
                Route::get('news/{newsPost}/edit', [AdminNewsController::class, 'edit'])
                    ->name('news.edit');
                Route::put('news/{newsPost}', [AdminNewsController::class, 'update'])
                    ->name('news.update');
                Route::delete('news/{newsPost}', [AdminNewsController::class, 'destroy'])
                    ->name('news.destroy');
            });

            Route::middleware('permission:grades.view')->group(function () {
                Route::get('honor-roll', [AdminHonorRollController::class, 'index'])
                    ->name('honor-roll.index');
            });

            Route::middleware('permission:users.manage')->group(function () {
                Route::post('users/{user}/move-nucleo', [AdminUserNucleoController::class, 'move'])
                    ->name('users.move-nucleo');
            });

            Route::middleware('permission:users.password.reset')->group(function () {
                Route::post('users/{user}/reset-password', [AdminUserPasswordController::class, 'store'])
                    ->name('users.password.reset');
                Route::get('users/{user}/password-credentials', [AdminUserPasswordController::class, 'reveal'])
                    ->name('users.password.credentials');
                Route::post('users/{user}/regenerate-password', [AdminUserPasswordController::class, 'regenerate'])
                    ->name('users.password.regenerate');
            });

            Route::middleware('permission:roles.manage')->group(function () {
                Route::get('roles', [AdminRoleController::class, 'index'])
                    ->name('roles.index');
                Route::post('roles', [AdminRoleController::class, 'store'])
                    ->name('roles.store');
                Route::put('roles/{role}', [AdminRoleController::class, 'update'])
                    ->name('roles.update');
                Route::delete('roles/{role}', [AdminRoleController::class, 'destroy'])
                    ->name('roles.destroy');
                Route::post('permissions', [AdminRoleController::class, 'storePermission'])
                    ->name('permissions.store');
                Route::put('permissions/{permission}', [AdminRoleController::class, 'updatePermission'])
                    ->name('permissions.update');
                Route::delete('permissions/{permission}', [AdminRoleController::class, 'destroyPermission'])
                    ->name('permissions.destroy');
                Route::put('users/{user}/access', [AdminRoleController::class, 'updateUser'])
                    ->name('roles.users.update');
            });

            Route::middleware('permission:admissions.window')->group(function () {
                Route::get('inscripciones', [AdminAdmissionWindowController::class, 'inscripciones'])
                    ->name('inscripciones.index');
                Route::get('preinscripciones', [AdminAdmissionWindowController::class, 'preinscripciones'])
                    ->name('preinscripciones.index');
                Route::put('inscripciones', [AdminAdmissionWindowController::class, 'update'])
                    ->name('inscripciones.update');
                Route::put('preinscripciones', [AdminAdmissionWindowController::class, 'updatePreinscripciones'])
                    ->name('preinscripciones.update');
            });

            Route::middleware('permission:settings.manage')->group(function () {
                Route::get('system-settings', [SystemSettingsController::class, 'index'])
                    ->name('system-settings.index');
                Route::put('system-settings/nucleo', [SystemSettingsController::class, 'updateNucleo'])
                    ->name('system-settings.nucleo.update');
                Route::get('database-manager', [DatabaseManagerController::class, 'index'])
                    ->name('database-manager.index');
                Route::put('database-manager/switch', [DatabaseManagerController::class, 'switchDatabase'])
                    ->name('database-manager.switch');
                Route::post('database-manager/check-health', [DatabaseManagerController::class, 'checkHealth'])
                    ->name('database-manager.check-health');
                Route::post('database-manager/backup', [DatabaseManagerController::class, 'createBackup'])
                    ->name('database-manager.backup');
                Route::post('database-manager/sync-global', [DatabaseManagerController::class, 'syncGlobalBackup'])
                    ->name('database-manager.sync-global');
                Route::put('database-manager/{connection}', [DatabaseManagerController::class, 'updateConnection'])
                    ->name('database-manager.update');
            });

            Route::middleware('permission:documents.directory.manage')->group(function () {
                Route::get('document-directory', [AdminDocumentDirectoryController::class, 'index'])
                    ->name('document-directory.index');
                Route::get('document-directory/orphans', [AdminDocumentDirectoryController::class, 'orphans'])
                    ->name('document-directory.orphans');
                Route::get('document-directory/papelera', [AdminDocumentDirectoryController::class, 'papelera'])
                    ->name('document-directory.papelera');
                Route::post('document-directory/papelera/{admission}/restore', [AdminDocumentDirectoryController::class, 'restore'])
                    ->name('document-directory.papelera.restore')
                    ->withTrashed();
                Route::post('document-directory/papelera/{admission}/force-delete', [AdminDocumentDirectoryController::class, 'forceDeletePapelera'])
                    ->name('document-directory.papelera.force-delete')
                    ->withTrashed();
                Route::get('document-directory/preview', [AdminDocumentDirectoryController::class, 'preview'])
                    ->name('document-directory.preview');
                Route::get('document-directory/destinations', [AdminDocumentDirectoryController::class, 'destinations'])
                    ->name('document-directory.destinations');
                Route::post('document-directory/move', [AdminDocumentDirectoryController::class, 'move'])
                    ->name('document-directory.move');
                Route::post('document-directory/move-document', [AdminDocumentDirectoryController::class, 'moveDocument'])
                    ->name('document-directory.move-document');
                Route::post('document-directory/move-nucleo/{admission}', [AdminDocumentDirectoryController::class, 'moveNucleo'])
                    ->name('document-directory.move-nucleo');
                Route::post('document-directory/revisions/{revision}/approve', [AdminDocumentDirectoryController::class, 'approveRevision'])
                    ->name('document-directory.revisions.approve');
                Route::post('document-directory/revisions/{revision}/reject', [AdminDocumentDirectoryController::class, 'rejectRevision'])
                    ->name('document-directory.revisions.reject');
                Route::post('document-directory/revisions/{revision}/retry', [AdminDocumentDirectoryController::class, 'retryRevision'])
                    ->name('document-directory.revisions.retry');
                Route::post('document-directory/discard', [AdminDocumentDirectoryController::class, 'discard'])
                    ->name('document-directory.discard');
                Route::post('document-directory/apply', [AdminDocumentDirectoryController::class, 'apply'])
                    ->name('document-directory.apply');
                Route::post('document-directory/{admission}/correct-cedula', [AdminDocumentDirectoryController::class, 'correctCedula'])
                    ->name('document-directory.correct-cedula');
                Route::post('document-directory/{admission}/trash', [AdminDocumentDirectoryController::class, 'trash'])
                    ->name('document-directory.trash');
            });

            Route::post('nucleo-move-operations/{operation}/rollback', [AdminNucleoMoveOperationController::class, 'rollback'])
                ->name('nucleo-move-operations.rollback');

            // Módulos genéricos: el controlador valida el permiso de cada uno.
            Route::get('{module}', [AdminModuleController::class, 'index'])->name('module');
        });
});
