<?php

use App\Http\Controllers\Auth\PasswordDefinitionController;
use Illuminate\Support\Facades\Route;

Route::middleware('auth')->group(function () {
    Route::get('definir-contrasena', [PasswordDefinitionController::class, 'edit'])
        ->name('password.define');
    Route::put('definir-contrasena', [PasswordDefinitionController::class, 'update'])
        ->middleware('throttle:6,1')
        ->name('password.define.update');
});
