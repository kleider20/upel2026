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

**Estado:** `Student\TramiteController` guarda las solicitudes **en sesión**; se pierden
al cerrar sesión.
**Falta:**

- Tabla `tramites` con estado, fechas, responsable y observaciones.
- Flujo administrativo: recibido → en proceso → listo → entregado.
- Generación de PDF con firma digital y código de verificación.
- Notificación al estudiante cuando el documento esté listo.
- Historial descargable.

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
estudiantil ya tiene una campana para el evento de publicación de horarios (módulo de
horarios, implementado en `02-modulos-actuales.md`). El portal administrativo ya tiene una campana, badges en el menú y en el
listado de estudiantes y un panel en el dashboard para las solicitudes de revisión que los
estudiantes envían desde su perfil (documentos recargados), sin persistir un historial de
avisos leídos.
**Falta:**

- Plantillas institucionales para el resto de eventos (bienvenida, notas publicadas, pago
  recibido, trámite listo).
- Ampliar el centro de avisos a otros eventos.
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
