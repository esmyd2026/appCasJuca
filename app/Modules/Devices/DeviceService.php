<?php

namespace App\Modules\Devices;

use App\Models\Device;
use App\Models\User;
use App\Modules\Audit\AuditLogger;
use Illuminate\Support\Facades\Date;
use Illuminate\Support\Facades\Request;

class DeviceService
{
    public function __construct(private AuditLogger $auditLogger) {}

    /**
     * Register a new device on first contact, or reattach an existing one to the
     * logging-in user. Throws a 403 when the device has been disabled or revoked.
     */
    public function findOrRegisterForLogin(string $uuid, User $user, ?string $model, ?string $appVersion): Device
    {
        $device = Device::where('uuid', $uuid)->first();

        if ($device && (! $device->is_active || $device->revoked_at)) {
            abort(403, 'Este dispositivo no está autorizado. Contacte al administrador.');
        }

        if (! $device) {
            $device = new Device(['uuid' => $uuid]);
        }

        $device->fill([
            'user_id' => $user->getKey(),
            'model' => $model ?? $device->model,
            'app_version' => $appVersion ?? $device->app_version,
            'last_sync_at' => Date::now(),
            'last_ip_address' => Request::ip(),
            'is_active' => $device->is_active ?? true,
        ])->save();

        return $device;
    }

    public function activate(Device $device): Device
    {
        $device->update(['is_active' => true, 'revoked_at' => null]);
        $this->auditLogger->log('devices.activate', $device);

        return $device;
    }

    public function deactivate(Device $device): Device
    {
        $device->update(['is_active' => false]);
        $this->auditLogger->log('devices.deactivate', $device);

        return $device;
    }

    public function revoke(Device $device): Device
    {
        $device->update(['is_active' => false, 'revoked_at' => Date::now()]);
        $device->user?->tokens()->where('name', $device->uuid)->delete();
        $this->auditLogger->log('devices.revoke', $device);

        return $device;
    }
}
