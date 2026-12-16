# 05 · Correcciones realizadas

Historial de fallos corregidos y verificados. Las fechas corresponden al cierre de cada
corrección.

## Octubre 2026

### C-01 · Permisos no reconocidos después de sembrarlos

- **Síntoma:** tras ejecutar `RolePermissionSeeder`, los permisos recién creados no
  existían para Spatie y las comprobaciones fallaban.
- **Causa:** la caché interna de `PermissionRegistrar` conservaba el estado anterior.
- **Corrección:** llamar a `forgetCachedPermissions()` antes y después de crear permisos
  y roles.
- **Archivo:** `database/seeders/RolePermissionSeeder.php`
- **Verificación:** `php artisan migrate:fresh --seed` y pruebas de `AdminPortalTest`.

### C-02 · Redirección incorrecta después del login

- **Síntoma:** un administrador autenticado desde `/login` terminaba en `/dashboard` y
  recibía un `403`.
- **Causa:** Fortify usaba la respuesta de login por defecto.
- **Corrección:** `LoginResponse` personalizado que envía a `admin.dashboard` cuando el
  usuario pertenece al portal administrativo y a `dashboard` en caso contrario.
- **Archivos:** `app/Http/Responses/LoginResponse.php`,
  `app/Providers/FortifyServiceProvider.php`
- **Verificación:** `tests/Feature/Auth/AuthenticationTest.php`.

### C-03 · Acceso al portal administrativo sin rol

- **Síntoma:** cualquier usuario autenticado podía abrir `/admin/dashboard`.
- **Causa:** las rutas administrativas solo tenían el middleware `auth`.
- **Corrección:** middleware `EnsureAdminPortal` que exige uno de los roles
  administrativos y redirige a invitados al login administrativo.
- **Archivos:** `app/Http/Middleware/EnsureAdminPortal.php`, `routes/web.php`,
  `bootstrap/app.php`
- **Verificación:** `tests/Feature/AdminPortalTest.php`.

### C-04 · `TypeError` al listar pagos en el módulo de finanzas

- **Síntoma:** `/admin/finance` lanzaba un `TypeError` al formatear fechas.
- **Causa:** el método privado `date()` tipaba `?Illuminate\Support\Carbon`, pero la
  aplicación usa `CarbonImmutable` globalmente (`Date::use(CarbonImmutable::class)`).
- **Corrección:** cambiar la firma a `?CarbonInterface` y eliminar el import sin uso.
- **Archivo:** `app/Http/Controllers/AdminModuleController.php`
- **Verificación:** `tests/Feature/AdminPortalTest.php` y navegación manual del módulo.

### C-05 · `ViteException` en `/admin/dashboard`

- **Síntoma:** “Unable to locate file in Vite manifest” al entrar al panel
  administrativo.
- **Causa:** el bundle administrativo no estaba en `public/build/manifest.json` porque
  no se había recompilado tras crear las páginas.
- **Corrección:** ejecutar `npm run build` y confirmar la entrada del chunk en el
  manifiesto.
- **Archivos:** `public/build/manifest.json` (generado)
- **Verificación:** carga correcta de `/admin/dashboard` y `npm run build` sin errores.

### C-06 · `usePage must be used within the Inertia component`

- **Síntoma:** error en consola al montar cualquier página; `FlashMessages` se renderizaba
  fuera del contexto de Inertia.
- **Causa:** el componente se montaba en el envoltorio global `withApp` de `app.tsx`.
- **Corrección:** retirarlo de `withApp` e incluirlo dentro de cada layout
  (`auth-layout`, `app-layout`, `admin-layout`, `student-layout`).
- **Archivos:** `resources/js/app.tsx`, `resources/js/layouts/*.tsx`
- **Verificación:** navegación completa por landing, login y paneles sin errores de
  consola.

### C-07 · El botón “Iniciar sesión” abría un modal en la landing

- **Síntoma:** al pulsar “Iniciar sesión” se abría una ventana flotante sobre la landing
  en lugar de navegar a una página de login.
- **Causa:** la landing gestionaba el estado `loginOpen` y renderizaba `LoginModal`.
- **Corrección:** eliminar el estado y el modal de la landing; todos los accesos
  (`Navbar`, `HeroSlider`, `CTA`, `Footer`) navegan a `/login`.
- **Archivos:** `resources/js/pages/landing/index.tsx`
- **Verificación:** clic en cada botón de acceso y comprobación de la URL `/login`.

### C-08 · `/login` no mostraba las pestañas de rol

- **Síntoma:** la página `/login` seguía mostrando el formulario genérico del starter kit
  en lugar del diseño de tres pestañas.
- **Causa:** la página `auth/login.tsx` conservaba el formulario original.
- **Corrección:** reescribir la página como tarjeta de pantalla completa con pestañas
  **Estudiante / Graduado / Profesor**, campo oculto `portal`, validaciones, enlace de
  recuperación y acceso al portal administrativo. `Login.layout = null` para no usar el
  layout de autenticación.
- **Archivos:** `resources/js/pages/auth/login.tsx`
- **Verificación:** `tests/Feature/Auth/AuthenticationTest.php` (login por portal) y
  revisión visual en `/login`.

### C-09 · Build roto por `useNavigate` inexistente

- **Síntoma:** `[MISSING_EXPORT] "useNavigate" is not exported by "@inertiajs/react"`.
- **Causa:** `@inertiajs/react` v3 no expone `useNavigate` (no usa React Router).
- **Corrección:** usar `router.visit('/login')` en la landing y eliminar el import.
- **Archivo:** `resources/js/pages/landing/index.tsx`
- **Verificación:** `npm run build` y `npm run types:check`.

### C-10 · Archivos basura en la raíz del repositorio

- **Síntoma:** aparecían archivos vacíos llamados `email}` e `id}`.
- **Causa:** redirecciones de shell mal escapadas durante una sesión anterior.
- **Corrección:** eliminarlos.
- **Verificación:** `git status` limpio de esos archivos.

### C-11 · `route()` no definido en el portal estudiantil

- **Síntoma:** `npm run types:check` fallaba con `Cannot find name 'route'` en tres
  componentes; al ejecutarse, el cierre de sesión y los formularios de perfil/trámites
  lanzarían un `ReferenceError`.
- **Causa:** los componentes usaban el helper global `route()` de Ziggy, que no está
  instalado; el proyecto usa Wayfinder.
- **Corrección:** importar las rutas tipadas generadas:
    - `logout` desde `@/routes`
    - `update` desde `@/routes/student/profile`
    - `store` desde `@/routes/student/tramites`
- **Archivos:** `resources/js/components/student/Sidebar.tsx`,
  `resources/js/components/student/modules/MiPerfil.tsx`,
  `resources/js/components/student/modules/MisTramites.tsx`
- **Verificación:** `npm run types:check` sin errores; `php artisan test --compact`
  (76 pruebas aprobadas).

### C-12 · Formato de código y tipos

- **Corrección:** ejecución de `vendor/bin/pint --dirty --format agent` y
  `npm run types:check` tras cada bloque de cambios.
- **Verificación:** sin diferencias de formato ni errores de TypeScript.

### C-13 · `TypeError` en consola al abrir `/admin/subjects/create`

- **Síntoma:** `Uncaught TypeError: Cannot read properties of undefined (reading 'normalize')`
  al cargar el formulario de materia.
- **Causa:** `toAscii()` recibía `undefined` (nombre o modalidad sin valor) y llamaba
  `.normalize()` directamente.
- **Corrección:** `toAscii()` acepta `string | null | undefined` y normaliza con
  `String(value ?? '')`; `SubjectCodeInput.name` pasa a ser opcional.
- **Archivos:** `resources/js/lib/subject-code.ts`, `resources/js/pages/admin/subjects/form.tsx`
- **Verificación:** `/admin/subjects/create` sin errores de consola; `npm run types:check`
  y `npm run build` correctos.

### C-14 · Carreras no oficiales en el sistema

- **Síntoma:** el selector de carrera y el listado administrativo mostraban 14 carreras,
  incluidas ADMEDU, CIENBIO, CIENSOC, EDFIS, EDINI, EDINT, EDRURAL, IDIOMAS, MATFIS y
  TECEDU; además los códigos eran `GEOHIS` y `LENLIT` en lugar de los oficiales.
- **Causa:** el seeder sembraba carreras históricas y nunca eliminaba las que ya no
  pertenecen al plan vigente.
- **Corrección:** `AcademicSeeder` siembra solo EDPRI, EDESP, GEHIS y LENLI, renombra los
  códigos históricos para conservar sus pensum y elimina el resto con `delete()` (el
  cascade limpia ofertas y materias). Se actualizaron `PensumSeeder`, `DemoUserSeeder` y
  `AdmissionSeeder` a los códigos nuevos.
- **Archivos:** `database/seeders/Carreras/AcademicSeeder.php`, `database/seeders/PensumSeeder.php`,
  `database/seeders/DemoUserSeeder.php`, `database/seeders/Admisiones/AdmissionSeeder.php`
- **Verificación:** `php artisan db:seed` deja 4 carreras con 39 materias cada una y el
  selector de `/admin/subjects/create` solo muestra las oficiales.

## Noviembre 2026

### P-08 · Valores por defecto ficticios en “Mi perfil”

- **Síntoma:** si el perfil no tenía datos, el formulario de “Mi perfil” precargaba
  teléfono, dirección y contacto de emergencia inventados, y al guardar escribía esos
  datos falsos en la base de datos.
- **Causa:** valores literales en los `??` del `useForm`.
- **Corrección:** usar cadena vacía como valor inicial; además el perfil toma cédula,
  nacimiento, período y turno reales del expediente de admisión y muestra `—` cuando no
  hay dato.
- **Archivos:** `resources/js/components/student/modules/MiPerfil.tsx`,
  `app/Http/Controllers/Student/DashboardController.php`
- **Verificación:** `tests/Feature/StudentPortalTest.php` y revisión visual de la pestaña
  “Mi Perfil”.

### P-01 · Ruta de página con mayúsculas (`Student/Dashboard/Index`)

- **Síntoma:** el controlador renderizaba `Student/Dashboard/Index`; en Linux la
  resolución de archivos distingue mayúsculas y la página no se encontraría.
- **Corrección (16/11/2026):** cada sección del portal tiene su propia página en
  `resources/js/pages/student/<sección>/index.tsx` (`dashboard`, `solicitud`, `materias`,
  `calificaciones`, `profesores`, `pensum`, `horario`, `perfil`, `tramites`) y el
  controlador renderiza `student/<sección>/index`. El perfil del docente pasó de
  `Student/Professor/Show.tsx` a `student/professor/show.tsx`.
- **Archivos:** `app/Http/Controllers/Student/DashboardController.php`,
  `app/Http/Controllers/Student/StudentProfessorController.php`,
  `resources/js/pages/student/**`, `routes/web.php`
- **Verificación:** `tests/Feature/StudentPortalTest.php` valida el nombre de componente
  de las nueve páginas.

### P-02 · Escala de notas inconsistente en el portal del estudiante

- **Síntoma:** la interfaz mostraba “Escala 1–20 · Mín. aprobatoria 10” mientras el resto
  de la plataforma usa la escala sobre 10 con mínima 6 en los planes de evaluación.
- **Corrección (16/11/2026):** los cortes, el promedio por materia y el promedio general
  se calculan sobre 10 con `App\Support\StudentGrades`; `MisCalificaciones` e `Inicio`
  muestran la escala 1–10 y cada evaluación del plan se lista con su nota sobre 20 y su
  aporte sobre 10.
- **Archivos:** `app/Support/StudentGrades.php`,
  `app/Http/Controllers/Student/DashboardController.php`,
  `resources/js/components/student/modules/MisCalificaciones.tsx`,
  `resources/js/components/student/modules/Inicio.tsx`
- **Verificación:** `tests/Feature/StudentPortalTest.php` (cortes, promedio, condición y
  detalle de evaluaciones).

### P-12 · Datos no deterministas por `rand()`

- **Síntoma:** los cortes N1/N2/N3 cambiaban en cada recarga porque se generaban con
  `rand()`.
- **Corrección (16/11/2026):** se eliminaron los `rand()`; los cortes salen de
  `evaluation_plan_scores` del plan del docente.
- **Archivos:** `app/Http/Controllers/Student/DashboardController.php`,
  `app/Support/StudentGrades.php`
- **Verificación:** pruebas de notas por corte en `tests/Feature/StudentPortalTest.php`.

### P-19 · Dashboard del estudiante con datos de ejemplo y doble layout

- **Síntoma:** `/estudiante/dashboard` montaba un segundo dashboard alrededor de la página
  (el resolvedor de layouts no reconocía la ruta `student/...`), “Mis materias en curso”
  mostraba siempre “Cursando” y “Actividad reciente” / “Próximas evaluaciones” eran textos
  fijos que no existían en la base de datos. Además, “Mis calificaciones” mostraba cortes
  semestrales en lugar de las evaluaciones cargadas por el docente y el pénsum mantenía la
  materia en “Cursando” aunque el plan ya estuviera completo.
- **Corrección (16/11/2026):** `app.tsx` devuelve `null` como layout para `student/*`;
  `App\Support\StudentGrades` lista las evaluaciones del plan y calcula la **definitiva**
  sobre 10 (`EvaluationPlanGrading::accumulatedTen`), que alimenta la condición
  Aprobado/Reprobado/Faltan notas/Plan incompleto/Cursando; `MisCalificaciones` usa
  acordeones Período → Materia → evaluaciones, con definitiva y condición por materia;
  la actividad reciente y las próximas evaluaciones se arman con `evaluation_plan_scores`,
  las notificaciones de horario y el historial de admisión; el pénsum marca
  Aprobada/Reprobada según esa definitiva.
- **Archivos:** `resources/js/app.tsx`, `app/Support/StudentGrades.php`,
  `app/Http/Controllers/Student/DashboardController.php`,
  `resources/js/components/student/modules/Inicio.tsx`,
  `resources/js/components/student/modules/MisCalificaciones.tsx`,
  `resources/js/components/student/modules/MiCarreraPensum.tsx`,
  `resources/js/types/student.ts`, `tests/Feature/StudentPortalTest.php`
- **Verificación:** `tests/Feature/StudentPortalTest.php` (definitiva, condición, pénsum,
  actividad reciente y próximas evaluaciones).

### C-15 · Desajuste de hidratación en la cuenta regresiva de la landing

- **Síntoma:** al abrir `/`, React registraba en consola `Hydration failed because the server
  rendered text didn't match the client`; el diff marcaba, por ejemplo, `43` en el HTML del
  servidor frente a `44` en el cliente, dentro de la sección de graduaciones.
- **Causa:** `useCountdown` llamaba a `Date.now()` en el inicializador de `useState`. Ese
  inicializador se ejecuta en el render SSR y, segundos después, en el primer render del
  navegador, por lo que los días de la cuenta regresiva diferían antes de la hidratación.
- **Corrección (18/11/2026):** el estado inicial es un valor determinista (`EMPTY_COUNTDOWN`,
  todo en cero) y el cálculo real se hace en `useEffect`, después de la hidratación; el
  intervalo de un segundo sigue actualizando la cuenta. Afecta también al contador del
  hero, que comparte el hook.
- **Archivos:** `resources/js/hooks/use-countdown.ts`
- **Verificación:** el HTML entregado por SSR muestra `00` en los cuatro bloques, el navegador
  muestra la cuenta real tras montar y `browser-logs` no registra nuevos errores de
  hidratación; `npm run check` y `npm run types:check` sin errores.

### C-16 · Materia aprobada seguía apareciendo en la planilla de inscripción

- **Síntoma:** tras corregir una nota a aprobado, la materia desaparecía de “Materias a
  cursar” pero seguía listada en la Planilla de Asesoría Académica e Inscripción.
- **Causa:** `StudentEnrollment::state()` conservaba todas las inscripciones del período
  destino en `existing` y `sheetFrom()` las imprimía sin volver a comprobar su condición
  final calculada con `StudentGrades::breakdown()`.
- **Corrección (19/11/2026):** las inscripciones aprobadas quedan fuera de `existing` (se
  conservan como historial), de la selección inicial y de la planilla; `sheetFrom()` aplica
  además un filtro defensivo. La condición se recalcula en cada petición, así que una
  corrección del docente se refleja de inmediato en ambas vistas y en el total de UC. La
  validación de tope de UC y de materias permitidas de `save()` sigue vigente.
- **Archivos:** `app/Support/StudentEnrollment.php`, `tests/Feature/StudentEnrollmentTest.php`
- **Verificación:** `tests/Feature/StudentEnrollmentTest.php` (nuevo caso de corrección a
  aprobado), suite completa de Pest y revisión de los datos del estudiante de muestra.

### A1 · Evasión del throttling de login por `X-Forwarded-For` — CORREGIDO

- **Estado:** Corregido el 29/11/2026 (trasladado desde `06-auditoria.md`).
- **Síntoma:** `bootstrap/app.php` confiaba en todos los proxies (`trustProxies(at: '*')`),
  por lo que un atacante podía rotar `X-Forwarded-For` y cambiar la clave del limitador
  de 5 intentos/minuto de Fortify.
- **Corrección (29/11/2026):** se eliminó la confianza ciega en proxies; ahora se ignoran
  los headers `X-Forwarded-*` salvo configuración explícita. En producción se fuerza
  `https` en la generación de URLs y las cookies de sesión usan el flag `Secure` por
  defecto (`config/session.php`). El limitador sigue siendo correo + IP real del peer.
- **Archivos:** `bootstrap/app.php`, `app/Providers/AppServiceProvider.php`,
  `config/session.php`, `tests/Feature/Auth/AuthenticationTest.php`,
  `docs/06-auditoria.md`
- **Verificación:** nueva prueba que rota `X-Forwarded-For` en cinco intentos y confirma
  que el sexto recibe 429; 494 pruebas aprobadas, Pint y Larastan sin errores.

### M1 · Contraseña inicial predecible y expuesta 60 días — CORREGIDO

- **Estado:** Corregido el 29/11/2026 (trasladado desde `06-auditoria.md`).
- **Síntoma:** la contraseña inicial era la cédula, aparecía en la página de
  seguimiento firmada (60 días) y se enviaba por correo.
- **Corrección:** al convertir se genera una contraseña aleatoria y se guarda solo
  su hash; se envía `AdmissionConverted` en cola y se elimina `initial_password`
  del payload Inertia. El administrador la ve una sola vez mediante un endpoint con
  token de un solo uso (cifrado en caché, 10 min) y un modal con copia y
  confirmación de cierre. Existe «Generar otra» para emitir una nueva contraseña.
- **Archivos:** `app/Services/InitialPasswordService.php`,
  `app/Http/Controllers/AdminAdmissionController.php`,
  `app/Http/Controllers/AdmissionController.php`, `app/Mail/AdmissionConverted.php`,
  `resources/views/mail/admissions/converted.blade.php`,
  `resources/js/components/admin/initial-password-modal.tsx`,
  `resources/js/pages/admin/admissions/{index,show}.tsx`,
  `resources/js/pages/admissions/status.tsx`, `routes/admin.php`,
  `tests/Feature/AdminAdmissionTest.php`, `tests/Feature/AdmissionApplicationTest.php`
- **Verificación:** 496 pruebas aprobadas, `types:check`, Pint y build.

## Diciembre 2026

### P-04 · Dos implementaciones del dashboard de estudiante — CORREGIDO

- **Estado:** Corregido el 08/12/2026.
- **Problema:** coexistían `resources/js/pages/dashboard/student.tsx` (legacy, ya sin renderizar) y `resources/js/pages/student/dashboard/index.tsx`. Además `DashboardController::studentDashboard()` ignoraba su parámetro `$user` y volvía a llamar `request()`.
- **Corrección:** se eliminó la página legacy `resources/js/pages/dashboard/student.tsx` y se simplificó `DashboardController` para delegar directamente en `Student\DashboardController::index($request)`, eliminando el método privado con el parámetro sin uso.
- **Archivos:** `resources/js/pages/dashboard/student.tsx` (eliminado), `app/Http/Controllers/DashboardController.php`
- **Verificación:** búsqueda sin referencias en `app/`, `routes/` y `resources/js/`; `npm run types:check`, `npm run build`, `vendor/bin/pint --dirty --format agent` y `php artisan test --compact`.

### P-05 · `login-modal.tsx` quedó sin uso — CORREGIDO

- **Estado:** Corregido el 08/12/2026.
- **Problema:** el acceso navegaba a `/login`, pero `resources/js/components/landing/login-modal.tsx` seguía en el proyecto sin ninguna importación.
- **Corrección:** se eliminó el componente legacy sin reemplazo porque la página `/login` ya cubre el flujo de autenticación.
- **Archivos:** `resources/js/components/landing/login-modal.tsx` (eliminado)
- **Verificación:** búsqueda sin referencias en `app/`, `routes/` y `resources/js/`; `npm run types:check`, `npm run build`, `vendor/bin/pint --dirty --format agent` y `php artisan test --compact`.

### P-11 · Páginas legacy sin uso — CORREGIDO

- **Estado:** Corregido el 08/12/2026.
- **Problema:** `resources/js/pages/welcome.tsx` y `resources/js/pages/dashboard.tsx` eran restos del starter kit sin rutas ni renders.
- **Corrección:** se eliminaron ambas páginas y se retiró la referencia residual `name === 'welcome'` del resolvedor de layout en `resources/js/app.tsx`.
- **Archivos:** `resources/js/pages/welcome.tsx` (eliminado), `resources/js/pages/dashboard.tsx` (eliminado), `resources/js/app.tsx`
- **Verificación:** búsqueda sin referencias en `app/`, `routes/` y `resources/js/`; `npm run types:check`, `npm run build`, `vendor/bin/pint --dirty --format agent` y `php artisan test --compact`.

## Resumen de verificación final

| Comprobación                             | Resultado                                                                                                                    |
| ---------------------------------------- | ---------------------------------------------------------------------------------------------------------------------------- |
| `php artisan test --compact`             | 373 pruebas · 373 aprobadas · 3712 aserciones                                                                                |
| `npm run types:check`                    | Sin errores                                                                                                                  |
| `vendor/bin/pint --dirty --format agent` | Sin cambios pendientes                                                                                                       |
| `npm run build`                          | Compilación correcta                                                                                                         |
| Navegación manual                        | Landing → `/login` → `/definir-contrasena` → panel del estudiante · `/preinscripcion` → seguimiento → bandeja administrativa |

### P-14 · Ruta comodín admin/{module} restringida · CORREGIDO

- **Estado:** Corregido el 06/12/2026.
- **Problema:** la ruta comodín capturaba cualquier segmento bajo `administracion/panel/`.
- **Corrección:** se restringió con `->whereIn('module', AdminModuleCatalog::keys())` y se mantuvo al final del grupo.
- **Archivos:** `routes/admin.php`
- **Verificación:** `php artisan route:list`, `npm run types:check`, `php artisan test --compact` (605/5744).

### P-03 · Datos simulados en el dashboard del estudiante — CORREGIDO

- **Estado:** Corregido el 15/12/2026.
- **Problema:** `Student\DashboardController` inyectaba dos trámites de ejemplo y mezclaba los guardados en sesión con datos ficticios.
- **Corrección:** se eliminó el arreglo `tramites` de ejemplo y la lectura de `session('student_tramites')`; la página `/dashboard/estudiante/tramites` ahora se renderiza con `StudentProcedureController` desde `procedure_requests`.
- **Archivos:** `app/Http/Controllers/Student/DashboardController.php`, `app/Http/Controllers/Student/StudentProcedureController.php`, `resources/js/components/student/modules/MyProcedures.tsx`
- **Verificación:** `tests/Feature/ProcedureRequestTest.php`, `npm run types:check`, `npm run build`, `vendor/bin/pint --dirty --format agent` y `php artisan test --compact`.

### P-07 · Trámites guardados en sesión — CORREGIDO

- **Estado:** Corregido el 15/12/2026.
- **Problema:** las solicitudes vivían en `session('student_tramites')`; se perdían al cerrar sesión y no llegaban al personal administrativo.
- **Corrección:** se creó la tabla `procedure_requests` con código de seguimiento `TRA-AAAA-000001`, estados, fechas, responsable y observaciones; se añadió la bandeja de Control de Estudios en `/administracion/panel/tramites`, la emisión del documento oficial en `constancias/` y la notificación por correo al estudiante.
- **Archivos:** `database/migrations/2026_12_15_000000_create_procedure_requests_table.php`, `app/Models/ProcedureRequest.php`, `app/Http/Controllers/Student/StudentProcedureController.php`, `app/Http/Controllers/Admin/AdminProcedureController.php`, `app/Mail/ProcedureRequestStatusChanged.php`, `resources/js/pages/admin/procedures/index.tsx`
- **Verificación:** `tests/Feature/ProcedureRequestTest.php` (persistencia, aislamiento, bandeja por sede, emisión y descarga), `php artisan migrate --force`, `php artisan wayfinder:generate --with-form`, `npm run types:check`, `npm run build` y `php artisan test --compact`.

### P-10 · Sin pruebas para el portal estudiantil nuevo — CORREGIDO

- **Estado:** Corregido el 15/12/2026.
- **Problema:** el flujo de creación de trámites del portal estudiantil no tenía cobertura automatizada.
- **Corrección:** se agregó `tests/Feature/ProcedureRequestTest.php`, que cubre la creación con y sin adjunto, la secuencia de códigos, el aislamiento entre estudiantes, la resolución por Control de Estudios filtrada por sede, la emisión del PDF en `constancias/` y la descarga segura del documento.
- **Archivos:** `tests/Feature/ProcedureRequestTest.php`
- **Verificación:** `php artisan test --compact tests/Feature/ProcedureRequestTest.php`.

### P-20 · Suite completa falla de forma intermitente en pruebas de filesystem — CORREGIDO

- **Estado:** Corregido el 16/12/2026.
- **Problema:** en la ejecución completa de la suite, pruebas que dependen del disco
  `local` fallaban de forma intermitente y con víctimas distintas en cada corrida
  (descarga de respaldo → 302, renombrado físico de carpeta al corregir cédula, bandera
  `missing` de la papelera, tamaño de archivo al descargar un documento), pero los
  mismos archivos pasaban al ejecutarlos en aislado. Causa raíz: `Storage::fake()` usa
  raíces físicas **compartidas** (`storage/framework/testing/disks/<disco>`) y las
  **limpia en cada llamada**; cuando dos procesos ejecutan pruebas a la vez (agentes en
  paralelo, corridas del IDE), un proceso borra los archivos fake del otro a mitad de
  prueba y las aserciones de filesystem fallan al azar. Además, la resolución de discos
  de respaldos (`BACKUPS_DISK=b2_backups` en `.env`) podía dirigir flujos de prueba a
  los buckets reales de Backblaze B2.
- **Corrección:** en `tests/Pest.php` se asigna un `TEST_TOKEN` por proceso
  (`getmypid()`), de modo que cada `Storage::fake()` usa raíces únicas por proceso
  (`disks/<disco>_test_<pid>`) y dos suites concurrentes ya no se pisan; el `beforeEach`
  global fakea además los discos operativos `local`, `public`, `backup` y
  `b2_documents` (se preserva `b2_backups` sin fakear porque
  `AdminDatabaseManagerTest` necesita el disco real sin credenciales para afirmar el
  mensaje de error) y fija `backup_disk`/`file_backups_storage_mode` en `local`
  explícito para que la resolución de discos no dependa del `.env` (los modos de
  documentos y respaldos de BD conservan su cadena de fallback por config, que es
  determinista en pruebas). Se limpiaron los residuos de `storage/framework/testing/disks`;
  los archivos de `storage/app/public` (imágenes de noticias, foto de profesora) son
  datos reales de desarrollo y no se tocaron.
- **Archivos:** `tests/Pest.php`
- **Verificación:** `vendor/bin/pint --dirty --format agent` sin cambios pendientes y
  `php artisan test --compact` ejecutado **2 veces seguidas** en verde: 686/686
  (6664 aserciones, 580 s) en ambas corridas.
