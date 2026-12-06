<?php

use Illuminate\Support\Facades\Route;

// `routes/web.php` is an orchestrator: route modules live per domain. | `routes/web.php` es un orquestador: los módulos de rutas viven por dominio.
require __DIR__.'/landing.php';

require __DIR__.'/admissions.php';

require __DIR__.'/auth.php';

Route::redirect('/admin', '/administracion');
Route::redirect('/admin/login', '/administracion/iniciar-sesion');
Route::redirect('/admin/dashboard', '/administracion/panel');

require __DIR__.'/admin.php';

require __DIR__.'/dashboard.php';

require __DIR__.'/settings.php';
