<?php

use App\Http\Controllers\Settings\ProfileController;
use App\Http\Controllers\Settings\SecurityController;
use Illuminate\Auth\Middleware\RequirePassword;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth', 'password.defined'])->group(function () {
    // Backward compatibility: /settings -> /configuracion | Retrocompatibilidad: /settings -> /configuracion
    Route::redirect('settings', '/configuracion/perfil');

    Route::get('configuracion/perfil', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('configuracion/perfil', [ProfileController::class, 'update'])->name('profile.update');
    Route::post('configuracion/perfil/firma', [ProfileController::class, 'updateSignature'])->name('profile.signature');

    // Old URLs -> new | URLs antiguas -> nuevas
    Route::redirect('settings/profile', '/configuracion/perfil');
});

Route::middleware(['auth', 'verified', 'password.defined'])->group(function () {
    Route::delete('configuracion/perfil', [ProfileController::class, 'destroy'])->name('profile.destroy');

    Route::get('configuracion/seguridad', [SecurityController::class, 'edit'])
        ->middleware(RequirePassword::class)
        ->name('security.edit');

    Route::put('configuracion/contrasena', [SecurityController::class, 'update'])
        ->middleware('throttle:6,1')
        ->name('security.password.update');

    Route::inertia('configuracion/apariencia', 'settings/appearance')->name('appearance.edit');

    // Old URLs -> new | URLs antiguas -> nuevas
    Route::redirect('settings/security', '/configuracion/seguridad');
    Route::redirect('settings/password', '/configuracion/contrasena');
    Route::redirect('configuracion/password', '/configuracion/contrasena');
    Route::redirect('settings/appearance', '/configuracion/apariencia');
});

Route::get('.well-known/passkey-endpoints', function () {
    return response()->json([
        'enroll' => route('security.edit'),
        'manage' => route('security.edit'),
    ]);
})->name('well-known.passkeys');
