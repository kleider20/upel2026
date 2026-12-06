# Reglas Permanentes de Rutas y Wayfinder (UPEL 2026)

1. **Arquitectura Modular (Orquestadores):**
   - `routes/web.php` es únicamente un orquestador (`require __DIR__.'/<archivo>.php'`). Nunca definas rutas de negocio directamente en `web.php`.
   - Archivos separados por dominio: `landing.php`, `admissions.php`, `auth.php`, `admin.php`, `dashboard.php` (carga `students.php`, `professors.php`, `graduates.php`), `settings.php`.

2. **Separación Estricta de Idiomas (Cero Spanglish):**
   - **URIs visibles (100 % Español en `kebab-case`):** Todas las rutas públicas y de portales deben estar en español (ej. `/administracion/panel/sedes`, `/administracion/panel/inscripciones`, `/dashboard/estudiante/calificaciones`, `/dashboard/graduado/registro`).
   - **Nombres internos `->name()` y parámetros `{...}` (100 % Inglés):** Cero palabras en español en nombres internos o bindings (ej. `admin.campuses.index`, `admin.enrollments.index`, `admin.applications.index`, `admin.curricula.index`, `admin.trash.index`, `student.grades`, `{campus:slug}`, `{newsPost:slug}`, `{student:student_code}`).
   - **Nunca** dejes un `->name()` terminado en punto vacío (ej. `graduate.`).

3. **Buenas Prácticas y Seguridad:**
   - Agrupa rutas repetitivas del mismo controlador con `Route::controller(...)`.
   - Usa `Route::resource(...)->only([...])` o `->except(['show'])` solo cuando los métodos existan realmente en el controlador.
   - Declara siempre rutas estáticas (`/crear`, `/papelera`, `/huerfanos`, `/planilla`, `/pdf`, `/ics`) **antes** de rutas dinámicas (`/{id}`, `/{code}`).
   - Restringe comodines con `->whereIn('module', AdminModuleCatalog::keys())`.
   - Conserva `auth`, `verified`, `password.defined`, `permission:*`, `throttle:*`, `signed` y `RequirePassword`.

4. **Comentarios Bilingües (`EN` + `ES`):**
   - Todo comentario de agrupación o regla especial en los archivos de rutas debe escribirse en **inglés y español** (`EN` primero, `ES` debajo o separado por `|`).

5. **Protocolo Obligatorio Tras Editar Rutas:**
   1. `php artisan wayfinder:generate --with-form`
   2. Actualizar imports `@/routes/*` y `@/actions/*` en `resources/js/`
   3. `vendor/bin/pint --dirty --format agent`
   4. `npm run types:check` y `php artisan test --compact`
