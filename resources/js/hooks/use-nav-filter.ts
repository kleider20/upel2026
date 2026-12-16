import { createElement, useMemo } from 'react';
import type { InertiaLinkProps } from '@inertiajs/react';
import type { PortalNavItem, PortalNavSection } from '@/components/portal/portal-sidebar';
import { CountBadge } from '@/components/ui/count-badge';
import type { UseAccess } from '@/hooks/use-access';
import { useCurrentUrl } from '@/hooks/use-current-url';
import { toUrl } from '@/lib/utils';

/**
 * EN: Declarative navigation item. `key` is a stable identifier (route name or
 * slug) and `badgeKey` links a counter from the badges record, never the label
 * text, so renaming a menu entry cannot silently break its badge.
 * ES: Ítem de navegación declarativo. `key` es un identificador estable (nombre
 * de ruta o slug) y `badgeKey` enlaza un contador del registro de badges,
 * nunca el texto de la etiqueta, de modo que renombrar un elemento del menú no
 * puede romper su insignia en silencio.
 */
export type NavItem = {
    key: string;
    label: string;
    /**
     * EN: Accepts plain URLs or Wayfinder route definitions. Optional for container-only parents.
     * ES: Acepta URLs planas o definiciones de ruta de Wayfinder. Opcional para padres solo contenedores.
     */
    href?: NonNullable<InertiaLinkProps['href']>;
    icon: React.ComponentType<{ className?: string }>;
    /**
     * EN: Every permission here is required (AND). Omit for always-visible items.
     * ES: Se exigen todos los permisos aquí listados (AND). Omitir en ítems siempre visibles.
     */
    permission?: string[];
    /**
     * EN: Any of these roles also grants visibility (OR).
     * ES: Cualquiera de estos roles también otorga visibilidad (OR).
     */
    role?: string[];
    /** EN: Counter key resolved from the badges record. | ES: Clave de contador resuelta del registro de badges. */
    badgeKey?: string;
    /**
     * EN: Nested submenu items (supports multi-level trees).
     * ES: Ítems de submenú anidados (soporta árboles multinivel).
     */
    children?: NavItem[];
};

/**
 * EN: Declarative navigation section; mirrors `PortalNavSection` for the input
 * side of `PortalSidebar`.
 * ES: Sección de navegación declarativa; refleja `PortalNavSection` en el lado
 * de entrada de `PortalSidebar`.
 */
export type NavSection = {
    key: string;
    label: string;
    items: NavItem[];
    featured?: boolean;
    collapsible?: boolean;
};

export type NavConfig = NavSection[];

export type UseNavFilterOptions = {
    /**
     * EN: Counters shared by Inertia (e.g. `adminBadges` / `studentBadges`)
     * keyed by the same stable keys used in `NavItem.badgeKey`.
     * ES: Contadores compartidos por Inertia (p. ej. `adminBadges` /
     * `studentBadges`) indexados por las mismas claves estables de
     * `NavItem.badgeKey`.
     */
    badges?: Record<string, number> | null;
    /**
     * EN: Extra visibility predicate for contextual rules (e.g. the enrollment
     * window of the student portal).
     * ES: Predicado extra de visibilidad para reglas contextuales (p. ej. la
     * ventana de inscripción del portal estudiantil).
     */
    isItemVisible?: (item: NavItem) => boolean;
    /**
     * EN: Overrides URL-based active detection (e.g. student tab ids).
     * ES: Sustituye la detección activa por URL (p. ej. los ids de pestaña del estudiante).
     */
    activeKey?: string | null;
};

export type UseNavFilterResult = {
    /** EN: Ready for `<PortalSidebar sections={...} />`. | ES: Listo para `<PortalSidebar sections={...} />`. */
    sections: PortalNavSection[];
    activeKey: string | null;
    /** EN: Sum of every visible badge count. | ES: Suma de todos los contadores visibles. */
    totalCount: number;
};

type FilteredNavItem = PortalNavItem & {
    count: number;
    hrefs: string[];
};

/**
 * EN: Builds the `PortalNavSection[]` consumed by `PortalSidebar` from a
 * declarative nav config, filtering items by permissions/roles and attaching
 * badges by stable key. It is a UI/UX filter ONLY: hiding an entry does not
 * protect the route; the backend keeps enforcing every permission with its
 * `permission:*` middleware, Gates/Policies and campus scopes.
 * ES: Construye las `PortalNavSection[]` que consume `PortalSidebar` a partir
 * de una configuración declarativa, filtrando ítems por permisos/roles y
 * adjuntando badges por clave estable. Es un filtro SOLO de UI/UX: ocultar una
 * entrada no protege la ruta; el backend sigue aplicando cada permiso con su
 * middleware `permission:*`, Gates/Policies y scopes de sede.
 */
export function useNavFilter(
    navConfig: NavConfig,
    access: UseAccess,
    options: UseNavFilterOptions = {},
): UseNavFilterResult {
    const { badges, isItemVisible, activeKey: activeKeyOverride } = options;
    const { isCurrentOrParentUrl } = useCurrentUrl();

    return useMemo(() => {
        const isVisible = (item: NavItem): boolean => {
            const grantedByPermission =
                !item.permission || access.hasPermission(...item.permission);
            const grantedByRole =
                !item.role || access.hasAnyRole(...item.role);

            return (
                (grantedByPermission || grantedByRole) &&
                (isItemVisible?.(item) ?? true)
            );
        };

        // EN: Recursively filters and maps an item tree. / ES: Filtra y mapea recursivamente un árbol de ítems.
        const filterItem = (item: NavItem): FilteredNavItem | null => {
            if (!isVisible(item)) {
                return null;
            }

            const filteredChildren = (item.children ?? [])
                .map(filterItem)
                .filter((child): child is FilteredNavItem => child !== null);

            const href = item.href === undefined ? undefined : toUrl(item.href);
            const ownCount = item.badgeKey ? (badges?.[item.badgeKey] ?? 0) : 0;
            const childrenCount = filteredChildren.reduce(
                (sum, child) => sum + child.count,
                0,
            );
            const count = ownCount + childrenCount;
            const hrefs = [
                ...(href !== undefined ? [href] : []),
                ...filteredChildren.flatMap((child) => child.hrefs),
            ];

            // EN: Hide container-only parents with no visible children. / ES: Oculta padres contenedores sin hijos visibles.
            if (href === undefined && filteredChildren.length === 0) {
                return null;
            }

            const children = filteredChildren.map(
                ({ count: _count, hrefs: _hrefs, ...child }) => child,
            );

            return {
                key: item.key,
                label: item.label,
                href,
                icon: item.icon,
                children: children.length > 0 ? children : undefined,
                // EN: Badge is shown by PortalSidebar when item/branch is collapsed.
                // ES: PortalSidebar muestra la insignia cuando el ítem/rama está colapsado.
                badge:
                    count > 0
                        ? createElement(CountBadge, {
                              count,
                              className: 'ml-auto',
                          })
                        : undefined,
                count,
                hrefs,
            };
        };

        const sections: PortalNavSection[] = [];
        const hrefs: string[] = [];
        let totalCount = 0;

        for (const section of navConfig) {
            const visibleItems = section.items
                .map(filterItem)
                .filter((item): item is FilteredNavItem => item !== null);

            if (visibleItems.length === 0) {
                continue;
            }

            const items = visibleItems.map(
                ({ count: _count, hrefs: itemHrefs, ...item }) => {
                    hrefs.push(...itemHrefs);
                    return item;
                },
            );

            const sectionCount = visibleItems.reduce(
                (sum, item) => sum + item.count,
                0,
            );
            totalCount += sectionCount;

            sections.push({
                label: section.label,
                items,
                featured: section.featured,
                collapsible: section.collapsible,
                // EN: Collapsible sections show their aggregate counter only
                // while collapsed (PortalSidebar decides when to render it).
                // ES: Las secciones plegables muestran su contador agregado
                // solo estando plegadas (PortalSidebar decide cuándo pintarlo).
                badge:
                    section.collapsible && sectionCount > 0
                        ? createElement(CountBadge, {
                              count: sectionCount,
                              className: 'ml-1',
                          })
                        : undefined,
            });
        }

        // EN: Link matching the current page exactly. When several routes
        // share a prefix, the most specific one wins, so only one item is
        // highlighted (same rule the admin layout used before this hook).
        // ES: Enlace que corresponde exactamente a la página actual. Cuando
        // varias rutas comparten prefijo gana la más específica, así que sólo
        // se resalta un elemento (misma regla que usaba el layout admin antes
        // de este hook).
        const activeKey =
            activeKeyOverride !== undefined
                ? activeKeyOverride
                : hrefs
                      .filter((href) => isCurrentOrParentUrl(href))
                      .reduce<string | null>(
                          (longest, href) =>
                              longest === null || href.length > longest.length
                                  ? href
                                  : longest,
                          null,
                      );

        return { sections, activeKey, totalCount };
    }, [
        navConfig,
        access,
        badges,
        isItemVisible,
        isCurrentOrParentUrl,
        activeKeyOverride,
    ]);
}
