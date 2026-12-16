# 03 · Módulos pendientes

Funcionalidades que **todavía no existen** o que solo están representadas de forma
parcial. Se ordenan por prioridad sugerida.

## Prioridad alta

> La numeración conserva los identificadores originales; los números ausentes
> corresponden a módulos ya completados y documentados en
> [`02-modulos-actuales.md`](./02-modulos-actuales.md).

### 2. CRUD administrativo real

**Estado:** parcial. **Carreras** y **materias** ya tienen CRUD completo con validación
(`CareerRequest`, `SubjectRequest`), búsqueda, paginación y pruebas
(`AdminCareerTest`, `AdminSubjectTest`). **Profesores** ya permite crear y editar cuentas
y perfiles, asignar varias materias y ofrecer esos docentes en los horarios. **Estudiantes**
ya tiene perfil, edición y eliminación permanente exclusivos del administrador; falta el
alta desde el panel. Programas y usuarios siguen en solo lectura.
**Falta:**

- Alta de estudiantes y baja de profesores.
- Formularios de alta, edición y baja para programas y usuarios.
- Validaciones con `FormRequest`.
- Eliminación lógica o restricción por integridad referencial.
- Historial de cambios y confirmación de acciones destructivas.
- Extender paginación, búsqueda y filtros del lado del servidor al resto de módulos.

Los permisos `*.manage` ya existen; los consumen los flujos de carreras, materias, profesores
y **admisiones** (`AdminAdmissionController`).

### 3. Gestión financiera operativa

**Estado:** el módulo `finance` solo lista pagos sembrados.
**Falta:**

- Registrar pagos manualmente y conciliar pagos.
- Generar recibos y estados de cuenta en PDF.
- Configurar conceptos, montos y vencimientos por período.
- Marcar pagos vencidos automáticamente (tarea programada).
- Integración con pasarela de pago para inscripciones y mensualidades.
- Notificaciones de cobranza.

### 4. Trámites persistentes y documentos oficiales

**Estado:** parcial. Las solicitudes ya se persisten en `procedure_requests` con código de
seguimiento `TRA-AAAA-000001`, estado, fechas, responsable y observaciones; el estudiante
consulta su historial y descarga el soporte y el documento emitido, y Control de Estudios
atiende la bandeja con filtros por sede, estado, tipo y búsqueda por cédula/nombre/código
(ver [`02-modulos-actuales.md`](./02-modulos-actuales.md), sección 25). El administrador
adjunta el PDF oficial, que queda en la carpeta `constancias/` del expediente y se notifica
por correo al estudiante.
**Falta:**

- Generación automática del PDF oficial con firma digital y código de verificación
  institucional (hoy el documento se adjunta manualmente).
- Firma electrónica y verificación pública del documento emitido.

### 23. Instalador multi-sede y aislamiento por núcleo

**Estado:** parcial. Sin instalador: `/setup` eliminado; arranque con
`php artisan migrate` + `php artisan db:seed --class=CoreSeeder` + `php artisan superadmin:create`.
Geografía completa `estado → municipio → parroquia` (25 estados, 335 municipios, 1091
parroquias) sembrada desde `EstadosSeeder` (`database/seeders/Estados/`); `nucleos.estado_id`,
`nucleos.municipio_id`, `nucleos.parroquia_id`; `estados.principal_nucleo_id`; `tipo`/
`nucleo_padre_id` eliminados. CRUD de sedes `/admin/dashboard/nucleos` (`nucleos.manage`)
con unicidad y código/slug automático; alta de decano con contraseña temporal de un solo
uso. Siguen pendientes la oferta por período, carreras/materias globales, uniques con
`nucleo_id` y los traslados. Completa el aislamiento por sede iniciado en el módulo 18 de
[`02-modulos-actuales.md`](./02-modulos-actuales.md).

**Decisión de infraestructura:** **una sola aplicación, una sola base de datos y un solo
bucket S3**. No se despliega una app por sede ni se comparte la base entre instalaciones.
Agregar una sede es una operación del panel administrativo, no una reinstalación.

**Instalador (`/install`):**

- `/setup` se sustituye por `/install`, protegido por un **token de un solo uso** y un
  **lock de instalación** que impide reejecutarlo cuando ya existe una sede.
- Pasos: verificar PHP/extensiones y conexión a la base, validar credenciales del bucket,
  capturar los datos de la sede inicial (estado, municipio, parroquia, código y slug) y
  crear **solo el decano de esa sede**.
- El **superadministrador se crea por CLI** (comando dedicado), nunca desde el navegador.
- Sin seeders de demostración: la instalación nueva no crea estudiantes, admisiones ni
  noticias de ejemplo. `DatabaseSeeder` debe separar datos mínimos de datos demo.
- Si la instalación falla a mitad de camino, el lock debe liberarse de forma segura y el
  token no debe reutilizarse.

**Geografía:**

- Jerarquía `estado → municipio → parroquia`; **23 estados + Distrito Capital = 24**.
- El seeder de parroquias se genera al implementar el módulo; no se transcribe a mano en
  la documentación.
- `nucleos` referencia estado, municipio y parroquia; `nucleo_id` **siempre** apunta a
  `nucleos.id`, nunca al estado.

**Modelo multi-sede:**

- `careers` y `subjects` son catálogo **global**: dejan de usar `BelongsToNucleo` para que
  el pensum se vea en todas las sedes.
- La oferta se administra por sede. `career_offerings` sigue siendo el programa y se le
  añade la tabla hija `career_offering_periods` (`career_offering_id`,
  `academic_period_id`, `is_active`, `capacity?`) para pausar o reanudar carreras por
  período.
- `estados` incorpora `principal_nucleo_id` para garantizar **un solo núcleo principal por
  estado**; se eliminan `tipo` y `nucleo_padre_id`.
- Los `unique` deben incluir `nucleo_id` en `schedules`, `career_offerings` y
  `classrooms.code`. El unique de `admissions` `(id_number, period_year)` se deja como
  está por ahora.
- Los códigos y slugs de sede deben ser únicos: dos sedes «LG» usan `LG-01`/`LG-02` y
  slugs como `lg-01-macuto`.

**Traslados:**

- El traslado inmediato actual se conserva como herramienta de control de estudios.
- La solicitud con aprobaciones es trabajo futuro. El cambio de sede aplica al período
  siguiente y exige que la sede destino **oferte la carrera** del estudiante.

**Criterios de aceptación:**

- [ ] Una instalación nueva se completa desde `/install` sin seeders demo y crea solo el
      decano de la sede; el superadministrador nace por CLI.
- [ ] El token y el lock impiden reinstalar o reutilizar el asistente.
- [ ] Geografía completa `estado → municipio → parroquia` con 24 estados.
- [ ] Carreras y materias globales visibles en todas las sedes; oferta y períodos por sede.
- [ ] Uniques con `nucleo_id` y un solo núcleo principal por estado.
- [ ] Agregar una sede desde el panel no requiere tocar `.env` ni reinstalar.
- [ ] Pruebas de instalación, aislamiento, oferta por período y traslado entre sedes.

**Dependencias recomendadas:** definir primero el esquema de geografía y el comando de
superadministrador; después el instalador y la pantalla de alta de sedes.

## Prioridad media

### 6. CMS de noticias, eventos y banners

**Estado:** parcial. Ya se gestionan desde el panel las diapositivas del hero y las
noticias de la landing, con vista previa en vivo, listado público paginado y filtrable,
visibilidad pública/privada/ambas, publicación programada, galería de imágenes con
portada y borrado automático al año
(secciones 14 y 15 de
[`02-modulos-actuales.md`](./02-modulos-actuales.md)). Siguen pendientes el resto de
entidades y funciones del CMS.
**Falta:**

- Tablas `categories` y `media` (las noticias ya usan `news_posts`).
- Borradores con control de versiones.
- Destacados.

### 7. Gestión de cursos, talleres y postgrados

**Estado:** catálogo informativo en la landing y en el portal del graduado.
**Falta:**

- Inscripción a cursos y talleres con cupo y pago.
- Admisión de especializaciones, maestrías y doctorados.
- Requisitos, cronograma y documentación por programa.
- Panel del participante con materiales y certificados.
- Emisión de certificados.

### 8. Notificaciones y correo transaccional

**Estado:** parcial. Las admisiones ya envían `AdmissionReceived`, `AdmissionStatusChanged`
(que cubre la preinscripción aprobada) y `AdmissionConverted`, todos en cola. El portal
estudiantil ya tiene campana con popover propio, insignia circular en «Mis Trámites»
y notificaciones en base de datos cuando Control de Estudios atiende un trámite
(`ProcedureRequestStatusChangedNotification`); la actividad reciente del dashboard mezcla
admisión, notas, horario y trámites con tiempo relativo real. La campana y las insignias de
ambos portales se refrescan cada 12 s mientras la pestaña está visible
(`use-realtime-badges.ts`). El portal administrativo ya tiene una campana, badges en el menú y en el
listado de estudiantes y un panel en el dashboard para las solicitudes de revisión que los
estudiantes envían desde su perfil (documentos recargados), sin persistir un historial de
avisos leídos. Las plantillas de correo y el marco institucional (encabezado/pie) ya son
configurables desde BD con editor y vista previa (`/administracion/panel/plantillas-correo`);
ver módulo 16 en `02-modulos-actuales.md`.
**Falta:**

- Plantillas/eventos adicionales para notas publicadas y pagos recibidos (el editor ya permite
  crear/ajustar plantillas existentes).
- Ampliar el centro de avisos a otros eventos (notas y pagos, además de trámites y horario).
- Preferencias de notificación por usuario.
- Cola de trabajos dedicada para envíos masivos.

### 17. Correo institucional (componer, envío masivo y bandeja de entrada)

**Estado:** idea analizada (sesión grill-me), no iniciada. Complementa —no duplica— el módulo 8
(«Notificaciones y correo transaccional»): el objetivo es un **apartado de correo dentro del
panel** para que la institución **redacte** y **envíe** correos a **correos personales** y
pueda **ver correos dentro del proyecto**, no solo recibir notificaciones automáticas por
evento.

**Conclusión de análisis:**
- **Es posible**, pero son **dos sub-módulos + una plantilla**. La skill `react-email` **solo**
  renderiza plantillas HTML; **no** envía, **no** recibe, **no** compone, **no** selecciona
  destinatarios y **no** es transporte. Un componente React en `resources/js/pages/mail`
  sirve para el **componedor**, no para el email; el correo saliente no necesita react-email.
  Skill `react-email` **no está instalada**.
- **Salida (sí con el stack actual):** Laravel Mail + `Notifiable` (`app/Models/User.php` ya lo
  usa); `spatie/laravel-permission` (`HasRoles`) para gating; destino correo personal
  `StudentProfile::personal_email` (nulable) y `User::email`; **`ProfessorProfile` no tiene
  email propio**; origen institucional `MAIL_FROM_*`. El envío masivo usa la cola dedicada del
  módulo 8 (`ShouldQueue`, worker, batching).
- **Transporte real pendiente:** hoy `.env.example` tiene `MAIL_MAILER=log` y sin Resend; sin
  cambiar a `smtp` o proveedor API (`resend`/`mailgun`/`ses`/`postmark`) no sale ningún correo.
- **Entrada (no nativa en Laravel):** no hay inbound; requiere proveedor de correo entrante con
  **webhook firmado** (Resend Inbound, Postmark Inbound, Mailgun Routes, AWS SES inbound,
  Cloudflare Email Workers), endpoint `POST`, verificación, tablas `emails`/`email_attachments`,
  `storage`, HTTPS público. No confundir con `mailpit`/`log` local (solo salida).
- **Plantilla:** Blade `<x-mail::message>` (p. ej.
  `resources/views/mail/admissions/converted.blade.php`, `app/Mail/AdmissionConverted.php`) ya
  funciona; `react-email` es **opcional** (`@react-email/*` + render a HTML `->html(...)`), no
  reemplaza transporte ni inbound.

**Sub-módulo A · Componer y enviar (salida):**
- **Archivo:** `app/Http/Controllers/Admin/...`, `app/Mail/...`, `app/Notifications/...`,
  `app/Http/Requests/...`
- **Rutas:** `routes/admin.php`
- **Frontend:** `resources/js/pages/mail/...` (Inertia + shadcn)
- **Regla de negocio:** `students|professors|all|student:id|professor:id` resueltos contra DB;
  origen `User::email`, destino `personal_email`/`User::email`; enviar en cola; permiso.
- **Pruebas:** `tests/Feature/...`

**Sub-módulo B · Bandeja (ver enviados / recibir entrada):**
- **Tablas propuestas:** `emails`, `email_attachments`
- **Webhook:** proveedor inbound + verificación de firma
- **Frontend:** inbox/lista + vista del mensaje

**Preguntas abiertas (definen el esfuerzo ~10×):** ¿solo **componer de salida** o **bandeja
con correo entrante**? ¿Bandeja **propia** de enviados vs. correo externo al proyecto? ¿Se
reutiliza la skill `react-email` para plantillas institucionales?

### 9. Reportes y exportaciones

**Falta:**

- Exportación a PDF/Excel de listados administrativos.
- Actas de notas por materia y período.
- Récord académico oficial y constancia de estudios reales.
- Reportes de rendimiento por carrera, materia y docente.
- Indicadores de deserción, aprobación y promedio institucional.

### 10. Períodos académicos y cierre de período

**Estado:** parcial. Ya existen la tabla `academic_periods`, el modelo
`AcademicPeriod` y su siembra (`AcademicSeeder`); no hay administración ni lógica de
apertura/cierre.
**Falta:**

- CRUD de `academic_periods` con apertura y cierre.
- Ventanas de inscripción y carga de notas por período.
- Bloqueo de notas al cerrar el período.
- Cálculo de índice académico por estudiante y período.

### 11. Portal del profesor ampliado

**Estado:** parcial. Ya existe la página editable de perfil docente (`/dashboard/profesor/perfil`),
con foto tipo carnet, cargo, título académico, departamento y reseña publicados en la landing.
**Falta:**

- Gestión de materiales y anuncios por materia.
- Lista de estudiantes con historial académico.
- Carga masiva de notas (CSV/Excel).
- Asistencia y planificación de clases.

### 12. Portal del graduado ampliado

**Falta:**

- Actualización de datos profesionales y de contacto.
- Solicitud de constancias de egresado.
- Seguimiento de estudios de postgrado.
- Bolsa de trabajo o registro de egresados.

## Prioridad baja

### 13. Seguridad avanzada

- Exigir 2FA a todos los roles administrativos.
- Passkeys dentro de la nueva página de login (hoy existe el backend, pero la página
  rediseñada no muestra el acceso por passkey).
- Registro de auditoría de accesos y acciones sensibles.
- Política de expiración y complejidad de contraseñas por rol.

### 14. Experiencia y calidad

**Estado:** parcial. La landing ya tiene `LandingErrorBoundary`, navegación por teclado y
`aria-*`; existen estado vacío (`portal/empty-state.tsx`) y esqueleto (`ui/skeleton.tsx`).
**Falta:**

- Pruebas de extremo a extremo (Playwright o Dusk) para login, portales y notas.
- Auditoría de accesibilidad (WCAG 2.1 AA) completa y navegación solo con teclado en los
  portales.
- Revisión responsive en dispositivos reales.
- Extender estados vacíos, esqueletos de carga y manejo de errores homogéneo al resto de
  páginas.
- Internacionalización (español/inglés) si se requiere.

### 15. Infraestructura y despliegue

**Estado:** parcial. GitHub Actions (`.github/workflows/tests.yml` → `composer ci:check`)
ejecuta `vp check`, `npm run types:check` y Pest en cada push a `main` y en cada PR.
**Falta:**

- Definir entorno de producción y base de datos definitiva (hoy SQLite local).
- Añadir Pint al pipeline de CI.
- Backups, monitoreo y alertas.
- Documentación de despliegue en Laravel Cloud o servidor propio.

### 16. API e integraciones

- API versionada para futuras apps móviles.
- Integración con sistemas de pago y con el Ministerio de Educación.
- Exportación/importación con sistemas académicos existentes.

## Dependencias recomendadas

1. Completar **CRUD administrativo** antes de los reportes (necesitan datos confiables).
2. Persistir **trámites** antes de generar documentos oficiales.
3. Implementar **períodos académicos** antes del cierre de notas y del índice académico.
4. Completar el **pago de la inscripción** (único pendiente del módulo de admisión): la
   matrícula en línea ya selecciona las materias del siguiente período y emite la planilla
   sobre las solicitudes convertidas en estudiantes.
