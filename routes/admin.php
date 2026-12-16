<?php

use App\Enums\Permission;
use App\Http\Controllers\Admin\AdminCampusController;
use App\Http\Controllers\Admin\AdminProcedureController;
use App\Http\Controllers\Admin\BackupController;
use App\Http\Controllers\Admin\DatabaseManagerController;
use App\Http\Controllers\Admin\EmailTemplateController;
use App\Http\Controllers\Admin\FileBackupController;
use App\Http\Controllers\AdminAdmissionController;
use App\Http\Controllers\AdminAdmissionWindowController;
use App\Http\Controllers\AdminBannerController;
use App\Http\Controllers\AdminCampusMoveOperationController;
use App\Http\Controllers\AdminCareerController;
use App\Http\Controllers\AdminClassroomController;
use App\Http\Controllers\AdminCourseController;
use App\Http\Controllers\AdminCurriculumController;
use App\Http\Controllers\AdminDashboardController;
use App\Http\Controllers\AdminDocumentDirectoryController;
use App\Http\Controllers\AdminEntryController;
use App\Http\Controllers\AdminHonorRollController;
use App\Http\Controllers\AdminLoginController;
use App\Http\Controllers\AdminModuleController;
use App\Http\Controllers\AdminNewsController;
use App\Http\Controllers\AdminProfessorController;
use App\Http\Controllers\AdminRoleController;
use App\Http\Controllers\AdminScheduleController;
use App\Http\Controllers\AdminStudentProfileController;
use App\Http\Controllers\AdminStudentSuspensionController;
use App\Http\Controllers\AdminSubjectController;
use App\Http\Controllers\AdminUserCampusController;
use App\Http\Controllers\AdminUserPasswordController;
use App\Http\Middleware\EnsureAdminPortal;
use App\Support\AdminModuleCatalog;
use Illuminate\Support\Facades\Route;

Route::prefix('administracion')->group(function () {
    Route::get('/', AdminEntryController::class)->name('admin.entry');
    Route::get('iniciar-sesion', [AdminLoginController::class, 'show'])->name('admin.login');

    // Portal access is resolved with administrative permissions: any role that receives one can enter, and each page requires its own permission. | El acceso al portal se resuelve con permisos administrativos: cualquier rol que reciba uno entra, y cada p├ígina exige su propio permiso.
    Route::middleware(['auth', 'verified', 'password.defined', EnsureAdminPortal::class])
        ->prefix('panel')
        ->name('admin.')
        ->group(function () {
            Route::get('/', [AdminDashboardController::class, 'index'])->name('dashboard');

            Route::middleware('permission:admissions.view')->group(function () {
                Route::get('admisiones', [AdminAdmissionController::class, 'index'])->name('admissions.index');
                // Static routes before dynamic ones. | Est├íticas antes que din├ímicas.
                Route::get('admisiones/{admission:code}/editar', [AdminAdmissionController::class, 'edit'])->name('admissions.edit');
                Route::put('admisiones/{admission:code}', [AdminAdmissionController::class, 'update'])->name('admissions.update');
                Route::delete('admisiones/{admission:code}', [AdminAdmissionController::class, 'destroy'])->name('admissions.destroy');
                Route::get('admisiones/{admission:code}', [AdminAdmissionController::class, 'show'])->name('admissions.show');
                Route::patch('admisiones/{admission:code}/estado', [AdminAdmissionController::class, 'updateStatus'])->name('admissions.status');
                Route::post('admisiones/{admission:code}/convertir', [AdminAdmissionController::class, 'convert'])->name('admissions.convert');
                Route::get('admisiones/{admission:code}/credenciales', [AdminAdmissionController::class, 'revealCredentials'])->name('admissions.credentials');
                Route::post('admisiones/{admission:code}/regenerar-contrasena', [AdminAdmissionController::class, 'regeneratePassword'])->name('admissions.regenerate-password');
                Route::get('admisiones/{admission:code}/documentos/{document}/descargar', [AdminAdmissionController::class, 'downloadDocument'])->name('admissions.documents.download');
                Route::get('admisiones/{admission:code}/documentos/{document}/ver', [AdminAdmissionController::class, 'previewDocument'])->name('admissions.documents.preview');
                Route::patch('admisiones/{admission:code}/documentos/{document}', [AdminAdmissionController::class, 'reviewDocument'])->name('admissions.documents.review');
            });

            Route::middleware('permission:enrollments.manage')->group(function () {
                Route::post('estudiantes/{student:student_code}/inscripcion-manual', [AdminStudentSuspensionController::class, 'manualEnrollment'])
                    ->name('students.manual-enrollment');
            });

            // Control de Estudios: student procedure inbox. | Control de Estudios: bandeja de trámites estudiantiles.
            Route::middleware('permission:'.Permission::AdmissionsManage->value)->group(function () {
                // Static routes before dynamic ones. | Estáticas antes que dinámicas.
                Route::get('tramites/{procedure}/adjunto', [AdminProcedureController::class, 'downloadAttachment'])->name('procedures.attachment');
                Route::get('tramites/{procedure}/comprobante-pago', [AdminProcedureController::class, 'downloadPaymentReceipt'])->name('procedures.payment-receipt');
                Route::get('tramites/{procedure}/documento', [AdminProcedureController::class, 'downloadResponse'])->name('procedures.response');
                Route::patch('tramites/{procedure}', [AdminProcedureController::class, 'update'])->name('procedures.update');
            });

            // EN: Procedures inbox visible to Control de Estudios and Dean (signing). Controller enforces access.
            // ES: Bandeja de trámites visible para Control de Estudios y Decano (firma). El controlador valida acceso.
            Route::get('tramites', [AdminProcedureController::class, 'index'])->name('procedures.index');

            // EN: Dean signs certificates (controller enforces dean/superadmin role).
            // ES: El Decano firma constancias (el controlador valida rol decano/superadmin).
            Route::post('tramites/{procedure}/firmar', [AdminProcedureController::class, 'sign'])->name('procedures.sign');

            Route::middleware('permission:students.suspension.manage')->group(function () {
                Route::get('suspensiones', [AdminStudentSuspensionController::class, 'index'])->name('suspensions.index');
                Route::put('suspensiones/{suspension}', [AdminStudentSuspensionController::class, 'update'])->name('suspensions.update');
            });

            Route::middleware('permission:students.view')->group(function () {
                // Spanish URI; name admin.students.index. Static before dynamic. | URI en espa├▒ol; nombre admin.students.index. Est├ítica antes que din├ímicas.
                Route::get('estudiantes', [AdminModuleController::class, 'index'])
                    ->name('students.index')
                    ->defaults('module', 'students');
                Route::get('estudiantes/{student:student_code}/foto', [AdminStudentProfileController::class, 'photo'])->name('students.photo');
                Route::get('estudiantes/{student:student_code}/editar', [AdminStudentProfileController::class, 'edit'])->name('students.edit');
                Route::put('estudiantes/{student:student_code}', [AdminStudentProfileController::class, 'update'])->name('students.update');
                Route::delete('estudiantes/{student:student_code}', [AdminStudentProfileController::class, 'destroy'])->name('students.destroy');
                Route::get('estudiantes/{student:student_code}', [AdminStudentProfileController::class, 'show'])->name('students.show');
            });

            Route::middleware('permission:professors.view')->controller(AdminProfessorController::class)->group(function () {
                Route::get('profesores', 'index')->name('professors.index');
                Route::get('profesores/crear', 'create')->name('professors.create');
                Route::post('profesores', 'store')->name('professors.store');
                Route::get('profesores/{professor}/editar', 'edit')->name('professors.edit');
                Route::put('profesores/{professor}', 'update')->name('professors.update');
                Route::delete('profesores/{professor}', 'destroy')->name('professors.destroy');
                Route::get('profesores/{professor}', 'show')->name('professors.show');
            });

            Route::middleware('permission:subjects.view')->group(function () {
                Route::get('materias', [AdminSubjectController::class, 'index'])->name('subjects.index');
                Route::get('materias/crear', [AdminSubjectController::class, 'create'])->name('subjects.create');
                Route::post('materias', [AdminSubjectController::class, 'store'])->name('subjects.store');
                Route::get('materias/{subject}/editar', [AdminSubjectController::class, 'edit'])->name('subjects.edit');
                Route::put('materias/{subject}', [AdminSubjectController::class, 'update'])->name('subjects.update');
                Route::delete('materias/{subject}', [AdminSubjectController::class, 'destroy'])->name('subjects.destroy');

                Route::get('pensums', [AdminCurriculumController::class, 'index'])->name('curricula.index');
                Route::get('pensums/{career:code}', [AdminCurriculumController::class, 'show'])->name('curricula.show');
                Route::get('pensums/{career:code}/pdf', [AdminCurriculumController::class, 'pdf'])->name('curricula.pdf');
            });

            Route::middleware('permission:schedules.view')->group(function () {
                Route::get('horarios', [AdminScheduleController::class, 'index'])->name('schedules.index');
                Route::get('horarios/crear', [AdminScheduleController::class, 'create'])->name('schedules.create');
                Route::post('horarios', [AdminScheduleController::class, 'store'])->name('schedules.store');
                Route::get('horarios/{schedule}/editar', [AdminScheduleController::class, 'edit'])->name('schedules.edit');
                Route::put('horarios/{schedule}', [AdminScheduleController::class, 'update'])->name('schedules.update');
                Route::get('horarios/{schedule}', [AdminScheduleController::class, 'show'])->name('schedules.show');
                Route::get('horarios/{schedule}/pdf', [AdminScheduleController::class, 'pdf'])->name('schedules.pdf');
                Route::get('horarios/{schedule}/ics', [AdminScheduleController::class, 'ics'])->name('schedules.ics');
                Route::delete('horarios/{schedule}', [AdminScheduleController::class, 'destroy'])->name('schedules.destroy');

                Route::get('aulas', [AdminClassroomController::class, 'index'])->name('classrooms.index');
                Route::get('aulas/crear', [AdminClassroomController::class, 'create'])->name('classrooms.create');
                Route::post('aulas', [AdminClassroomController::class, 'store'])->name('classrooms.store');
                Route::get('aulas/{classroom}/editar', [AdminClassroomController::class, 'edit'])->name('classrooms.edit');
                Route::put('aulas/{classroom}', [AdminClassroomController::class, 'update'])->name('classrooms.update');
                Route::delete('aulas/{classroom}', [AdminClassroomController::class, 'destroy'])->name('classrooms.destroy');
            });

            Route::middleware('permission:careers.view')->controller(AdminCareerController::class)->group(function () {
                Route::get('carreras', 'index')->name('careers.index');
                Route::get('carreras/crear', 'create')->name('careers.create');
                Route::post('carreras', 'store')->name('careers.store');
                Route::get('carreras/{career}/editar', 'edit')->name('careers.edit');
                Route::put('carreras/{career}', 'update')->name('careers.update');
                Route::delete('carreras/{career}', 'destroy')->name('careers.destroy');
            });

            Route::middleware('permission:banners.view')->controller(AdminBannerController::class)->group(function () {
                Route::get('banners', 'index')->name('banners.index');
                Route::get('banners/crear', 'create')->name('banners.create');
                Route::post('banners', 'store')->name('banners.store');
                Route::get('banners/{banner}/editar', 'edit')->name('banners.edit');
                Route::put('banners/{banner}', 'update')->name('banners.update');
                Route::delete('banners/{banner}', 'destroy')->name('banners.destroy');
            });

            Route::middleware('permission:courses.view')->controller(AdminCourseController::class)->group(function () {
                Route::get('cursos', 'index')->name('courses.index');
                Route::get('cursos/crear', 'create')->name('courses.create');
                Route::post('cursos', 'store')->name('courses.store');
                Route::get('cursos/{course}/editar', 'edit')->name('courses.edit');
                Route::put('cursos/{course}', 'update')->name('courses.update');
                Route::delete('cursos/{course}', 'destroy')->name('courses.destroy');
            });

            Route::middleware('permission:news.view')->controller(AdminNewsController::class)->group(function () {
                Route::get('noticias', 'index')->name('news.index');
                Route::get('noticias/crear', 'create')->name('news.create');
                Route::post('noticias', 'store')->name('news.store');
                Route::get('noticias/{newsPost}/editar', 'edit')->name('news.edit');
                Route::put('noticias/{newsPost}', 'update')->name('news.update');
                Route::delete('noticias/{newsPost}', 'destroy')->name('news.destroy');
            });

            Route::middleware('permission:finance.view')->group(function () {
                // Spanish URI; name admin.finance.index. Static before {module}. | URI en espa├▒ol; nombre admin.finance.index. Est├ítica antes que {module}.
                Route::get('finanzas', [AdminModuleController::class, 'index'])
                    ->name('finance.index')
                    ->defaults('module', 'finance');
            });

            Route::middleware('permission:grades.view')->group(function () {
                // Spanish URI; name admin.grades.index. Static before {module}. | URI en espa├▒ol; nombre admin.grades.index. Est├ítica antes que {module}.
                Route::get('notas', [AdminModuleController::class, 'index'])
                    ->name('grades.index')
                    ->defaults('module', 'grades');
                Route::get('cuadro-de-honor', [AdminHonorRollController::class, 'index'])->name('honor-roll.index');
            });

            Route::middleware('permission:nucleos.view')->group(function () {
                // EN: Backward-compatible redirect from old Spanish admin campus URL.
                // ES: Redirecci├│n de compatibilidad desde la URL antigua de sedes en admin.
                Route::redirect('nucleos', 'sedes');
                Route::get('sedes', [AdminCampusController::class, 'index'])->name('campuses.index');
            });

            Route::middleware('permission:nucleos.manage')->controller(AdminCampusController::class)->group(function () {
                // Static routes before dynamic ones. | Est├íticas antes que din├ímicas.
                Route::get('sedes/crear', 'create')->name('campuses.create');
                Route::post('sedes', 'store')->name('campuses.store');
                Route::get('sedes/{campus}/editar', 'edit')->name('campuses.edit');
                Route::put('sedes/{campus}', 'update')->name('campuses.update');
                Route::delete('sedes/{campus}', 'destroy')->name('campuses.destroy');
                Route::get('sedes/{campus}/decano', 'createDean')->name('campuses.dean.create');
                Route::post('sedes/{campus}/decano', 'storeDean')->name('campuses.dean.store');
            });

            Route::middleware('permission:users.view')->group(function () {
                // Spanish URI; name admin.users.index. Static before dynamic. | URI en espa├▒ol; nombre admin.users.index. Est├ítica antes que din├ímicas.
                Route::get('usuarios', [AdminModuleController::class, 'index'])
                    ->name('users.index')
                    ->defaults('module', 'users');
            });

            Route::middleware('permission:users.manage')->group(function () {
                Route::post('usuarios/{user}/mover-sede', [AdminUserCampusController::class, 'move'])->name('users.move-campus');
            });

            Route::middleware('permission:users.password.reset')->group(function () {
                Route::post('usuarios/{user}/restablecer-contrasena', [AdminUserPasswordController::class, 'store'])->name('users.password.reset');
                Route::get('usuarios/{user}/credenciales-contrasena', [AdminUserPasswordController::class, 'reveal'])->name('users.password.credentials');
                Route::post('usuarios/{user}/regenerar-contrasena', [AdminUserPasswordController::class, 'regenerate'])->name('users.password.regenerate');
            });

            Route::middleware('permission:roles.manage')->controller(AdminRoleController::class)->group(function () {
                Route::get('roles', 'index')->name('roles.index');
                Route::post('roles', 'store')->name('roles.store');
                Route::put('roles/{role}', 'update')->name('roles.update');
                Route::delete('roles/{role}', 'destroy')->name('roles.destroy');
                Route::post('permisos', 'storePermission')->name('permissions.store');
                Route::put('permisos/{permission}', 'updatePermission')->name('permissions.update');
                Route::delete('permisos/{permission}', 'destroyPermission')->name('permissions.destroy');
                Route::put('usuarios/{user}/acceso', 'updateUser')->name('roles.users.update');
            });

            Route::middleware('permission:admissions.window')->group(function () {
                Route::get('inscripciones', [AdminAdmissionWindowController::class, 'enrollments'])->name('enrollments.index');
                Route::get('preinscripciones', [AdminAdmissionWindowController::class, 'applications'])->name('applications.index');
                Route::put('inscripciones', [AdminAdmissionWindowController::class, 'update'])->name('enrollments.update');
                Route::put('preinscripciones', [AdminAdmissionWindowController::class, 'updateApplications'])->name('applications.update');
            });

            Route::middleware('permission:settings.manage')->group(function () {
                // EN: Email templates editor (DB-backed). Static routes before dynamic.
                // ES: Editor de plantillas de correo (en BD). Rutas est├íticas antes que din├ímicas.
                Route::get('plantillas-correo', [EmailTemplateController::class, 'index'])->name('email-templates.index');
                Route::put('plantillas-correo/marco', [EmailTemplateController::class, 'updateLayout'])->name('email-templates.layout.update');
                Route::post('plantillas-correo/marco', [EmailTemplateController::class, 'updateLayout'])->name('email-templates.layout.update.post');
                Route::put('plantillas-correo/{emailTemplate}', [EmailTemplateController::class, 'update'])->name('email-templates.update');

                Route::get('gestor-base-datos', [DatabaseManagerController::class, 'index'])->name('database-manager.index');
                Route::put('gestor-base-datos/cambiar', [DatabaseManagerController::class, 'switchDatabase'])->name('database-manager.switch');
                Route::post('gestor-base-datos/verificar-salud', [DatabaseManagerController::class, 'checkHealth'])->name('database-manager.check-health');
                Route::post('gestor-base-datos/respaldo', [DatabaseManagerController::class, 'createBackup'])->name('database-manager.backup');
                Route::post('gestor-base-datos/sincronizar-global', [DatabaseManagerController::class, 'syncGlobalBackup'])->name('database-manager.sync-global');
                Route::post('gestor-base-datos/sincronizar-almacenamiento', [DatabaseManagerController::class, 'syncStorage'])->name('database-manager.sync-storage');
                Route::post('gestor-base-datos/almacenamiento', [DatabaseManagerController::class, 'updateStorageSettings'])->name('database-manager.storage.update');
                Route::put('gestor-base-datos/{connection}', [DatabaseManagerController::class, 'updateConnection'])->name('database-manager.update');
            });

            Route::middleware('permission:backups.manage')->group(function () {
                Route::get('respaldos', [BackupController::class, 'index'])->name('backups.index');
                Route::get('respaldos/papelera', [BackupController::class, 'trash'])->name('backups.trash');
                Route::post('respaldos/ejecutar', [BackupController::class, 'run'])->name('backups.run');
                Route::post('respaldos/configuracion', [BackupController::class, 'updateSettings'])->name('backups.settings.update');
                Route::get('respaldos/{backup}/descargar', [BackupController::class, 'download'])->name('backups.download');
                Route::post('respaldos/{backup}/restaurar', [BackupController::class, 'restore'])->name('backups.restore')->withTrashed();
                Route::delete('respaldos/{backup}/permanente', [BackupController::class, 'forceDelete'])->name('backups.force-delete')->withTrashed();
                Route::delete('respaldos/{backup}', [BackupController::class, 'destroy'])->name('backups.destroy');
                Route::post('respaldos/probar-conexion', [BackupController::class, 'testConnection'])->name('backups.test-connection');

                Route::get('gestion-archivos', [FileBackupController::class, 'index'])->name('file-backups.index');
                Route::post('gestion-archivos/ejecutar', [FileBackupController::class, 'run'])->name('file-backups.run');
                Route::post('gestion-archivos/sincronizar', [FileBackupController::class, 'syncStorage'])->name('file-backups.sync-storage');
                Route::post('gestion-archivos/almacenamiento', [FileBackupController::class, 'updateStorageSettings'])->name('file-backups.storage.update');
                Route::delete('gestion-archivos/{backup}', [FileBackupController::class, 'destroy'])->name('file-backups.destroy');
            });

            Route::middleware('permission:documents.directory.manage')->controller(AdminDocumentDirectoryController::class)->group(function () {
                // Static routes before dynamic ones. | Est├íticas antes que din├ímicas.
                Route::get('directorio-documental', 'index')->name('document-directory.index');
                Route::get('directorio-documental/huerfanos', 'orphans')->name('document-directory.orphans');
                Route::get('directorio-documental/papelera', 'trash')->name('document-directory.trash.index');
                Route::post('directorio-documental/papelera/{admission}/restaurar', 'restore')->name('document-directory.trash.restore')->withTrashed();
                Route::post('directorio-documental/papelera/{admission}/eliminar-definitivamente', 'forceDeleteTrash')->name('document-directory.trash.force-delete')->withTrashed();
                Route::get('directorio-documental/vista-previa', 'preview')->name('document-directory.preview');
                Route::get('directorio-documental/descargar', 'download')->name('document-directory.download');
                Route::get('directorio-documental/destinos', 'destinations')->name('document-directory.destinations');
                Route::post('directorio-documental/mover', 'move')->name('document-directory.move');
                Route::post('directorio-documental/mover-documento', 'moveDocument')->name('document-directory.move-document');
                Route::post('directorio-documental/mover-sede/{admission}', 'moveCampus')->name('document-directory.move-campus');
                Route::post('directorio-documental/revisiones/{revision}/aprobar', 'approveRevision')->name('document-directory.revisions.approve');
                Route::post('directorio-documental/revisiones/{revision}/rechazar', 'rejectRevision')->name('document-directory.revisions.reject');
                Route::post('directorio-documental/revisiones/{revision}/reintentar', 'retryRevision')->name('document-directory.revisions.retry');
                Route::post('directorio-documental/descartar', 'discard')->name('document-directory.discard');
                Route::post('directorio-documental/aplicar', 'apply')->name('document-directory.apply');
                Route::post('directorio-documental/{admission}/corregir-cedula', 'correctNationalId')->name('document-directory.correct-national-id');
                Route::post('directorio-documental/{admission}/papelera', 'trashAdmission')->name('document-directory.trash');
            });

            Route::post('operaciones-traslado-nucleo/{operation}/revertir', [AdminCampusMoveOperationController::class, 'rollback'])
                ->name('campus-move-operations.rollback');

            // Generic modules: the controller validates each one's permission. | M├│dulos gen├®ricos: el controlador valida el permiso de cada uno.
            // Wildcard restricted to real catalog keys; always last. | Comod├¡n restringido a claves reales del cat├ílogo; siempre al final.
            Route::get('{module}', [AdminModuleController::class, 'index'])
                ->name('module')
                ->whereIn('module', AdminModuleCatalog::keys());
        });
});
