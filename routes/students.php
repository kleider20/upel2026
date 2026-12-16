<?php

use App\Http\Controllers\Student\DashboardController as StudentDashboardController;
use App\Http\Controllers\Student\StudentAvatarController;
use App\Http\Controllers\Student\StudentDocumentController;
use App\Http\Controllers\Student\StudentEnrollmentController;
use App\Http\Controllers\Student\StudentNotificationController;
use App\Http\Controllers\Student\StudentPhotoController;
use App\Http\Controllers\Student\StudentProcedureController;
use App\Http\Controllers\Student\StudentProfessorController;
use App\Http\Controllers\Student\StudentScheduleController;
use App\Http\Controllers\Student\StudentSecurityController;
use Illuminate\Auth\Middleware\RequirePassword;
use Illuminate\Support\Facades\Route;

/*
 * Student portal. Mounted under /dashboard by dashboard.php. | Portal estudiantil. Montado bajo /dashboard por dashboard.php.
 * Student home: /dashboard (name "dashboard"). | Inicio del estudiante: /dashboard (name "dashboard").
 * Internal names in English; URIs in Spanish kebab-case. | Nombres internos en inglÃ©s; URIs en espaÃ±ol kebab-case.
 */
Route::middleware('permission:portal.estudiante')
    ->prefix('estudiante')
    ->name('student.')
    ->group(function () {
        // Static routes before dynamic ones. | EstÃ¡ticas antes que dinÃ¡micas.
        Route::get('solicitud', [StudentDashboardController::class, 'application'])->name('application');
        Route::get('materias', [StudentDashboardController::class, 'subjects'])->name('subjects');
        Route::get('inscripciones/planilla', [StudentEnrollmentController::class, 'sheet'])->name('enrollment.sheet');
        Route::get('inscripciones', [StudentEnrollmentController::class, 'index'])->name('enrollment.index');
        Route::post('inscripciones', [StudentEnrollmentController::class, 'store'])->name('enrollment.store');
        Route::get('calificaciones', [StudentDashboardController::class, 'grades'])->name('grades');
        Route::get('profesores', [StudentDashboardController::class, 'professors'])->name('professors');
        Route::get('pensum', [StudentDashboardController::class, 'curriculum'])->name('curriculum');
        Route::get('horario/pdf', [StudentScheduleController::class, 'download'])->name('schedule.pdf');
        Route::get('horario', [StudentDashboardController::class, 'schedule'])->name('schedule');
        Route::get('perfil', [StudentDashboardController::class, 'profile'])->name('profile');
        Route::put('perfil', [StudentDashboardController::class, 'updateProfile'])->name('profile.update');
        Route::get('seguridad', [StudentSecurityController::class, 'index'])
            ->middleware(RequirePassword::class)
            ->name('security');
        Route::post('seguridad/solicitar-reset', [StudentSecurityController::class, 'sendResetLink'])
            ->middleware('throttle:3,10')
            ->name('security.reset');
        Route::get('tramites', [StudentProcedureController::class, 'index'])->name('procedures');
        Route::post('tramites', [StudentProcedureController::class, 'store'])->name('procedures.store');
        Route::get('tramites/{procedure}/adjunto', [StudentProcedureController::class, 'downloadAttachment'])->name('procedures.attachment');
        Route::get('tramites/{procedure}/documento', [StudentProcedureController::class, 'downloadResponse'])->name('procedures.response');
        // EN: Static path declared before the dynamic notification route.
        // ES: Ruta estática declarada antes de la ruta dinámica de notificaciones.
        Route::patch('notificaciones/leer-todas', [StudentNotificationController::class, 'readAll'])
            ->name('notifications.readAll');
        Route::patch('notificaciones/{notification}/leer', StudentNotificationController::class)
            ->name('notifications.read');
        Route::get('profesores/{professor}', [StudentProfessorController::class, 'show'])->name('professors.show');
        Route::get('foto', StudentPhotoController::class)->name('photo');
        Route::post('avatar', [StudentAvatarController::class, 'update'])->name('avatar.update');
        Route::post('documentos', [StudentDocumentController::class, 'store'])->name('documents.store');
        Route::get('documentos/{document}', [StudentDocumentController::class, 'preview'])->name('documents.preview');
        Route::get('documentos/{document}/descargar', [StudentDocumentController::class, 'download'])->name('documents.download');
    });
