<?php

use App\Enums\Role;
use App\Models\User;
use Illuminate\Support\Facades\Broadcast;

/*
 * EN: Private channel for a single authenticated user (notifications/badges).
 * ES: Canal privado para un usuario autenticado (notificaciones/insignias).
 */
Broadcast::channel('App.Models.User.{id}', function (User $user, int $id): bool {
    return (int) $user->id === $id;
});

/*
 * EN: Private channel for administrative staff scoped to a campus. Superadmins
 * may listen to any campus; other admin-portal roles are limited to their own.
 * ES: Canal privado para personal administrativo acotado a una sede. Los
 * superadministradores pueden escuchar cualquier sede; los demás roles del
 * portal administrativo quedan limitados a la suya.
 */
Broadcast::channel('campus.{campusId}', function (User $user, int $campusId): bool {
    if (! $user->hasAnyRole(Role::adminPortalValues())) {
        return false;
    }

    if ($user->hasRole(Role::SuperAdmin->value)) {
        return true;
    }

    return $user->campus_id !== null && (int) $user->campus_id === $campusId;
});
