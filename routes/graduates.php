<?php

use App\Http\Controllers\DashboardController;
use Illuminate\Support\Facades\Route;

/*
 * Graduate portal. Mounted under /dashboard by dashboard.php. | Portal del graduado. Montado bajo /dashboard por dashboard.php.
 * Graduate home: /dashboard (name "dashboard"). | Resumen del graduado: /dashboard (name "dashboard").
 */
Route::middleware('permission:portal.graduado')
    ->prefix('graduado')
    ->name('graduate.')
    ->group(function () {
        // Backward compatibility: /dashboard/graduado/record -> /dashboard/graduado/registro | Retrocompatibilidad: /dashboard/graduado/record -> /dashboard/graduado/registro
        Route::redirect('record', 'registro')->name('record.legacy');

        Route::get('registro', [DashboardController::class, 'graduateRecord'])->name('record');
        Route::get('programas', [DashboardController::class, 'graduatePrograms'])->name('programs');
    });
