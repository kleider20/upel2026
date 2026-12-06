<?php

use App\Http\Controllers\DashboardController;
use Illuminate\Support\Facades\Route;

/**
 * Portals mounted under /dashboard. | Portales montados bajo /dashboard.
 *
 * auth + verified + password.defined; each portal requires its own permission. | auth + verified + password.defined; cada portal exige su permiso.
 */
Route::middleware(['auth', 'verified', 'password.defined'])
    ->prefix('dashboard')
    ->group(function () {
        Route::get('/', [DashboardController::class, 'index'])->name('dashboard');

        require __DIR__.'/students.php';
        require __DIR__.'/professors.php';
        require __DIR__.'/graduates.php';
    });
