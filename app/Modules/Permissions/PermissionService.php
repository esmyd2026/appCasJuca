<?php

namespace App\Modules\Permissions;

use App\Modules\Audit\AuditLogger;
use Spatie\Permission\Models\Permission;

class PermissionService
{
    public function __construct(private AuditLogger $auditLogger) {}

    public function create(string $name): Permission
    {
        $permission = Permission::create(['name' => $name, 'guard_name' => 'web']);

        $this->auditLogger->log('permissions.create', $permission);

        return $permission;
    }

    public function delete(Permission $permission): void
    {
        $this->auditLogger->log('permissions.delete', $permission, ['name' => $permission->name]);

        $permission->delete();
    }
}
