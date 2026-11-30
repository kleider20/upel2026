<?php

use App\Http\Controllers\AdmissionController;
use App\Http\Controllers\AdmissionLookupController;
use App\Http\Controllers\Auth\PasswordDefinitionController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\LandingController;
use App\Http\Controllers\NewsletterSubscriptionController;
use App\Http\Controllers\SetupController;
use App\Http\Middleware\BlockSetupWizard;
use Illuminate\Support\Facades\Route;

Route::get('/', [LandingController::class, 'index'])->name('landing');
Route::get('nucleos', [LandingController::class, 'nucleosIndex'])->name('nucleos.index');
Route::get('nucleos/{nucleo:slug}', [LandingController::class, 'nucleoShow'])->name('nucleos.show');
Route::get('carreras/{career:code}', [LandingController::class, 'career'])
    ->name('careers.show');
Route::get('noticias', [LandingController::class, 'news'])->name('news.index');
Route::get('noticias/{newsPost:slug}', [LandingController::class, 'showNews'])
    ->name('news.show');

Route::post('newsletter', [NewsletterSubscriptionController::class, 'store'])
    ->middleware('throttle:6,1')
    ->name('newsletter.store');

Route::prefix('preinscripcion')
    ->name('admissions.')
    ->group(function () {
        Route::get('/', [AdmissionController::class, 'create'])->name('create');
        Route::post('/', [AdmissionController::class, 'store'])
            ->middleware('throttle:10,1')
            ->name('store');
        Route::post('validar-identidad', [AdmissionController::class, 'checkIdentity'])
            ->middleware('throttle:20,1')
            ->name('identity');
        Route::get('estado', [AdmissionLookupController::class, 'index'])->name('lookup');
        Route::post('estado', [AdmissionLookupController::class, 'lookup'])
            ->middleware('throttle:8,1')
            ->name('lookup.submit');

        Route::middleware('signed')->group(function () {
            Route::get('solicitud/{admission:code}', [AdmissionController::class, 'show'])
                ->name('show');
            Route::post('solicitud/{admission:code}/documentos', [AdmissionController::class, 'storeDocument'])
                ->middleware('throttle:12,1')
                ->name('documents.store');
            Route::delete('solicitud/{admission:code}/documentos/{document}', [AdmissionController::class, 'destroyDocument'])
                ->name('documents.destroy');
        });
    });

Route::middleware('auth')->group(function () {
    Route::get('definir-contrasena', [PasswordDefinitionController::class, 'edit'])
        ->name('password.define');
    Route::put('definir-contrasena', [PasswordDefinitionController::class, 'update'])
        ->middleware('throttle:6,1')
        ->name('password.define.update');
});

Route::middleware(BlockSetupWizard::class)
    ->prefix('setup')
    ->name('setup.')
    ->group(function () {
        Route::get('step1', [SetupController::class, 'step1'])->name('step1');
        Route::post('step1', [SetupController::class, 'storeStep1'])->name('step1.store');
        Route::get('step2', [SetupController::class, 'step2'])->name('step2');
        Route::post('step2', [SetupController::class, 'storeStep2'])->name('step2.store');
        Route::get('step3', [SetupController::class, 'step3'])->name('step3');
        Route::post('step3', [SetupController::class, 'storeStep3'])->name('step3.store');
    });

require __DIR__.'/admin.php';

Route::middleware(['auth', 'verified', 'password.defined'])->group(function () {
    Route::prefix('dashboard')->group(function () {
        Route::get('/', [DashboardController::class, 'index'])->name('dashboard');

        require __DIR__.'/estudiantes.php';
        require __DIR__.'/profesores.php';
        require __DIR__.'/graduados.php';
    });
});

require __DIR__.'/settings.php';
