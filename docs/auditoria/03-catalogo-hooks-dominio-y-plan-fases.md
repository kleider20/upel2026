# Auditoría 03 · Catálogo de hooks de dominio y plan por fases

> **Fecha:** 15 de diciembre de 2026.
> **Modo:** propuesta. **No se ejecutará código hasta la aprobación explícita del usuario.**
> **Depende de:** [`01-diagnostico-y-viabilidad-hooks.md`](./01-diagnostico-y-viabilidad-hooks.md)
> y [`02-arquitectura-access-y-sidebar-unificada.md`](./02-arquitectura-access-y-sidebar-unificada.md).

## 1. Catálogo de hooks de dominio propuestos

Cada hook encapsula el estado + acciones de un dominio que hoy vive repetido o incrustado en
páginas de 300–1000 líneas. Todos son delgados: leen props de Inertia y exponen `router` /
Wayfinder; la autorización sigue en backend.

| Hook (archivo) | Lógica que encapsula | Páginas/componentes que simplifica | ¿Consolidación backend asociada? |
| --- | --- | --- | --- |
| `use-access.ts` | `hasPermission`, `hasAnyPermission`, `hasRole`, `canAccess`, `isSuperAdmin` (documento 02). | Los 4 layouts y cualquier página que hoy lea `auth.user.permissions` a mano. | No. |
| `use-nav-filter.ts` | Filtro de nav por permisos/rol, badges por clave, enlace activo por prefijo (documento 02). | `admin-layout.tsx`, `professor-layout.tsx`, `student/Sidebar.tsx`, `app-layout.tsx`. | No. |
| `use-admissions.ts` | Lista/estado de admisiones (`Recibida`, `EnRevision`), acciones de revisión, contadores `admissions` + `documents`, diálogos de cambio de estatus. | `pages/admin/admissions/index.tsx` (460 líneas), `show.tsx`, `edit.tsx`. | Opcional: mover los contadores de `HandleInertiaRequests::adminBadges()` a `AdminBadgeService`. |
| `use-procedures.ts` | Trámites estudiantiles: filtro por `ProcedureRequestStatus`, stats (`pending`, `inProcess`), resolución/aprobación, badge `procedures`. | `pages/admin/procedures/index.tsx` (721 líneas), `student/procedures/*` (vista del estudiante con su propio conteo). | Opcional: `ProcedureStatusService` si los stats se replican en más vistas. |
| `use-document-directory.ts` | Explorador documental: árbol/ruta actual, subida, papelera y huérfanos (las 3 vistas comparten navegación y `router`), badges de pendientes. | `pages/admin/document-directory/index.tsx` (1003 líneas), `trash.tsx`, `orphans.tsx` (~1500 líneas en total). | Opcional: `DocumentDirectoryService` ya existe; exponer endpoints de navegación reutilizables si hace falta. |
| `use-backups.ts` | Disparo de respaldos (`backup:run --only-db` vía controlador), descarga ZIP protegida, polling de estado, diálogo de contraseña. | `pages/admin/backups/index.tsx` (275 líneas), `trash.tsx`, `file-backups/*`. | Opcional: `BackupService` ya centraliza; solo tipar las acciones. |
| `use-enrollment-window.ts` | Ventana de inscripción vista por el estudiante: `is_open`, `is_suspended`, fechas formateadas, visibilidad del ítem «Inscripción de Materias». | `student/Sidebar.tsx` (filtrado actual), `student/enrollments/*`, `dashboard` estudiantil. | **Recomendada:** extraer `HandleInertiaRequests::studentEnrollment()` a `App\Services\StudentEnrollmentStatusService` (elimina el mensaje de suspensión hardcodeado y unifica con `StudentEnrollmentController`). |
| `use-notifications.ts` | Campana y timeline: `unread_count`, ítems, marcar leídas, integración con `useRealtimeBadges` (12 s). | `admin-layout` (`ReviewNotifications`), `student-layout`, timeline del dashboard. | No (props `studentNotifications` ya compartidas). |
| `use-review-requests.ts` | Solicitudes de revisión (`adminReviewRequests`): `can_review`, `pending_students`, abrir expediente. | `admin-layout.tsx`, `ReviewNotifications`, dashboard admin. | No. |
| `use-grades-entry.ts` | Carga de notas docente: escala 1–20, validación de rango por fórmula, guardado por sección. | `pages/professor/*` (cargar-notas), modales de notas. | No (la fórmula ya vive en `Support\EvaluationPlanGrading`). |
| `use-two-factor-auth.ts` (existente) | Ya centraliza 2FA. | — | — |

**Criterio de inclusión:** solo se propone un hook cuando hay (a) lógica repetida en ≥ 2 vistas,
o (b) una página > 300 líneas con estado + acciones mezclados con presentación. No se crearán
hooks «por simetría».

---

## 2. Plan de ejecución por fases

> **Ninguna fase se ejecuta sin aprobación explícita.** Cada fase es independiente, termina en
> verde (`npm run types:check`, `php artisan test --compact`, `vendor/bin/pint --dirty --format
> agent`, `npm run build`) y puede detenerse ahí sin dejar el sistema a medias.
>
> **Estado: plan completado.** Las cinco fases fueron ejecutadas con aprobación del usuario
> (ver «Estado de ejecución» al final de este documento).

### Fase 1 · Fundación de acceso y navegación (impacto: alto, riesgo: bajo)

- **Qué:** crear `use-access.ts` y `use-nav-filter.ts` + configs `data/admin-nav.ts`,
  `data/professor-nav.ts`, `data/student-nav.ts`, `data/account-nav.ts` (documento 02).
- **Migra:** los 4 layouts/sidebar dejan de filtrar por su cuenta; badges por `badgeKey`
  estable (adiós a `item.title === 'Admisiones'`).
- **Impacto estimado:** −350 líneas duplicadas; un solo punto para el multi-rol docente+decano.
- **Verificación:** páginas de los 4 portales renderizan el mismo menú que hoy (comparación
  manual + test unitario del builder con usuario admin, docente, docente+decano y super_admin);
  suite completa en verde.

### Fase 2 · Limpieza de layouts (impacto: medio, riesgo: bajo)

- **Qué:** extraer `components/portal/portal-topbar.tsx` (header compartido con slots);
  eliminar `use-mobile-navigation.ts` si queda sin uso.
- **Impacto estimado:** −200 líneas; consistencia visual garantizada.
- **Verificación:** visual en claro/oscuro y móvil; suite en verde.

### Fase 3 · Hooks de dominio del portal administrativo (impacto: alto, riesgo: medio)

- **Qué:** `use-admissions.ts`, `use-procedures.ts`, `use-document-directory.ts`,
  `use-backups.ts`, `use-review-requests.ts`.
- **Impacto estimado:** `procedures/index.tsx` y `document-directory/index.tsx` bajan de 700/1000
  líneas a < 400; las 3 vistas del directorio comparten navegación.
- **Verificación:** los tests funcionales existentes de admisiones/trámites/documentos en verde;
  recorridos manuales de cada CRUD; `npm run types:check`.

### Fase 4 · Hooks de dominio de portales estudiante/docente + consolidación backend (impacto: medio, riesgo: medio)

- **Qué:** `use-enrollment-window.ts`, `use-notifications.ts`, `use-grades-entry.ts`.
  Backend: `StudentEnrollmentStatusService` (extrae `studentEnrollment()` del middleware) y
  opcionalmente `AdminBadgeService` con cache corta.
- **Impacto estimado:** una sola definición de la ventana de inscripción (hoy en 3 sitios);
  badges cacheados reducen carga del polling de 12 s.
- **Verificación:** tests de la ventana (abierta/cerrada/suspendido) migrados al service;
  badges con mismos shapes (ningún cambio en el frontend de consumo).

### Fase 5 · Mejoras opcionales (solo si se aprueban)

- Etiqueta multi-rol fiel: `User::portalRoleLabel()` que priorice el rol administrativo sobre
  el académico (hoy `portalRole()` toma el primer rol de la BD, arbitrario para docente+decano).
- Derivar `activeTab` estudiantil por URL dentro del nav hook, eliminando el prop drilling.
- Sustituir el polling de 12 s por Inertia `poll` en las props de badges (nativo de v3).

### Resumen de fases

| Fase | Alcance | Impacto | Riesgo | Dependencia |
| --- | --- | --- | --- | --- |
| 1 | `useAccess` + `useNavFilter` + configs | Alto | Bajo | Ninguna |
| 2 | Topbar unificada, limpieza | Medio | Bajo | Fase 1 |
| 3 | Hooks de dominio admin | Alto | Medio | Fase 1 |
| 4 | Hooks estudiante/docente + services backend | Medio | Medio | Fase 1; backend de badges independiente |
| 5 | Mejoras opcionales | Bajo | Bajo | Fases previas |

### Estado de ejecución (cierre 2026-12-16)

- **Fase 1 — Completada.** `resources/js/hooks/use-access.ts` y `use-nav-filter.ts` más las
  configs declarativas en `resources/js/data/` (`admin-nav.ts`, `professor-nav.ts`,
  `student-nav.ts`, `account-nav.ts`) con badges por `badgeKey` estable.
- **Fase 2 — Completada.** `resources/js/components/portal/portal-topbar.tsx` compartida por
  los layouts; `ThemeToggle`, campana de notificaciones y badges circulares de PrimeReact v10
  intactos.
- **Fase 3 — Completada.** `use-admissions.ts`, `use-procedures.ts`, `use-document-directory.ts`,
  `use-backups.ts` y `use-review-requests.ts`; vistas de admisiones, trámites, directorio
  documental y respaldos consumen los hooks.
- **Fase 4 — Completada.** Frontend: `use-enrollment-window.ts`, `use-notifications.ts` y
  `use-grades-entry.ts` (incluye `useFinalGradeEntry` para el modal de nota final), consumidos
  por la Sidebar estudiantil, el dashboard, las campanas de notificaciones y la carga de notas
  docente. Backend: `App\Services\StudentEnrollmentStatusService` (única fuente de la ventana
  de inscripción, usada por `HandleInertiaRequests`, `Student\StudentEnrollmentController` y
  `LandingController`), `App\Services\AdminBadgeService` y `App\Services\StudentBadgeService`
  con caché corta (45 s) por usuario/sede invalidada en cada mutación; shapes de Inertia
  intactos. Añadido `PATCH notificaciones/leer-todas` con su ruta Wayfinder y pruebas de
  `tests/Feature/StudentEnrollmentStatusServiceTest.php` y `tests/Feature/AdminBadgeServiceTest.php`.
  Notas: el timeline del dashboard estudiantil sigue usando la prop `recent_activity` (distinta
  de las notificaciones) y `student/enrollments/index.tsx` consume el payload propio del
  controlador (`enrollment.window`); ambos se dejaron como están.
- **Fase 5 — Completada (2026-12-16).** `App\Models\User::portalRole()` resuelve ahora el rol
  principal por jerarquía institucional explícita (`superadmin` → `admin` → `decano` →
  `coordinador_academico` → `personal_administrativo` → `profesor` → `graduado` → `estudiante`)
  en lugar del primer rol insertado en base de datos, y el nuevo `User::portalRoleLabel()`
  compone etiquetas multi-rol ("Decano · Profesor"); `HandleInertiaRequests` comparte esa
  etiqueta en `portal_role_label`. En el portal estudiantil, el nuevo hook
  `use-student-tab.ts` deriva la pestaña activa (`useStudentActiveTab`) del prefijo de URL más
  largo, por lo que las páginas ya no pasan `activeTab` a `StudentLayout`/`Sidebar` (el prop
  queda como respaldo opcional para páginas fuera del árbol de navegación, como confirmar
  contraseña). Pruebas: `tests/Feature/UserPortalRoleTest.php` (jerarquía, etiqueta compuesta,
  un solo rol, sin roles y prioridad del superadministrador). Con esto queda cerrado el plan
  de auditoría completo (Fases 1–5).

---

## 3. Reglas de trabajo cuando se apruebe

1. Una fase por turno de trabajo, commit separado por fase (regla `git-workflow.md`).
2. Tras cualquier cambio de rutas: `php artisan wayfinder:generate --with-form` + Pint +
   types:check + tests (regla `routes.md`).
3. Archivos nuevos en UTF-8 sin BOM, comentarios bilingües EN + ES, identificadores en inglés,
   UI en español (regla `database-backend-tests.md`).
4. Si la fase 4 deja operativo un módulo pendiente, mover su ficha de `docs/03-modulos-pendientes.md`
   a `docs/02-modulos-actuales.md` (regla _documentation backlog_).
5. La suite completa solo se documenta en `docs/README.md` cuando se ejecute íntegra.

## 4. Qué queda fuera de este plan

- Cambios de esquema de BD, roles o permisos nuevos (no hacen falta para este diseño).
- Migración a SSR de Inertia o cambio de bundler.
- Reescritura de `PortalSidebar` (solo se consume, no se modifica).
- Cualquier cambio en la autorización del backend (middlewares, Gates, policies): se congelan.
