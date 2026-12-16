# Auditoría 02 · Arquitectura de `useAccess()` y Sidebar unificada

> **Fecha:** 15 de diciembre de 2026.
> **Modo:** diseño técnico (sin ejecución). Ningún archivo de código se crea o modifica en esta fase.
> **Precede a:** [`03-catalogo-hooks-dominio-y-plan-fases.md`](./03-catalogo-hooks-dominio-y-plan-fases.md) (plan por fases).
> **Diagnóstico de partida:** [`01-diagnostico-y-viabilidad-hooks.md`](./01-diagnostico-y-viabilidad-hooks.md).

## Objetivo

Dos piezas nuevas en `resources/js/hooks/` que centralizan lo que hoy está cuadruplicado:

1. **`use-access.ts` → `useAccess()`:** lectura tipada y única de roles/permisos que Inertia
   ya comparte, con helpers declarativos (`hasPermission`, `hasRole`, `hasAnyPermission`,
   `canAccess`, `isSuperAdmin`).
2. **`use-nav-filter.ts` → `useNavFilter(navConfig)`:** un único builder que convierte una
   configuración declarativa de navegación (`NavConfig[]`) en las `PortalNavSection[]` que
   consume `PortalSidebar`, filtrando por permisos/rol, resolviendo el enlace activo y
   adjuntando badges.

**Regla inviolable:** ambos hooks son de **lectura/presentación**. La autorización real sigue
siendo exclusivamente backend (`permission:*` en rutas, Gates en controladores, scopes
`BelongsToCampus` para sede). Ver documento 01, sección 5.1.

---

## 1. `useAccess()`

### 1.1 Contrato

```ts
// resources/js/hooks/use-access.ts
import { useMemo } from 'react';
import { usePage } from '@inertiajs/react';
import type { Auth, User } from '@/types';

export type UseAccess = {
    /** EN: UI-only permission checks; the backend remains the source of truth.
        ES: Verificaciones de permiso solo para UI; el backend sigue siendo la fuente de verdad. */
    hasPermission: (...permissions: string[]) => boolean;
    hasAnyPermission: (...permissions: string[]) => boolean;
    hasRole: (...roles: string[]) => boolean;
    hasAnyRole: (...roles: string[]) => boolean;
    /** EN: Convenience wrapper: visible only when every permission is granted.
        ES: Envoltorio de conveniencia: visible solo cuando se tienen todos los permisos. */
    canAccess: (...permissions: string[]) => boolean;
    isSuperAdmin: boolean;
    /** EN: Single-role label for the header; cosmetic for multi-role users.
        ES: Etiqueta de un solo rol para el header; cosmética para usuarios multi-rol. */
    portalRole: string | null;
    portalRoleLabel: string | null;
    user: User | null;
};
```

### 1.2 Implementación de referencia

```ts
export function useAccess(): UseAccess {
    const { auth } = usePage<{ auth: Auth }>().props;

    return useMemo(() => {
        const user = auth.user;
        const permissions = new Set(user?.permissions ?? []);
        const roles = new Set(user?.roles ?? []);

        const hasPermission = (...required: string[]) =>
            required.every((permission) => permissions.has(permission));
        const hasAnyPermission = (...required: string[]) =>
            required.some((permission) => permissions.has(permission));
        const hasRole = (...required: string[]) =>
            required.every((role) => roles.has(role));
        const hasAnyRole = (...required: string[]) =>
            required.some((role) => roles.has(role));

        return {
            hasPermission,
            hasAnyPermission,
            hasRole,
            hasAnyRole,
            canAccess: hasPermission,
            isSuperAdmin: roles.has('super_admin'),
            portalRole: user?.portal_role ?? null,
            portalRoleLabel: user?.portal_role_label ?? null,
            user: user ?? null,
        };
    }, [auth.user]);
}
```

### 1.3 Decisiones de diseño y su justificación

| Decisión | Justificación |
| --- | --- |
| Leer **solo** de `auth.user.permissions` / `auth.user.roles` | Ya llegan firmados por `HandleInertiaRequests::share()` en cada request; el hook no vuelve a preguntar al servidor ni cachea más allá del request. |
| `Set` interno en vez de `includes` | `admin-layout.tsx` hoy hace `permissions.includes(item.permission)` por cada ítem en cada render; el `Set` es O(1). |
| `hasPermission` = AND, `hasAnyPermission` = OR | Nombres alineados con Spatie Permission (`hasAnyPermission` ya existe en backend), evita ambigüedad al leer el menú. |
| `isSuperAdmin` lee roles, no permisos | El middleware ya expande los permisos del superadmin (`permissionNames()`), pero el rol es el dato semántico; evita inferir el rol desde una lista enorme de permisos. |
| Sin `Gate::before` en cliente ni expandido local | El superadmin llega con todos los permisos ya fusionados desde el backend; el hook no replica esa lógica (una sola fuente de verdad). |
| `useMemo` con dependencia `[auth.user]` | Contrato explícito con el React Compiler; recálculo solo al cambiar la identidad compartida. |

### 1.4 Convivencia de los portales

Cada portal sigue teniendo su layout, pero todos consumen el mismo hook:

| Portal | Layout | Uso típico de `useAccess()` |
| --- | --- | --- |
| Administración | `admin-layout.tsx` | `useNavFilter(adminNavConfig, access)` con permisos granulares; badges por `badgeKey`. |
| Docente / Decano | `professor-layout.tsx` | Config del docente + secciones administrativas adicionales si `hasAnyPermission('students.view', ...)`. Un docente-decano ve **ambos** bloques de menú en su sidebar, sin cambiar de portal. |
| Estudiante | `student-layout.tsx` + `Sidebar.tsx` | Reemplaza el filtrado por `studentEnrollment` con `useNavFilter(studentNavConfig, access, context)`. |
| Graduado / cuenta | `app-layout.tsx` | `useAnyRole('graduado', ...)` para elegir el bloque; secciones de cuenta idénticas para todos. |

---

## 2. `useNavFilter(navConfig)`

### 2.1 Tipos

```ts
// resources/js/hooks/use-nav-filter.ts

/** EN: Declarative nav item; `badgeKey` links to a counter by stable key, never by label text.
    ES: Ítem declarativo; `badgeKey` enlaza un contador por clave estable, nunca por texto. */
export type NavItem = {
    key: string;                 // Stable id (route name or slug), e.g. 'admin.admissions.index'
    label: string;               // ES: texto visible
    href: string;                // EN: from Wayfinder | ES: generado por Wayfinder
    icon: React.ComponentType<{ className?: string }>;
    /** EN: All permissions required (AND). Omit for always-visible items.
        ES: Todos los permisos requeridos (AND). Omitir para ítems siempre visibles. */
    permission?: string[];
    /** EN: Any of these roles also grants visibility (OR), for portal-level items.
        ES: Cualquiera de estos roles también da visibilidad (OR), para ítems de portal. */
    role?: string[];
    /** EN: Counter key resolved from a badges record.
        ES: Clave de contador resuelta desde un registro de badges. */
    badgeKey?: 'admissions' | 'procedures' | 'documents' | 'notifications' | 'pendingStudents' | string;
};

export type NavSection = {
    key: string;
    label: string;
    items: NavItem[];
    featured?: boolean;      // EN: gold accent, as in PortalSidebar today.
    collapsible?: boolean;   // ES: secciones plegables del portal administrativo.
};

export type NavConfig = NavSection[];

export type UseNavFilterOptions = {
    /** EN: Counters shared by Inertia (adminBadges / studentBadges / computed).
        ES: Contadores compartidos por Inertia (adminBadges / studentBadges / calculados). */
    badges?: Record<string, number> | null;
    /** EN: Extra visibility predicate (e.g. enrollment window for students).
        ES: Predicado extra de visibilidad (p. ej. ventana de inscripción del estudiante). */
    isItemVisible?: (item: NavItem) => boolean;
};
```

### 2.2 Contrato de salida

Devuelve exactamente lo que `PortalSidebar` ya consume, más el enlace activo:

```ts
export type UseNavFilterResult = {
    sections: PortalNavSection[]; // ready for <PortalSidebar sections={...} />
    activeKey: string | null;     // EN: longest-prefix match, as admin-layout does today.
    totalCount: number;           // EN: sum of badges, for section headers.
};
```

```ts
export function useNavFilter(
    navConfig: NavConfig,
    access: UseAccess,
    options: UseNavFilterOptions = {},
): UseNavFilterResult;
```

### 2.3 Comportamiento interno (algoritmo)

1. **Visibilidad del ítem:** visible si no declara `permission`/`role`, o si
   `access.hasPermission(...permission)` **o** `access.hasAnyRole(...role)`;
   además pasa `options.isItemVisible(item)` si existe (para reglas de contexto como la
   ventana de inscripción).
2. **Sección vacía:** una sección sin ítems visibles se elimina (igual que hoy hace
   `admin-layout.tsx` con `.filter((group) => group.items.length > 0)`).
3. **Badges:** `item.badge = badges?.[item.badgeKey] > 0 ? <CountBadge/> : undefined`;
   la clave es `item.key`/`badgeKey` (estable), **no** el texto del label — corrige la
   fragilidad actual de `item.title === 'Admisiones'`.
4. **Enlace activo:** reutiliza `useCurrentUrl().isCurrentOrParentUrl` y el criterio de
   prefijo más largo ya implementado; se elimina la tercera variante (comparación de
   `key === url` de `app-layout`).
5. **Salida memoizada:** `useMemo` sobre `[navConfig, access.user, badges, page.url]`.

### 2.4 Configuraciones por portal (archivos propuestos)

```
resources/js/
├── hooks/
│   ├── use-access.ts
│   └── use-nav-filter.ts
├── data/
│   ├── admin-nav.ts        // EN: config extracted verbatim from admin-layout today.
│   ├── professor-nav.ts    // ES: config del docente (+ bloques administrativos por permiso).
│   ├── student-nav.ts      // ES: config del estudiante (badgeKey: 'procedures', etc.).
│   └── account-nav.ts      // EN: shared "Cuenta y Servicios" section (profile, security).
```

Cada layout queda reducido a: `const access = useAccess(); const { sections, activeKey } =
useNavFilter(adminNav, access, { badges: adminBadges });` — sin lógica de filtrado propia.

### 2.5 Badges dinámicos: `adminBadges` / `studentBadges`

- **Sin cambios de contrato.** Los shapes actuales
  (`{ notifications, admissions, procedures, documents }` y
  `{ notifications, procedures }`) se mapean a `Record<string, number>` en el layout:
  `{ ...adminBadges, pendingStudents: adminReviewRequests.pending_students }`.
- **`useRealtimeBadges` se mantiene igual** (polling de 12 s con `router.reload({ only })`);
  el hook nuevo no toca el mecanismo, solo el mapeo clave → ítem.
- **Backend (opcional, fase de consolidación):** extraer `adminBadges()`/`studentBadges()` a
  `App\Services\AdminBadgeService` / `StudentBadgeService` con cache corta (30–60 s) porque el
  polling recalcula las consultas cada 12 s por usuario activo. Los shapes compartidos no cambian.

### 2.6 Cabeceras

Como efecto secundario, los cuatro layouts pueden adoptar un único
`components/portal/portal-topbar.tsx` (título, `ThemeToggle`, usuario, avatar) con slots para
extras (`ReviewNotifications` en admin). Se documenta como parte del plan (fase 2) pero es
independiente de los hooks.

---

## 3. Qué NO cambia

| Elemento | Motivo |
| --- | --- |
| `HandleInertiaRequests::share()` | Los shapes compartidos se mantienen; el frontend solo cambia *cómo los lee*. |
| Middlewares `permission:*`, `EnsureAdminPortal`, Gates | Autorización real, fuera del alcance del frontend. |
| `PortalSidebar` (renderer) | Recibe el mismo `PortalNavSection[]`; no se toca. |
| Wayfinder (`@/routes/*`) | Las `href` siguen generándose igual. |
| `useRealtimeBadges` | Sigue siendo el mecanismo de actualización en vivo. |
| Scopes `BelongsToCampus` | El aislamiento por sede sigue resolviéndose en cada consulta backend. |

---

## 4. Criterios de aceptación del diseño

1. `admin-layout.tsx`, `professor-layout.tsx`, `student/Sidebar.tsx` y `app-layout.tsx`
   construyen sus secciones **únicamente** con `useNavFilter` (sin filtros locales).
2. Un usuario docente + decano ve, en una sola sidebar, los ítems de cátedra y los
   administrativos que sus permisos autoricen (verificado con el usuario seed multi-rol).
3. `super_admin` ve el menú completo sin configuración adicional (los permisos llegan
   expandidos desde el middleware).
4. Los badges aparecen por clave estable y sobreviven a cualquier cambio de etiqueta.
5. `npm run types:check` y `php artisan test --compact` en verde tras cada fase
   (ver documento 03).
