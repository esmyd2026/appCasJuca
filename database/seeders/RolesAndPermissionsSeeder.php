<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

class RolesAndPermissionsSeeder extends Seeder
{
    /**
     * Initial permission catalog, following the resource.action convention.
     * Modules not yet built (inventory, sync) are pre-seeded so role
     * assignments do not need to change again once those phases land.
     *
     * @var array<int, string>
     */
    private const PERMISSIONS = [
        'users.view', 'users.create', 'users.edit', 'users.delete', 'users.assign_roles',
        'roles.view', 'roles.create', 'roles.edit', 'roles.delete', 'roles.assign_permissions',
        'permissions.view', 'permissions.manage',
        'devices.view', 'devices.create', 'devices.edit', 'devices.disable',
        'inventory.view', 'inventory.create', 'inventory.edit', 'inventory.delete',
        'sync.view', 'sync.execute', 'sync.retry',
        'reports.view', 'reports.export',
        'settings.view', 'settings.edit',
        'audit.view',
        'oracle.view',
    ];

    /**
     * @var array<string, array<int, string>>
     */
    private const ROLES = [
        'ADMINISTRADOR' => [
            'users.view', 'users.create', 'users.edit', 'users.delete', 'users.assign_roles',
            'roles.view', 'roles.create', 'roles.edit', 'roles.delete', 'roles.assign_permissions',
            'permissions.view', 'permissions.manage',
            'devices.view', 'devices.create', 'devices.edit', 'devices.disable',
            'settings.view', 'settings.edit',
            'audit.view', 'reports.view', 'oracle.view', 'sync.view', 'sync.execute', 'sync.retry',
        ],
        'SUPERVISOR' => [
            'users.view', 'devices.view', 'inventory.view', 'sync.view', 'reports.view', 'audit.view',
            'oracle.view',
        ],
        'OPERADOR' => [
            'inventory.view', 'inventory.create', 'inventory.edit', 'sync.view', 'sync.execute',
        ],
        'CONSULTA' => [
            'users.view', 'roles.view', 'permissions.view', 'devices.view',
            'inventory.view', 'sync.view', 'reports.view', 'audit.view',
        ],
    ];

    public function run(): void
    {
        // The permission cache can persist across requests (e.g. CACHE_STORE=database)
        // and go stale from an earlier boot that ran before any permissions existed.
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        foreach (self::PERMISSIONS as $permission) {
            Permission::findOrCreate($permission, 'web');
        }

        $superadmin = Role::findOrCreate('SUPERADMIN', 'web');
        $superadmin->syncPermissions(self::PERMISSIONS);

        foreach (self::ROLES as $roleName => $permissions) {
            $role = Role::findOrCreate($roleName, 'web');
            $role->syncPermissions($permissions);
        }
    }
}
