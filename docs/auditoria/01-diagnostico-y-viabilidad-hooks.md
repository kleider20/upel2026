# Auditoría 01 · Diagnóstico y viabilidad de hooks de dominio

> **Fecha:** 15 de diciembre de 2026.
> **Modo:** solo análisis. No se modificó ningún archivo de código durante esta auditoría.
> **Alcance:** `resources/js/hooks/`, `resources/js/layouts/`, `resources/js/components/portal/`,
> `app/Http/Middleware/HandleInertiaRequests.php`, middlewares de portal y controladores
> `Admin\*`, `Student\*`, `Professor\*` / `Professor\*Controller`.
> **Documentos relacionados:** [`02-arquitectura-access-y-sidebar-unificada.md`](./02-arquitectura-access-y-sidebar-unificada.md),
> [`03-catalogo-hooks-dominio-y-plan-fases.md`](./03-catalogo-hooks-dominio-y-plan-fases.md).

## Resumen ejecutivo

La plataforma ya tiene la mitad del camino recorrido hacia una arquitectura modular: existe
una **Sidebar unificada por componente** (`PortalSidebar`) compartida por los cuatro portales,
los permisos se comparten por Inertia en cada request, y hay 13 hooks genéricos reutilizables.
Lo que falta es la otra mitad: **no existe ningún hook de dominio ni hook de acceso**, y la
lógica de «qué ve cada rol» está replicada en cuatro configuraciones de navegación con formas
distintas, más la asignación de badges por comparación de texto en el layout administrativo.

**Veredicto: la refactorización es viable y recomendable**, con riesgo bajo si se hace por
fases (ver documento 03), porque:

1. El punto de extensión (`PortalSidebar` + `PortalNavSection`) ya está centralizado: solo hay
   que reemplazar *quién construye las secciones*, no *cómo se renderizan*.
2. La autorización real ya vive en el backend (`permission:*` en rutas, Gates, `EnsureAdminPortal`);
   los hooks propuestos solo **centralizan la lectura** de lo que Inertia ya comparte, no mueven
   decisiones de seguridad al cliente.
3. Ningún hook propuesto introduce una dependencia nueva: todo se apoya en `usePage` de
   Inertia y en los tipos existentes de `resources/js/types/`.

---

## 1. Stack real (verificado en `composer.json` y `package.json`)

| Paquete | Versión instalada | Nota |
| --- | --- | --- |
| Laravel Framework | `^13.17` | PHP `^8.3` (el proyecto corre sobre PHP 8.5). |
| Inertia (backend) | `inertiajs/inertia-laravel ^3.0` | |
| Inertia (frontend) | `@inertiajs/react ^3.0` + `@inertiajs/vite ^3.0` | **Inertia v3, no v2**: `router.reload({ only })` preserva scroll, props diferidas/`optional()`, `useHttp`, etc. |
| React | `^19.2.0` | Con `babel-plugin-react-compiler` activo. |
| Spatie Laravel Permission | `^8.3` | Enum `App\Enums\Permission` + Enum `App\Enums\Role`. |
| Fortify | `^1.37.2` | Autenticación, 2FA, passkeys. |
| Wayfinder | `^0.1.14` | `resources/js/routes` y `resources/js/actions` generados. |

> Corrección al planteamiento original: el proyecto ya está en **Inertia v3**, lo que favorece
> la refactorización (props compartidas con `fn()` diferido, `router.reload({ only })` ya usado
> por `use-realtime-badges.ts`, y tipado fuerte con Wayfinder).

---

## 2. Estado actual de `resources/js/hooks/`

13 hooks, **todos genéricos/utilitarios; ninguno de dominio ni de acceso**:

| Hook | Líneas | Qué hace | Lo consumen |
| --- | --- | --- | --- |
| `use-appearance.tsx` | — | Tema claro/oscuro/sistema. | `ThemeToggle`, layout raíz. |
| `use-clipboard.ts` | — | Copiar al portapapeles. | Páginas aisladas. |
| `use-countdown.ts` | — | Cuenta regresiva (ventanas de admisión). | Landing / formularios. |
| `use-counter.ts` | — | Animación numérica. | Landing. |
| `use-current-url.ts` | 83 | `isCurrentOrParentUrl` + selección de enlace activo por prefijo más largo. | `admin-layout.tsx`. |
| `use-flash-toast.ts` | — | Toast de props `flash`. | Portales. |
| `use-initials.tsx` | — | Iniciales para el avatar. | Los 4 layouts. |
| `use-intersection-observer.ts` | — | Visibilidad de secciones (landing). | Landing. |
| `use-mobile-navigation.ts` | — | Estado del menú móvil (deprecated en la práctica: cada layout tiene su propio `useState`). | 1 página. |
| `use-mobile.tsx` | — | Media query de ancho. | Varios. |
| `use-realtime-badges.ts` | 84 | Polling cada 12 s de `studentBadges` / `adminBadges` / notificaciones + toast de nueva notificación. | `admin-layout.tsx`, `student-layout.tsx`. |
| `use-selected-campus.ts` | 128 | Selección de sede con persistencia localStorage + cookie. | Landing / admisiones. |
| `use-two-factor-auth.ts` | — | Flujo 2FA de Fortify. | Seguridad. |

**Conclusión:** la carpeta está bien organizada (un hook = un archivo, `use-*.ts`, comentarios
bilingües), pero concentra solo lógica transversal. La lógica de negocio (admisiones, trámites,
ventana de inscripción, permisos) vive repetida en layouts, páginas y en el middleware de Inertia.

---

## 3. Estado actual de layouts, sidebars y navegación

### 3.1 Cuatro configuraciones de navegación con formas distintas

| Layout | Fuente del menú | Cómo filtra | Cómo marca el activo |
| --- | --- | --- | --- |
| `admin-layout.tsx` (457 líneas) | Constante `navigation: AdminNavGroup[]` (~45 ítems con `permission` e `iconName`) | `permissions.includes(item.permission)` sobre `auth.user.permissions` | `useCurrentUrl().isCurrentOrParentUrl` + prefijo más largo |
| `professor-layout.tsx` (200 líneas) | Constantes `catedraMenuItems` / `accountMenuItems` con iconos Lucide | **Sin filtrado**: menú fijo por rol | Closures `matches(url)` por elemento |
| `student/Sidebar.tsx` (166 líneas) | `mainMenuItems` / `accountMenuItems` / `securityMenuItems` con `id: StudentTab` | `studentEnrollment.is_open && !is_suspended` para «Inscripción de Materias» | `activeTab` pasado como prop desde cada página |
| `app-layout.tsx` (258 líneas) | Bloques `if` sobre `auth.user.portal_role` (admin / profesor / graduado / resto) | Por rol, no por permiso | Comparación `item.key === page.url` |

Las cuatro terminan en el **mismo** `PortalSidebar` (`components/portal/portal-sidebar.tsx`,
255 líneas), que ya resuelve plegado, badges, menú móvil, logout y pie. Es decir: el render
está unificado; la *construcción* de `PortalNavSection[]` está cuadruplicada con cuatro
contratos de datos distintos.

### 3.2 Cabeceras duplicadas

`admin-layout`, `professor-layout` y `app-layout` repiten el mismo bloque de `<header>`
(74 px, botón de menú móvil, `ThemeToggle`, nombre + `portal_role_label`, avatar/iniciales)
con variantes menores; `student-layout` lo delega en `components/student/Topbar.tsx`.

### 3.3 Badges dinámicos y su cableado frágil

- `HandleInertiaRequests::adminBadges()` calcula `notifications`, `admissions`, `procedures`,
  `documents` con consultas Eloquent **gateadas por permiso** (`$user->can(...)`) y respeto al
  contexto de sede (`CampusContextResolver`).
- `HandleInertiaRequests::studentBadges()` calcula `notifications` y `procedures` (resoluciones
  no vistas + trámites en proceso).
- `admin-layout.tsx` mapea cada badge al ítem del menú **comparando el título en texto**:
  `if (item.title === 'Admisiones')`, `else if (item.permission === 'students.view')`. Renombrar
  una etiqueta rompe silenciosamente el badge. `student/Sidebar.tsx` lo hace por `id`, que es
  más robusto, pero repite la estructura.

### 3.4 Permisos compartidos por Inertia

`HandleInertiaRequests::share()` entrega por request:

- `auth.user.roles` (`getRoleNames()`), `auth.user.permissions` (`permissionNames()`), con
  **merge de todos los permisos del enum para `super_admin`** (espejo del Gate del backend).
- `auth.user.portal_role` / `portal_role_label`: `User::portalRole()` devuelve **el primer rol
  de la lista** (`getRoleNames()->first()`), lo que en usuarios multi-rol (docente + decano)
  es arbitrario y dependiente del orden de la BD.
- Props diferidas `fn()`: `studentNotifications`, `adminReviewRequests`, `studentBadges`,
  `adminBadges`, `studentEnrollment`, `flash` con nonce, `sidebarOpen`.

Duplicaciones detectadas respecto a lógica de negocio:

- La **ventana de inscripción** se calcula en tres sitios: `HandleInertiaRequests::studentEnrollment()`
  (`is_open`, `is_suspended`, fechas), `Student/StudentEnrollmentController` (`isEnrollmentOpen()`
  antes de guardar/listar) y `LandingController` (`canEnroll`). El mensaje de suspensión
  («Has reprobado una materia por tercera vez…») está hardcodeado en el middleware.
- El estado del menú móvil es `useState(false)` repetido en los cuatro layouts pese a existir
  `use-mobile-navigation.ts`.

---

## 4. Estado actual del backend (autorización y controladores)

### 4.1 Autorización real: sólida y correcta

- Rutas: `routes/admin.php` agrupa todo bajo `auth + verified + password.defined +
  EnsureAdminPortal` y cada dominio bajo `permission:<slug>` (26 grupos verificados).
  Portales de `/dashboard` bajo `permission:portal.estudiante|profesor|graduado`.
- `App\Enums\Permission` (60+ casos) y `App\Enums\Role` con `values()`, `administrative()`,
  `label()`.
- `User::isAdminPortalUser()` resuelve por **permisos** (`canAny(Permission::administrative())`),
  no por rol; `isStudent()/isProfessor()/isGraduate()` también por permiso de portal. Esto ya
  soporta multi-rol correctamente **en backend**.
- `adminBadges()` y `adminReviewRequests()` gatean cada consulta por permiso; el aislamiento por
  sede lo aplican los scopes globales `BelongsToCampus`.

### 4.2 Dónde convendría consolidar (aplica al documento 03)

- El cálculo de badges del panel (`Admission`, `ProcedureRequest`, `AdmissionDocument` con
  estatus) está incrustado en el middleware; un `AdminBadgeService` separaría la consulta de la
  compartición, facilitaría tests dedicados y permitiría cachear (los contadores se recalculan
  en cada `router.reload({ only: [...badges] })` de los 12 s de polling).
- `studentEnrollment()` del middleware reconstruye a mano un payload cuyo shape ya existe en
  `Support\StudentEnrollment` / `Support\AdmissionWindow`; extraerlo a un service elimina el
  mensaje de suspensión duplicable.

---

## 5. Viabilidad técnica y reglas de seguridad

### 5.1 Reglas que la refactorización debe respetar

1. **UI ≠ autorización.** Filtrar la Sidebar por permisos es solo presentación. Toda regla de
   acceso sigue aplicándose en backend: middleware `permission:*` en rutas, Gates/Policies en
   controladores y FormRequests, scopes `BelongsToCampus` para sede. Los hooks `useAccess()` /
   `useNavFilter()` **no otorgan ni niegan nada**: leen `auth.user.permissions` que el backend
   ya firmó en el request.
2. **`super_admin`.** Hoy el middleware hace merge de `Permission::values()` cuando
   `hasRole('super_admin')`; el frontend recibe la lista ya expandida. `useAccess().isSuperAdmin`
   debe leer `auth.user.roles.includes('super_admin')` (o un flag `is_super_admin` compartido),
   y el backend debe seguir siendo la única fuente de verdad (Gate::before / merge). No se
   replica la expansión de permisos en el cliente.
3. **Usuarios multi-rol (docente + decano).** El diseño debe filtrar por *permiso*, nunca por
   *rol*, para el menú administrativo (como ya hace `admin-layout`), y usar `hasAnyPermission`
   para las entradas compartidas. `portal_role` se mantiene solo como etiqueta visual del
   header; si se quiere una etiqueta fiel para multi-rol, es un cambio puntual en
   `User::portalRoleLabel()` (documentado como mejora opcional, no bloqueante).
4. **Inertia v3 + React 19.** Los hooks nuevos deben ser puros de lectura (`usePage`) y
   memorizados con `useMemo` derivado de props (el React Compiler ya memoiza, pero la
   dependencia explícita documenta el contrato). Nada de estado global nuevo ni contextos
   paralelos a las props de Inertia: `usePage` es la fuente única.
5. **Codificación y estilo.** Todo archivo nuevo `.ts/.tsx` en UTF-8 sin BOM, comentarios
   bilingües EN + ES, identificadores en inglés, UI en español (reglas de `.ai/rules/`).

### 5.2 Riesgos identificados y mitigación

| Riesgo | Impacto | Mitigación |
| --- | --- | --- |
| Regresión visual en los 4 portales al migrar navegación | Medio | Migrar un portal por fase; comparar `sections` generadas con snapshot de las actuales (test unitario del builder). |
| Badge de «Admisiones» se pierde al renombrar títulos | Bajo | En `useNavFilter`, asociar badges por `key`/`badgeKey` estable, no por texto del label. |
| Falsa sensación de seguridad con `useAccess()` | Alto si se malinterpreta | Documentar en el hook que `canAccess` es UX; añadir comentario bilingüe «EN: UI-only / ES: solo presentación» y mantener el middleware `permission:*` intacto. |
| Prop drilling de `sections` en páginas estudiantiles (`activeTab`) | Bajo | Fase aparte (opcional): derivar `activeTab` por URL dentro del hook de navegación. |
| Polling de badges cada 12 s carga el middleware | Medio (ya existe) | Extraer contadores a `AdminBadgeService` y cachear 30–60 s (fase de backend, opcional). |

### 5.3 Viabilidad por componente

| Componente propuesto | ¿Viable hoy? | Comentario |
| --- | --- | --- |
| `use-access.ts` | Sí, inmediato | Solo lectura tipada de `auth.user`; ~60 líneas, cero riesgo. |
| `use-nav-filter.ts` | Sí | `PortalNavSection` ya es el contrato de salida; el hook solo unifica la *entrada* (nav config por rol/permiso). |
| Sidebar unificada | Sí | Ya existe un renderer común; la unificación es del builder de secciones, no del render. |
| Hooks de dominio (`use-admissions`, etc.) | Sí, por fases | Cada uno encapsula `useForm`/`router`/props de una página; el catálogo está en el documento 03. |
| Consolidación backend (services de badges/ventana) | Sí, recomendada | Mejora testeabilidad; no cambia contratos con el frontend si se mantienen los shapes. |

---

## 6. Conclusión

- **Viable:** sí. No hay bloqueador técnico; el stack (Inertia v3, React 19, Spatie Permission 8,
  Wayfinder) incluso simplifica el diseño propuesto.
- **Recomendable:** sí. Elimina la cuadruplicación del builder de navegación, el cableado frágil
  de badges por texto y dispersa menos la lógica de negocio; el costo se reparte bien en fases
  incrementales sin tocar la autorización del backend.
- **Condición innegociable:** el filtrado por permisos en el cliente se trata siempre como
  cosmético; ninguna puerta de acceso se mueve de middleware/controladores.
