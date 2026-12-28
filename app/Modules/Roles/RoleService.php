<?php

namespace App\Modules\Roles;

use App\Modules\Audit\AuditLogger;
use Spatie\Permission\Models\Role;

class RoleService
{
    public function __construct(private AuditLogger $auditLogger) {}

    /**
     * @param  array<int, string>  $permissionNames
     */
    public function create(string $name, array $permissionNames = []): Role
    {
        $role = Role::create(['name' => $name, 'guard_name' => 'web']);

        if ($permissionNames !== []) {
            $role->syncPermissions($permissionNames);
        }

        $this->auditLogger->log('roles.create', $role, ['permissions' => $permissionNames]);

        return $role;
    }

    /**
     * @param  array<int, string>  $permissionNames
     */
    public function update(Role $role, string $name, array $permissionNames): Role
    {
        $role->update(['name' => $name]);
        $role->syncPermissions($permissionNames);

        $this->auditLogger->log('roles.update', $role, ['permissions' => $permissionNames]);

        return $role;
    }

    public function delete(Role $role): void
    {
        $this->auditLogger->log('roles.delete', $role, ['name' => $role->name]);

        $role->delete();
    }
}
