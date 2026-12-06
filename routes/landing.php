<?php

use App\Http\Controllers\LandingController;
use App\Http\Controllers\NewsletterSubscriptionController;
use Illuminate\Support\Facades\Route;

Route::get('/', [LandingController::class, 'index'])->name('landing');

// EN: Backward-compatible redirects from old Spanish campus URLs.
// ES: Redirecciones de compatibilidad desde las URLs antiguas de sedes.
Route::redirect('nucleos', 'sedes');
Route::get('nucleos/{campus:slug}', static fn (string $campus) => redirect('/sedes/'.$campus, 301));

Route::get('sedes', [LandingController::class, 'campusesIndex'])->name('campuses.index');
Route::get('sedes/{campus:slug}', [LandingController::class, 'campusShow'])->name('campuses.show');
Route::get('carreras/{career:code}', [LandingController::class, 'career'])
    ->name('careers.show');
Route::get('noticias', [LandingController::class, 'news'])->name('news.index');
Route::get('noticias/{newsPost:slug}', [LandingController::class, 'showNews'])
    ->name('news.show');

Route::post('newsletter', [NewsletterSubscriptionController::class, 'store'])
    ->middleware('throttle:6,1')
    ->name('newsletter.store');
