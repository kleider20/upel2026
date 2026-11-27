# 06 · Auditoría del proyecto

> **Fecha:** 22 de noviembre de 2026.
> **Alcance:** revisión de código, rutas, permisos y documentación (`docs/01`–`docs/05`),
> complementada con dos auditorías independientes (seguridad y CRUD/funcionalidad).
> Solo lectura: **no se modificó ningún archivo durante la auditoría**.
> **Estado verificado en ese momento:** `php artisan test --compact` → 473 pruebas
> aprobadas, 4910 aserciones.

## Resumen ejecutivo

El núcleo de la plataforma —admisiones, portales por rol, horarios, notas y planes de
evaluación, aulas, noticias y banners— está bien construido y protegido: hay
autorización granular real en controladores y FormRequests, comprobaciones de
propiedad para evitar IDOR, validación de archivos y firmas con expiración en los
enlaces de admisión.

Lo que falta para considerar el proyecto «completamente funcional» se concentra en
cinco frentes:

1. **Seguridad operativa** (proxy confiable, contraseña inicial, middlewares y
   limitadores).
2. **Trámites y documentos oficiales** (no persisten y los botones son de demostración).
3. **Finanzas** (módulo de solo lectura sin pagos reales ni vencimientos).
4. **Catálogos y CRUD incompletos** (ofertas, períodos, planteles, programas, usuarios).
5. **Puesta en producción** (colas, cron, correo, seeders demo y documentación).

---

## Prioridad 0 · Crítico

| ID | Hallazgo | Evidencia | Corrección |
| -- | -------- | --------- | ---------- |
| A1 | **Proxy ilimitado → evasión del límite de intentos de login.** Al confiar en todos los proxies, un atacante puede rotar `X-Forwarded-For` y obtener una clave de throttling distinta en cada intento, burlando el límite de 5/minuto. | `bootstrap/app.php:22` (`trustProxies(at: '*')`); `app/Providers/FortifyServiceProvider.php:146-150` | Restringir `trustProxies(at: IP_del_balanceador)` o eliminarlo si no hay proxy; incluir hash de sesión en la clave del limitador. |
| M1 | **Contraseña inicial predecible y expuesta 60 días.** La contraseña inicial es la cédula, aparece en la página de seguimiento y se envía por correo; si el enlace firmado se filtra, da acceso directo. | `AdminAdmissionController.php:361-366`, `AdmissionController.php:324`, `config/admissions.php:49` | Generar contraseña aleatoria de un solo uso, enviarla solo por correo y quitar `initial_password` del payload Inertia. |
| P-03 / P-07 | **Trámites ficticios mezclados con reales y solicitudes que se pierden.** Si no hay sesión se inyectan dos trámites inventados; lo que envía el estudiante se guarda en `session('student_tramites')`, se pierde al cerrar sesión y nunca llega al administrador. | `Student\DashboardController.php:308-327`, `TramiteController.php:33,45` | Tabla `tramites` con estado, fechas, responsable y observaciones; flujo recibido → en proceso → listo → entregado; eliminar los ejemplos. |
| P-16 (ampliado) | **Tres botones que solo muestran `alert()` «Demo»:** constancia de estudios, constancia de notas y descarga de PDF de trámite. | `MiPerfil.tsx:230`, `MisCalificaciones.tsx:114`, `MisTramites.tsx:136` | Implementar endpoints de generación de PDF o retirar los botones. |
| Módulo 3 | **Finanzas no operativas.** El módulo solo calcula totales sobre pagos sembrados: no hay alta/edición, recibos ni marcado automático de vencidos (el estado `vencido` solo existe en seeders). | `AdminModuleController.php:261-297`, `Payment.php:50-68` | CRUD de pagos, conceptos y vencimientos por período, job diario que marque vencidos, recibos y estados de cuenta en PDF. |
| Infra | **Los correos transaccionales nunca salen en producción.** Hay tres mails en cola sobre `QUEUE_CONNECTION=database`, pero no hay worker ni cron documentados. | `.env.example:38`, `app/Mail/*`, `routes/console.php:11`, `composer.json:47-54` | Configurar `queue:work` (Supervisor) y `schedule:run` (cron); documentar SMTP real (hoy `MAIL_MAILER=log`). |

---

## Prioridad 1 · Alta

### Seguridad

- **M3 · Portal administrativo sin `verified` ni `password.defined`:** `routes/web.php:76`
  solo aplica `auth` + `EnsureAdminPortal`, mientras los otros portales usan los tres
  middlewares (`routes/web.php:249`). Una cuenta administrativa con correo sin verificar
  o contraseña temporal pendiente puede operar.
- **M2 · Credencial de administrador fija en el seeder:** `AdminSeeder.php:16,21`
  (`Admin12345!`) y `SyncsRolePermissions.php:128-145` no marcan `must_change_password`.
  Leer credenciales desde `.env`, impedir el seeder en producción y forzar el cambio.
- **M4 · Sin limitación de tasa en registro y recuperación de contraseña:**
  `config/fortify.php:117-121` y `FortifyServiceProvider.php:140-157` solo limitan
  login, 2FA, passkeys y verificación. `POST /register`, `/forgot-password` y
  `/reset-password` quedan sin throttle: permite registro masivo, inundación de correos
  y enumeración de cuentas.

### CRUD y funcionalidad

- **Módulo 2 / P-09 · Alta de estudiantes desde el panel:** hoy solo se pueden ver,
  editar y eliminar; la creación llega por conversión de admisión o seeders.
- **Catálogos sin gestión:**
  - `career_offerings`: no se pueden crear/editar modalidad, horario y turno desde el
    panel; si cambia una oferta se bloquean admisiones y horarios (`AcademicSeeder.php`).
  - `high_schools`: solo lectura y `firstOrCreate` público; sin CRUD administrativo.
  - `academic_periods`: el flag `is_active` grena convocatorias, planes y notas, pero
    solo se puede cambiar con seeder/tinker.
  - `programs` y `newsletter_subscribers`: se capturan correos y programas que nadie
    puede gestionar desde el panel.
- **Cursos de la landing estáticos:** `resources/js/data/courses.ts` es un arreglo fijo,
  desconectado del modelo `Program`.
- **Módulo 9 · Sin reportes ni exportaciones:** PDF/Excel de listados, actas de notas,
  récord oficial, constancias de estudios y reportes de rendimiento/deserción.

---

## Prioridad 2 · Media

### Seguridad y hardening

- **M5 · Sesión y entorno:** `config/session.php:172` deja `SESSION_SECURE_COOKIE` sin
  valor por defecto; `.env.example` tiene `APP_DEBUG=true` y
  `APP_URL=http://localhost:8000` (P-17). En producción fijar `APP_DEBUG=false`,
  `SESSION_SECURE_COOKIE=true` y `APP_URL` HTTPS.
- **B1 · Sin headers HTTP de seguridad:** no hay CSP, `X-Frame-Options`, `nosniff`,
  `Referrer-Policy` ni HSTS en `app/` ni `config/`.
- **B2 · Endpoint `POST /_boost/browser-logs` sin autenticación:** registrado por
  `vendor/laravel/boost/src/BoostServiceProvider.php:107-147` sin `auth` y sin CSRF;
  solo se habilita en local o con `debug=true`. Desactivar fuera de local.
- **Noticias privadas:** `LandingController.php:297-298` las muestra a cualquier usuario
  autenticado. Confirmar si es la intención (comunidad UPEL) o exigir un permiso.
- **B3 · Códigos de admisión secuenciales** (`ASP-2027-000001`): mitigados por la firma
  de las rutas (`routes/web.php:54-62`), pero recomendable usar un código opaco.

### Funcionalidad

- **P-06 / módulo 13 · Passkeys inaccesibles desde `/login`:** el backend y
  `components/passkey-verify.tsx` existen, pero la página rediseñada no los muestra.
- **P-13 · Listados administrativos sin paginación:** `AdminModuleController.php:74-78,
  133-136, 172-177, 215-219, 261-264` cargan todas las filas en memoria.
- **Módulos «actuales» que son solo lectura:** `finance`, `programs` y `users` se
  resuelven por el comodín y no ofrecen escritura, aunque el catálogo promete
  «Controla/Administra» (P-09).
- **Módulo 10 · Cierre de período académico:** falta CRUD de `academic_periods`, ventanas
  de inscripción y carga de notas por período, bloqueo al cerrar e índice académico.
- **Módulos 7, 11 y 12 · Portales ampliados:** materiales y anuncios por materia,
  asistencia, carga masiva CSV, inscripción a cursos y postgrados, constancias de
  egresado, seguimiento y bolsa de trabajo.
- **Módulo 8 · Notificaciones:** solo cubren admisiones y publicación de horarios;
  faltan bienvenida, notas publicadas, pago recibido, trámite listo, preferencias por
  usuario y cola dedicada para envíos masivos.
- **Módulo 6 · CMS parcial:** faltan `categories`, `media`, borradores con control de
  versiones y destacados.
- **P-15 · Respuesta ante rol incorrecto:** `Student\DashboardController.php:109-110`
  redirige a `/login` en vez de devolver `403`.

### Operación y despliegue

- `composer setup` no ejecuta `db:seed` ni `php artisan storage:link`: una instalación
  fresca queda sin cuentas ni imágenes (fotos, banners, galerías, documentos).
- Los seeders de demostración (13 usuarios, 15 planteles, pagos, noticias) se mezclan
  con datos de producción: separar por entorno.
- Falta definir entorno y base de datos definitiva (hoy SQLite local), backups,
  monitoreo, alertas y guía de despliegue (módulo 15).

---

## Prioridad 3 · Baja / deuda técnica

- **P-14 · Ruta comodín sin restricción:** `routes/web.php:246` (`GET admin/{module}`)
  captura cualquier segmento; añadir `whereIn()` con las claves del catálogo. La doc
  04 indica erróneamente la línea 30.
- **P-04, P-05, P-11 · Archivos legacy sin uso:** `welcome.tsx`, `dashboard.tsx`,
  `dashboard/student.tsx`, `components/landing/login-modal.tsx`,
  `components/portal/grade-modal.tsx`, `ui/toggle-group.tsx`.
- **P-10 · Sin tests para `student.tramites.store`**; finanzas y períodos tampoco tienen
  cobertura real.
- **Dependencias sin uso aparente:** `laravel/chisel`, `concurrently`,
  `@radix-ui/react-toggle-group`.
- **P-18 · Advertencia de build:** falta el paquete opcional `fontaine`.
- **Módulo 14 · Calidad:** sin pruebas E2E (Playwright/Dusk), auditoría WCAG 2.1 AA
  completa ni internacionalización.
- **Módulo 16 · Integraciones:** sin API versionada, pasarelas de pago, Ministerio de
  Educación ni intercambio con sistemas académicos externos.

---

## Inventario de CRUD por modelo

| Modelo | Estado real |
| ------ | ----------- |
| `Admission` | CRUD completo (público + administración, estados y conversión). |
| `AdmissionDocument` | Alta/borrado con enlace firmado y revisión administrativa. |
| `AdmissionStatusHistory` | Solo escritura automática y lectura en líneas de tiempo. |
| `AdmissionWindowSetting` / `EnrollmentWindowSetting` | Registro único, solo `PUT` administrativo. |
| `BannerSlide`, `Career`, `Classroom`, `NewsPost`, `ProfessorProfile`, `Schedule`, `Subject` | CRUD completo. |
| `CareerOffering` | **Solo siembra/lectura**; sin gestión de ofertas. |
| `Enrollment` | Creado por inscripción del estudiante y por el docente al calificar; administración solo lectura. |
| `EvaluationPlan` | Crear/listar/ver/borrar; **sin edición del encabezado**. |
| `EvaluationPlanItem`, `EvaluationPlanScore` | CRUD/actualización por el docente. |
| `HighSchool` | Solo autocompletado y `firstOrCreate`; sin CRUD administrativo. |
| `NewsletterSubscriber` | Solo alta pública; sin listado, exportación ni baja. |
| `Payment` | **Solo lectura** de datos sembrados. |
| `Program` | **Solo lectura**. |
| `StudentProfile` | Ver/editar/eliminar; **falta alta desde el panel**. |
| `User` | Cuentas por conversión y alta de profesores; módulo «Usuarios» de solo lectura. |
| Roles y permisos (Spatie) | CRUD completo. |
| `AcademicPeriod` | **Solo siembra/lectura**; sin administración ni apertura/cierre. |

---

## Hallazgos de seguridad en detalle

### Lo que está bien implementado

- No existen `app/Policies/` ni `Gate::define`, pero la autorización está centralizada en
  FormRequests y controladores con `abort_unless`: `UpdateAdmissionRequest.php:18-26`,
  `UpdateAdmissionStatusRequest.php:18-22`, `ReviewAdmissionDocumentRequest.php:16-20`,
  `CareerRequest.php:18-20`, `NewsPostRequest.php:15-17`,
  `StoreEvaluationPlanRequest.php:20-23`, `EvaluationPlanItemRequest.php:18-24`,
  `EvaluationPlanScoresRequest.php:14-20`.
- **IDOR estudiante:** `StudentDocumentController.php:129-137` verifica
  `converted_user_id`; `StudentNotificationController.php:21-25` usa
  `notifications()->whereKey()`; foto, horario e inscripciones filtran por el usuario
  autenticado.
- **IDOR docente:** `ProfessorGradeController.php:20-22` usa
  `ProfessorAssignments::teachesSubject()`; `ProfessorEvaluationPlanController.php:358-365`
  verifica el dueño del plan; ítems y notas lo comprueban en sus FormRequests.
- **Escalada de privilegios:** `AdminRoleController.php:365-453` bloquea asignar
  roles/permisos de sistema a no administradores y modificar cuentas protegidas.
- **Subidas de archivos:** `StoreAdmissionDocumentRequest.php:39-46` valida `file`,
  tamaño, `mimes`, `extensions` y `image` para la foto; disco privado en
  `config/filesystems.php:33-39`; `Admission::documentsDirectoryPath()` sanitiza la
  cédula (`app/Models/Admission.php:131-140`); descarga y preview comprueban propiedad;
  whitelist MIME en `AdmissionDocument.php:131-137`.
- **Inyección/XSS/mass assignment:** sin `eval`, `unserialize`, `dd/dump`,
  `exec/system/shell_exec`; cuatro usos de SQL raw con placeholders seguros;
  `dangerouslySetInnerHTML` solo en paginación de Laravel y SVG QR de 2FA; todos los
  modelos usan `#[Fillable(...)]` y `User.php:36-37` oculta contraseña y secretos 2FA.
- **Sesión y contraseñas:** Fortify valida el portal contra roles, limita intentos,
  ofrece 2FA y passkeys; política estricta en producción (`AppServiceProvider.php:45-52`);
  `DB::prohibitDestructiveCommands()` en producción (`:41-43`); CSRF activo; serialización
  JSON de sesión.

### Coherencia documentación ↔ código

- **Falso pendiente:** la baja de profesores **ya está implementada**
  (`routes/web.php:124`, `AdminProfessorController::destroy()`, `AdminProfessorTest.php`).
- **Falso pendiente:** Pint **ya está en CI**
  (`.github/workflows/tests.yml` → `composer ci:check` → `@test` → `@lint:check`).
- **P-09** afirma que los profesores siguen en solo lectura: ya tienen CRUD completo.
- **Cifras contradictorias:** 417 en `02-modulos-actuales.md`, 432 en `README.md` y 373
  en `05-correcciones-realizadas.md`; el número real al hacer la auditoría era 473.
- `02-modulos-actuales.md:30-31` dice que la ventana de preinscripción se administra
  desde `/admin/dashboard`, pero los paneles reales son `/admin/inscripciones` y
  `/admin/preinscripciones`.
- El encabezado de `02-modulos-actuales.md` dice «al 19 de noviembre» e incluye la
  sección 16 del 20 de noviembre.

---

## Orden recomendado de ejecución

1. Proxy confiable y credenciales (A1, M1, M2, M3, M4).
2. Persistencia de trámites y retirada de los botones demo (P-03, P-07, P-16).
3. Worker de colas y cron en producción (infra).
4. Módulo financiero operativo (módulo 3).
5. Catálogos sin CRUD y alta de estudiantes (módulos 2 y 10).
6. Hardening de sesión y headers, sincronización de documentación.
