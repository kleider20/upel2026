# 03 Â· MÃ³dulos pendientes

Funcionalidades que **todavÃ­a no existen** o que solo estÃ¡n representadas de forma
parcial. Se ordenan por prioridad sugerida.

## Prioridad alta

> La numeraciÃ³n conserva los identificadores originales; los nÃºmeros ausentes
> corresponden a mÃ³dulos ya completados y documentados en
> [`02-modulos-actuales.md`](./02-modulos-actuales.md).

### 2. CRUD administrativo real

**Estado:** parcial. **Carreras** y **materias** ya tienen CRUD completo con validaciÃ³n
(`CareerRequest`, `SubjectRequest`), bÃºsqueda, paginaciÃ³n y pruebas
(`AdminCareerTest`, `AdminSubjectTest`). **Profesores** ya permite crear y editar cuentas
y perfiles, asignar varias materias y ofrecer esos docentes en los horarios. **Estudiantes**
ya tiene perfil, ediciÃ³n y eliminaciÃ³n permanente exclusivos del administrador; falta el
alta desde el panel. Programas y usuarios siguen en solo lectura.
**Falta:**

- Alta de estudiantes y baja de profesores.
- Formularios de alta, ediciÃ³n y baja para programas y usuarios.
- Validaciones con `FormRequest`.
- EliminaciÃ³n lÃ³gica o restricciÃ³n por integridad referencial.
- Historial de cambios y confirmaciÃ³n de acciones destructivas.
- Extender paginaciÃ³n, bÃºsqueda y filtros del lado del servidor al resto de mÃ³dulos.

Los permisos `*.manage` ya existen; los consumen los flujos de carreras, materias, profesores
y **admisiones** (`AdminAdmissionController`).

### 3. GestiÃ³n financiera operativa

**Estado:** el mÃ³dulo `finance` solo lista pagos sembrados.
**Falta:**

- Registrar pagos manualmente y conciliar pagos.
- Generar recibos y estados de cuenta en PDF.
- Configurar conceptos, montos y vencimientos por perÃ­odo.
- Marcar pagos vencidos automÃ¡ticamente (tarea programada).
- IntegraciÃ³n con pasarela de pago para inscripciones y mensualidades.
- Notificaciones de cobranza.

### 23. Instalador multi-sede y aislamiento por nÃºcleo

**Estado:** parcial. Sin instalador: `/setup` eliminado; arranque con
`php artisan migrate` + `php artisan db:seed --class=CoreSeeder` + `php artisan superadmin:create`.
GeografÃ­a completa `estado â†’ municipio â†’ parroquia` (25 estados, 335 municipios, 1091
parroquias) sembrada desde `EstadosSeeder` (`database/seeders/Estados/`); `nucleos.estado_id`,
`nucleos.municipio_id`, `nucleos.parroquia_id`; `estados.principal_nucleo_id`; `tipo`/
`nucleo_padre_id` eliminados. CRUD de sedes `/admin/dashboard/nucleos` (`nucleos.manage`)
con unicidad y cÃ³digo/slug automÃ¡tico; alta de decano con contraseÃ±a temporal de un solo
uso. Siguen pendientes la oferta por perÃ­odo, carreras/materias globales, uniques con
`nucleo_id` y los traslados. Completa el aislamiento por sede iniciado en el mÃ³dulo 18 de
[`02-modulos-actuales.md`](./02-modulos-actuales.md).

**DecisiÃ³n de infraestructura:** **una sola aplicaciÃ³n, una sola base de datos y un solo
bucket S3**. No se despliega una app por sede ni se comparte la base entre instalaciones.
Agregar una sede es una operaciÃ³n del panel administrativo, no una reinstalaciÃ³n.

**Instalador (`/install`):**

- `/setup` se sustituye por `/install`, protegido por un **token de un solo uso** y un
  **lock de instalaciÃ³n** que impide reejecutarlo cuando ya existe una sede.
- Pasos: verificar PHP/extensiones y conexiÃ³n a la base, validar credenciales del bucket,
  capturar los datos de la sede inicial (estado, municipio, parroquia, cÃ³digo y slug) y
  crear **solo el decano de esa sede**.
- El **superadministrador se crea por CLI** (comando dedicado), nunca desde el navegador.
- Sin seeders de demostraciÃ³n: la instalaciÃ³n nueva no crea estudiantes, admisiones ni
  noticias de ejemplo. `DatabaseSeeder` debe separar datos mÃ­nimos de datos demo.
- Si la instalaciÃ³n falla a mitad de camino, el lock debe liberarse de forma segura y el
  token no debe reutilizarse.

**GeografÃ­a:**

- JerarquÃ­a `estado â†’ municipio â†’ parroquia`; **23 estados + Distrito Capital = 24**.
- El seeder de parroquias se genera al implementar el mÃ³dulo; no se transcribe a mano en
  la documentaciÃ³n.
- `nucleos` referencia estado, municipio y parroquia; `nucleo_id` **siempre** apunta a
  `nucleos.id`, nunca al estado.

**Modelo multi-sede:**

- `careers` y `subjects` son catÃ¡logo **global**: dejan de usar `BelongsToNucleo` para que
  el pensum se vea en todas las sedes.
- La oferta se administra por sede. `career_offerings` sigue siendo el programa y se le
  aÃ±ade la tabla hija `career_offering_periods` (`career_offering_id`,
  `academic_period_id`, `is_active`, `capacity?`) para pausar o reanudar carreras por
  perÃ­odo.
- `estados` incorpora `principal_nucleo_id` para garantizar **un solo nÃºcleo principal por
  estado**; se eliminan `tipo` y `nucleo_padre_id`.
- Los `unique` deben incluir `nucleo_id` en `schedules`, `career_offerings` y
  `classrooms.code`. El unique de `admissions` `(id_number, period_year)` se deja como
  estÃ¡ por ahora.
- Los cÃ³digos y slugs de sede deben ser Ãºnicos: dos sedes Â«LGÂ» usan `LG-01`/`LG-02` y
  slugs como `lg-01-macuto`.

**Traslados:**

- El traslado inmediato actual se conserva como herramienta de control de estudios.
- La solicitud con aprobaciones es trabajo futuro. El cambio de sede aplica al perÃ­odo
  siguiente y exige que la sede destino **oferte la carrera** del estudiante.

**Criterios de aceptaciÃ³n:**

- [ ] Una instalaciÃ³n nueva se completa desde `/install` sin seeders demo y crea solo el
      decano de la sede; el superadministrador nace por CLI.
- [ ] El token y el lock impiden reinstalar o reutilizar el asistente.
- [ ] GeografÃ­a completa `estado â†’ municipio â†’ parroquia` con 24 estados.
- [ ] Carreras y materias globales visibles en todas las sedes; oferta y perÃ­odos por sede.
- [ ] Uniques con `nucleo_id` y un solo nÃºcleo principal por estado.
- [ ] Agregar una sede desde el panel no requiere tocar `.env` ni reinstalar.
- [ ] Pruebas de instalaciÃ³n, aislamiento, oferta por perÃ­odo y traslado entre sedes.

**Dependencias recomendadas:** definir primero el esquema de geografÃ­a y el comando de
superadministrador; despuÃ©s el instalador y la pantalla de alta de sedes.

## Prioridad media

### 6. CMS de noticias, eventos y banners

**Estado:** parcial. Ya se gestionan desde el panel las diapositivas del hero y las
noticias de la landing, con vista previa en vivo, listado pÃºblico paginado y filtrable,
visibilidad pÃºblica/privada/ambas, publicaciÃ³n programada, galerÃ­a de imÃ¡genes con
portada y borrado automÃ¡tico al aÃ±o
(secciones 14 y 15 de
[`02-modulos-actuales.md`](./02-modulos-actuales.md)). Siguen pendientes el resto de
entidades y funciones del CMS.
**Falta:**

- Tablas `categories` y `media` (las noticias ya usan `news_posts`).
- Borradores con control de versiones.
- Destacados.

### 7. GestiÃ³n de cursos, talleres y postgrados

**Estado:** catÃ¡logo informativo en la landing y en el portal del graduado.
**Falta:**

- InscripciÃ³n a cursos y talleres con cupo y pago.
- AdmisiÃ³n de especializaciones, maestrÃ­as y doctorados.
- Requisitos, cronograma y documentaciÃ³n por programa.
- Panel del participante con materiales y certificados.
- EmisiÃ³n de certificados.

### 8. Notificaciones y correo transaccional

**Estado:** parcial. Las admisiones ya envÃ­an `AdmissionReceived`, `AdmissionStatusChanged`
(que cubre la preinscripciÃ³n aprobada) y `AdmissionConverted`, todos en cola. El portal
estudiantil ya tiene campana con popover propio, insignia circular en Â«Mis TrÃ¡mitesÂ»
y notificaciones en base de datos cuando Control de Estudios atiende un trÃ¡mite
(`ProcedureRequestStatusChangedNotification`); la actividad reciente del dashboard mezcla
admisiÃ³n, notas, horario y trÃ¡mites con tiempo relativo real. La campana y las insignias de
ambos portales se refrescan cada 12 s mientras la pestaÃ±a estÃ¡ visible
(`use-realtime-badges.ts`). El portal administrativo ya tiene una campana, badges en el menÃº y en el
listado de estudiantes y un panel en el dashboard para las solicitudes de revisiÃ³n que los
estudiantes envÃ­an desde su perfil (documentos recargados), sin persistir un historial de
avisos leÃ­dos. Las plantillas de correo y el marco institucional (encabezado/pie) ya son
configurables desde BD con editor y vista previa (`/administracion/panel/plantillas-correo`);
ver mÃ³dulo 16 en `02-modulos-actuales.md`.
**Falta:**

- Plantillas/eventos adicionales para notas publicadas y pagos recibidos (el editor ya permite
  crear/ajustar plantillas existentes).
- Ampliar el centro de avisos a otros eventos (notas y pagos, ademÃ¡s de trÃ¡mites y horario).
- Preferencias de notificaciÃ³n por usuario.
- Cola de trabajos dedicada para envÃ­os masivos.

### 17. Correo institucional (componer, envÃ­o masivo y bandeja de entrada)

**Estado:** idea analizada (sesiÃ³n grill-me), no iniciada. Complementa â€”no duplicaâ€” el mÃ³dulo 8
(Â«Notificaciones y correo transaccionalÂ»): el objetivo es un **apartado de correo dentro del
panel** para que la instituciÃ³n **redacte** y **envÃ­e** correos a **correos personales** y
pueda **ver correos dentro del proyecto**, no solo recibir notificaciones automÃ¡ticas por
evento.

**ConclusiÃ³n de anÃ¡lisis:**
- **Es posible**, pero son **dos sub-mÃ³dulos + una plantilla**. La skill `react-email` **solo**
  renderiza plantillas HTML; **no** envÃ­a, **no** recibe, **no** compone, **no** selecciona
  destinatarios y **no** es transporte. Un componente React en `resources/js/pages/mail`
  sirve para el **componedor**, no para el email; el correo saliente no necesita react-email.
  Skill `react-email` **no estÃ¡ instalada**.
- **Salida (sÃ­ con el stack actual):** Laravel Mail + `Notifiable` (`app/Models/User.php` ya lo
  usa); `spatie/laravel-permission` (`HasRoles`) para gating; destino correo personal
  `StudentProfile::personal_email` (nulable) y `User::email`; **`ProfessorProfile` no tiene
  email propio**; origen institucional `MAIL_FROM_*`. El envÃ­o masivo usa la cola dedicada del
  mÃ³dulo 8 (`ShouldQueue`, worker, batching).
- **Transporte real pendiente:** hoy `.env.example` tiene `MAIL_MAILER=log` y sin Resend; sin
  cambiar a `smtp` o proveedor API (`resend`/`mailgun`/`ses`/`postmark`) no sale ningÃºn correo.
- **Entrada (no nativa en Laravel):** no hay inbound; requiere proveedor de correo entrante con
  **webhook firmado** (Resend Inbound, Postmark Inbound, Mailgun Routes, AWS SES inbound,
  Cloudflare Email Workers), endpoint `POST`, verificaciÃ³n, tablas `emails`/`email_attachments`,
  `storage`, HTTPS pÃºblico. No confundir con `mailpit`/`log` local (solo salida).
- **Plantilla:** Blade `<x-mail::message>` (p. ej.
  `resources/views/mail/admissions/converted.blade.php`, `app/Mail/AdmissionConverted.php`) ya
  funciona; `react-email` es **opcional** (`@react-email/*` + render a HTML `->html(...)`), no
  reemplaza transporte ni inbound.

**Sub-mÃ³dulo A Â· Componer y enviar (salida):**
- **Archivo:** `app/Http/Controllers/Admin/...`, `app/Mail/...`, `app/Notifications/...`,
  `app/Http/Requests/...`
- **Rutas:** `routes/admin.php`
- **Frontend:** `resources/js/pages/mail/...` (Inertia + shadcn)
- **Regla de negocio:** `students|professors|all|student:id|professor:id` resueltos contra DB;
  origen `User::email`, destino `personal_email`/`User::email`; enviar en cola; permiso.
- **Pruebas:** `tests/Feature/...`

**Sub-mÃ³dulo B Â· Bandeja (ver enviados / recibir entrada):**
- **Tablas propuestas:** `emails`, `email_attachments`
- **Webhook:** proveedor inbound + verificaciÃ³n de firma
- **Frontend:** inbox/lista + vista del mensaje

**Preguntas abiertas (definen el esfuerzo ~10Ã—):** Â¿solo **componer de salida** o **bandeja
con correo entrante**? Â¿Bandeja **propia** de enviados vs. correo externo al proyecto? Â¿Se
reutiliza la skill `react-email` para plantillas institucionales?

### 9. Reportes y exportaciones

**Falta:**

- ExportaciÃ³n a PDF/Excel de listados administrativos.
- Actas de notas por materia y perÃ­odo.
- RÃ©cord acadÃ©mico oficial y constancia de estudios reales.
- Reportes de rendimiento por carrera, materia y docente.
- Indicadores de deserciÃ³n, aprobaciÃ³n y promedio institucional.

### 10. PerÃ­odos acadÃ©micos y cierre de perÃ­odo

**Estado:** parcial. Ya existen la tabla `academic_periods`, el modelo
`AcademicPeriod` y su siembra (`AcademicSeeder`); no hay administraciÃ³n ni lÃ³gica de
apertura/cierre.
**Falta:**

- CRUD de `academic_periods` con apertura y cierre.
- Ventanas de inscripciÃ³n y carga de notas por perÃ­odo.
- Bloqueo de notas al cerrar el perÃ­odo.
- CÃ¡lculo de Ã­ndice acadÃ©mico por estudiante y perÃ­odo.

### 11. Portal del profesor ampliado

**Estado:** parcial. Ya existe la pÃ¡gina editable de perfil docente (`/dashboard/profesor/perfil`),
con foto tipo carnet, cargo, tÃ­tulo acadÃ©mico, departamento y reseÃ±a publicados en la landing.
**Falta:**

- GestiÃ³n de materiales y anuncios por materia.
- Lista de estudiantes con historial acadÃ©mico.
- Carga masiva de notas (CSV/Excel).
- Asistencia y planificaciÃ³n de clases.

### 12. Portal del graduado ampliado

**Falta:**

- ActualizaciÃ³n de datos profesionales y de contacto.
- Solicitud de constancias de egresado.
- Seguimiento de estudios de postgrado.
- Bolsa de trabajo o registro de egresados.

## Prioridad baja

### 13. Seguridad avanzada

- Exigir 2FA a todos los roles administrativos.
- Passkeys dentro de la nueva pÃ¡gina de login (hoy existe el backend, pero la pÃ¡gina
  rediseÃ±ada no muestra el acceso por passkey).
- Registro de auditorÃ­a de accesos y acciones sensibles.
- PolÃ­tica de expiraciÃ³n y complejidad de contraseÃ±as por rol.

### 14. Experiencia y calidad

**Estado:** parcial. La landing ya tiene `LandingErrorBoundary`, navegaciÃ³n por teclado y
`aria-*`; existen estado vacÃ­o (`portal/empty-state.tsx`) y esqueleto (`ui/skeleton.tsx`).
**Falta:**

- Pruebas de extremo a extremo (Playwright o Dusk) para login, portales y notas.
- AuditorÃ­a de accesibilidad (WCAG 2.1 AA) completa y navegaciÃ³n solo con teclado en los
  portales.
- RevisiÃ³n responsive en dispositivos reales.
- Extender estados vacÃ­os, esqueletos de carga y manejo de errores homogÃ©neo al resto de
  pÃ¡ginas.
- InternacionalizaciÃ³n (espaÃ±ol/inglÃ©s) si se requiere.

### 15. Infraestructura y despliegue

**Estado:** parcial. GitHub Actions (`.github/workflows/tests.yml` â†’ `composer ci:check`)
ejecuta `vp check`, `npm run types:check` y Pest en cada push a `main` y en cada PR.
**Falta:**

- Definir entorno de producciÃ³n y base de datos definitiva (hoy SQLite local).
- AÃ±adir Pint al pipeline de CI.
- Backups, monitoreo y alertas.
- DocumentaciÃ³n de despliegue en Laravel Cloud o servidor propio.

### 16. API e integraciones

- API versionada para futuras apps mÃ³viles.
- IntegraciÃ³n con sistemas de pago y con el Ministerio de EducaciÃ³n.
- ExportaciÃ³n/importaciÃ³n con sistemas acadÃ©micos existentes.

## Dependencias recomendadas

1. Completar **CRUD administrativo** antes de los reportes (necesitan datos confiables).
2. Persistir **trÃ¡mites** antes de generar documentos oficiales.
3. Implementar **perÃ­odos acadÃ©micos** antes del cierre de notas y del Ã­ndice acadÃ©mico.
4. Completar el **pago de la inscripciÃ³n** (Ãºnico pendiente del mÃ³dulo de admisiÃ³n): la
   matrÃ­cula en lÃ­nea ya selecciona las materias del siguiente perÃ­odo y emite la planilla
   sobre las solicitudes convertidas en estudiantes.
