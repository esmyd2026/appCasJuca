<?php

namespace App\Modules\Users;

use App\Models\User;
use App\Modules\Audit\AuditLogger;
use Illuminate\Support\Facades\Hash;

class UserService
{
    public function __construct(private AuditLogger $auditLogger) {}

    /**
     * @param  array{name: string, last_name?: ?string, username: string, email: string, password: string}  $data
     * @param  array<int, string>  $roleNames
     */
    public function create(array $data, array $roleNames = []): User
    {
        $user = User::create([
            ...$data,
            'password' => Hash::make($data['password']),
        ]);

        if ($roleNames !== []) {
            $user->syncRoles($roleNames);
        }

        $this->auditLogger->log('users.create', $user, ['roles' => $roleNames]);

        return $user;
    }

    /**
     * @param  array{name: string, last_name?: ?string, username: string, email: string}  $data
     */
    public function update(User $user, array $data): User
    {
        $user->update($data);

        $this->auditLogger->log('users.update', $user);

        return $user;
    }

    public function activate(User $user): User
    {
        $user->update(['is_active' => true]);
        $this->auditLogger->log('users.activate', $user);

        return $user;
    }

    public function deactivate(User $user): User
    {
        $user->update(['is_active' => false]);
        $this->auditLogger->log('users.deactivate', $user);

        return $user;
    }

    public function resetPassword(User $user, string $password): User
    {
        $user->update(['password' => Hash::make($password)]);
        $this->auditLogger->log('users.reset_password', $user);

        return $user;
    }

    /**
     * @param  array<int, string>  $roleNames
     */
    public function assignRoles(User $user, array $roleNames): User
    {
        $user->syncRoles($roleNames);
        $this->auditLogger->log('users.assign_roles', $user, ['roles' => $roleNames]);

        return $user;
    }

    public function revokeTokens(User $user): User
    {
        $user->tokens()->delete();
        $this->auditLogger->log('users.revoke_tokens', $user);

        return $user;
    }
}
