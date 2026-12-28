<?php

namespace App\Modules\Authentication;

use App\Models\User;
use App\Modules\Audit\AuditLogger;
use App\Modules\Devices\DeviceService;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Date;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Request;
use Illuminate\Validation\ValidationException;

class AuthService
{
    public function __construct(
        private AuditLogger $auditLogger,
        private DeviceService $deviceService,
    ) {}

    /**
     * Verify credentials and account status shared by both the API (token) and
     * web (session) login flows.
     */
    public function attempt(string $login, string $password): User
    {
        $user = User::query()
            ->where('username', $login)
            ->orWhere('email', $login)
            ->first();

        if (! $user || ! Hash::check($password, $user->password)) {
            throw ValidationException::withMessages([
                'username' => __('Las credenciales proporcionadas son incorrectas.'),
            ]);
        }

        if (! $user->is_active) {
            throw ValidationException::withMessages([
                'username' => __('Esta cuenta se encuentra desactivada.'),
            ]);
        }

        return $user;
    }

    /**
     * @return array{user: User, token: string}
     */
    public function login(
        string $login,
        string $password,
        ?string $deviceUuid = null,
        ?string $deviceModel = null,
        ?string $appVersion = null,
    ): array {
        $user = $this->attempt($login, $password);

        if ($deviceUuid) {
            $this->deviceService->findOrRegisterForLogin($deviceUuid, $user, $deviceModel, $appVersion);
        }

        $token = $user->createToken($deviceUuid ?? 'default')->plainTextToken;

        $this->recordSuccessfulLogin($user, $deviceUuid);

        return ['user' => $user, 'token' => $token];
    }

    public function loginForWeb(string $login, string $password): User
    {
        $user = $this->attempt($login, $password);

        Auth::guard('web')->login($user);

        $this->recordSuccessfulLogin($user);

        return $user;
    }

    public function logout(User $user): void
    {
        $user->currentAccessToken()?->delete();

        $this->auditLogger->log('auth.logout', $user);
    }

    public function logoutWeb(User $user): void
    {
        Auth::guard('web')->logout();

        $this->auditLogger->log('auth.logout', $user);
    }

    private function recordSuccessfulLogin(User $user, ?string $deviceUuid = null): void
    {
        $user->forceFill([
            'last_login_at' => Date::now(),
            'last_ip_address' => Request::ip(),
        ])->save();

        $this->auditLogger->log('auth.login', $user, ['device_uuid' => $deviceUuid, 'ip' => Request::ip()]);
    }
}
