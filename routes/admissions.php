<?php

use App\Http\Controllers\AdmissionController;
use App\Http\Controllers\AdmissionLookupController;
use Illuminate\Support\Facades\Route;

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
        // Backward compatibility: preinscripcion/state -> preinscripcion/estado | Retrocompatibilidad.
        Route::redirect('state', 'estado');

        Route::get('estado', [AdmissionLookupController::class, 'index'])->name('lookup');
        Route::post('estado', [AdmissionLookupController::class, 'lookup'])
            ->middleware('throttle:8,1')
            ->name('lookup.submit');

        Route::middleware('signed')->group(function () {
            Route::get('solicitud/{admission:code}', [AdmissionController::class, 'show'])
                ->name('show');
            Route::get('solicitud/{admission:code}/constancia', [AdmissionController::class, 'certificatePreview'])
                ->name('certificate.preview');
            Route::get('solicitud/{admission:code}/constancia/descargar', [AdmissionController::class, 'certificateDownload'])
                ->name('certificate.download');
            Route::post('solicitud/{admission:code}/documentos', [AdmissionController::class, 'storeDocument'])
                ->middleware('throttle:12,1')
                ->name('documents.store');
            Route::delete('solicitud/{admission:code}/documentos/{document}', [AdmissionController::class, 'destroyDocument'])
                ->withTrashed(['document'])
                ->name('documents.destroy');
        });
    });
