import { useMemo } from 'react';
import { usePage } from '@inertiajs/react';
import type { Auth, User } from '@/types';

export type UseAccess = {
    /**
     * EN: Returns true only when every given permission is granted.
     * ES: Devuelve true solo cuando se tienen todos los permisos indicados.
     */
    hasPermission: (...permissions: string[]) => boolean;
    /**
     * EN: Returns true when at least one of the given permissions is granted.
     * ES: Devuelve true cuando se tiene al menos uno de los permisos indicados.
     */
    hasAnyPermission: (...permissions: string[]) => boolean;
    hasRole: (...roles: string[]) => boolean;
    hasAnyRole: (...roles: string[]) => boolean;
    /**
     * EN: Alias of `hasPermission` for readability at call sites.
     * ES: Alias de `hasPermission` para legibilidad en los puntos de uso.
     */
    canAccess: (...permissions: string[]) => boolean;
    isSuperAdmin: boolean;
    /**
     * EN: Single-role label for the header; cosmetic for multi-role users.
     * ES: Etiqueta de un solo rol para el encabezado; cosmética para usuarios multi-rol.
     */
    portalRole: string | null;
    portalRoleLabel: string | null;
    user: User | null;
};

/**
 * EN: Single read-only accessor for the roles and permissions that Inertia
 * already shares on every request. It is a UI/UX helper ONLY: nothing here
 * grants or denies access. Real authorization always lives in the backend
 * (`permission:*` route middleware, Gates/Policies in controllers, and the
 * `BelongsToCampus` global scopes for campus isolation).
 * ES: Accesor único de solo lectura para los roles y permisos que Inertia ya
 * comparte en cada request. Es un auxiliar SOLO de UI/UX: aquí no se otorga ni
 * se niega acceso. La autorización real siempre vive en el backend (middleware
 * `permission:*` en rutas, Gates/Policies en controladores y scopes globales
 * `BelongsToCampus` para el aislamiento por sede).
 *
 * EN: The `super_admin` expansion happens server-side
 * (`HandleInertiaRequests::permissionNames()` merges every permission of the
 * system), so this hook never replicates that logic on the client.
 * ES: La expansión de `super_admin` ocurre en el servidor
 * (`HandleInertiaRequests::permissionNames()` fusiona todos los permisos del
 * sistema), así que este hook nunca replica esa lógica en el cliente.
 */
export function useAccess(): UseAccess {
    const { auth } = usePage<{ auth: Auth }>().props;

    return useMemo(() => {
        const user = auth?.user ?? null;
        const permissions = new Set(user?.permissions ?? []);
        const roles = new Set(user?.roles ?? []);

        const hasPermission = (...required: string[]): boolean =>
            required.every((permission) => permissions.has(permission));

        const hasAnyPermission = (...required: string[]): boolean =>
            required.some((permission) => permissions.has(permission));

        const hasRole = (...required: string[]): boolean =>
            required.every((role) => roles.has(role));

        const hasAnyRole = (...required: string[]): boolean =>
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
            user,
        };
    }, [auth]);
}
