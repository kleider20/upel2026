<?php

namespace Database\Seeders\Concerns;

use App\Enums\Permission as PermissionEnum;
use App\Enums\Role as RoleEnum;
use App\Models\User;
use Illuminate\Database\Seeder;
use RuntimeException;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

/**
 * Centralizes synchronization of roles, permissions and users in seeders.
 *
 * Centraliza la sincronización de roles, permisos y usuarios en los seeders.
 *
 * @mixin Seeder
 */
trait SyncsRolePermissions
{
    /**
     * Guard used by system roles and permissions.
     *
     * Guard usado por los roles y permisos del sistema.
     */
    protected const SYNC_GUARD = 'web';

    /**
     * Invalidates Spatie's permission cache.
     *
     * Invalida la caché de permisos de Spatie.
     */
    protected function forgetPermissionCache(): void
    {
        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }

    /**
     * Creates permissions declared in the enum that do not yet exist.
     *
     * Crea los permisos declarados en el enum que aún no existan.
     */
    protected function syncPermissions(): void
    {
        foreach (PermissionEnum::cases() as $permission) {
            Permission::findOrCreate($permission->value, self::SYNC_GUARD);
        }

        $this->forgetPermissionCache();
    }

    /**
     * Creates the enum role if it does not exist and returns it.
     *
     * Crea el rol del enum si no existe y lo devuelve.
     */
    protected function syncRole(RoleEnum $role): Role
    {
        return Role::findOrCreate($role->value, self::SYNC_GUARD);
    }

    /**
     * Creates the role and synchronizes the permissions assigned to it.
     *
     * Crea el rol y sincroniza los permisos que le corresponden.
     */
    protected function syncRolePermissions(RoleEnum $role): Role
    {
        $roleModel = $this->syncRole($role);

        $roleModel->syncPermissions($this->permissionsForRole($role));

        return $roleModel;
    }

    /**
     * Synchronizes permissions for several roles at once.
     *
     * Sincroniza los permisos de varios roles a la vez.
     *
     * @param  array<int, RoleEnum>  $roles
     */
    protected function syncRolesPermissions(array $roles): void
    {
        foreach ($roles as $role) {
            $this->syncRolePermissions($role);
        }

        $this->forgetPermissionCache();
    }

    /**
     * Indicates whether the role already exists with the system guard.
     *
     * Indica si el rol ya existe con el guard del sistema.
     */
    protected function ensureRoleExists(RoleEnum $role): bool
    {
        return Role::query()
            ->where('name', $role->value)
            ->where('guard_name', self::SYNC_GUARD)
            ->exists();
    }

    /**
     * Assigns the given roles to the user that already exist in the database.
     *
     * Asigna al usuario los roles indicados que ya existen en la base de datos.
     *
     * @param  array<int, RoleEnum>  $roles
     */
    protected function assignExistingRoles(User $user, array $roles): void
    {
        $names = [];

        foreach ($roles as $role) {
            if ($this->ensureRoleExists($role)) {
                $names[] = $role->value;
            }
        }

        if ($names === []) {
            throw new RuntimeException(
                'Ninguno de los roles solicitados existe. Ejecute RolePermissionSeeder antes de sembrar usuarios.',
            );
        }

        $user->syncRoles($names);
    }

    /**
     * Creates or updates a user and assigns a single role.
     *
     * Crea o actualiza un usuario y le asigna un único rol.
     */
    protected function createUserWithRole(string $name, string $email, string $password, RoleEnum $role): User
    {
        return $this->createUserWithRoles($name, $email, $password, [$role]);
    }

    /**
     * Creates or updates a user and assigns multiple roles.
     *
     * Crea o actualiza un usuario y le asigna varios roles.
     *
     * @param  array<int, RoleEnum>  $roles
     */
    protected function createUserWithRoles(string $name, string $email, string $password, array $roles): User
    {
        $user = User::query()->updateOrCreate(
            ['email' => $email],
            [
                'name' => $name,
                'password' => $password,
            ],
        );

        if (! $user->hasVerifiedEmail()) {
            $user->markEmailAsVerified();
        }

        $this->assignExistingRoles($user, $roles);

        return $user;
    }

    /**
     * Synchronizes roles with their permissions and then creates the user.
     *
     * Sincroniza los roles con sus permisos y luego crea el usuario.
     *
     * @param  array<int, RoleEnum>  $roles
     */
    protected function createUserWithRolesAndSyncPermissions(
        string $name,
        string $email,
        string $password,
        array $roles,
    ): User {
        $this->syncPermissions();
        $this->syncRolesPermissions($roles);

        return $this->createUserWithRoles($name, $email, $password, $roles);
    }

    /**
     * Permissions assigned to each system role.
     *
     * Permisos que corresponden a cada rol del sistema.
     *
     * @return array<int, string>
     */
    protected function permissionsForRole(RoleEnum $role): array
    {
        return match ($role) {
            RoleEnum::SuperAdmin => PermissionEnum::values(PermissionEnum::cases()),
            RoleEnum::Admin => PermissionEnum::values(array_values(array_filter(
                PermissionEnum::cases(),
                static fn (PermissionEnum $permission): bool => ! in_array($permission, PermissionEnum::superAdminOnly(), true),
            ))),
            RoleEnum::Decano => array_values(array_unique(PermissionEnum::values([
                ...PermissionEnum::academic(),
                ...PermissionEnum::finance(),
                PermissionEnum::StudentsView,
                PermissionEnum::StudentsViewPrivate,
                PermissionEnum::AdmissionsView,
                PermissionEnum::AdmissionsReview,
                PermissionEnum::AdmissionsWindow,
                PermissionEnum::RolesManage,
                PermissionEnum::PasswordReset,
            ]))),
            RoleEnum::CoordinadorAcademico => PermissionEnum::values([
                ...PermissionEnum::academic(),
                PermissionEnum::StudentsView,
                PermissionEnum::PasswordReset,
            ]),
            RoleEnum::PersonalAdministrativo => PermissionEnum::values(PermissionEnum::finance()),
            RoleEnum::Profesor => [PermissionEnum::ProfessorPortal->value],
            RoleEnum::Estudiante => [PermissionEnum::StudentPortal->value],
            RoleEnum::Graduado => [PermissionEnum::GraduatePortal->value],
        };
    }
}
