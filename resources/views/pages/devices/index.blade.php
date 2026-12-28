<?php

use App\Models\Device;
use App\Modules\Devices\DeviceService;
use Illuminate\Support\Facades\Gate;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\WithPagination;

new #[Layout('layouts::app')] #[Title('Dispositivos')] class extends Component
{
    use WithPagination;

    public function deactivate(Device $device, DeviceService $deviceService): void
    {
        Gate::authorize('devices.disable');

        $deviceService->deactivate($device);
    }

    public function activate(Device $device, DeviceService $deviceService): void
    {
        Gate::authorize('devices.edit');

        $deviceService->activate($device);
    }

    public function revoke(Device $device, DeviceService $deviceService): void
    {
        Gate::authorize('devices.disable');

        $deviceService->revoke($device);

        session()->flash('success', "Se revocó el acceso del dispositivo {$device->uuid}.");
    }

    public function with(): array
    {
        return [
            'devices' => Device::with('user')->latest('updated_at')->paginate(15),
        ];
    }
};
?>

<div class="space-y-4">
    <div class="flex items-center justify-end">
        @can('devices.create')
            <a href="{{ route('devices.create') }}" wire:navigate class="rounded-md bg-slate-900 px-4 py-2 text-sm font-medium text-white hover:bg-slate-800">
                Registrar dispositivo
            </a>
        @endcan
    </div>

    <div class="overflow-hidden rounded-lg border border-slate-200 bg-white">
        <table class="min-w-full divide-y divide-slate-200 text-sm">
            <thead class="bg-slate-50 text-left text-xs font-medium uppercase tracking-wide text-slate-500">
                <tr>
                    <th class="px-4 py-3">UUID</th>
                    <th class="px-4 py-3">Modelo</th>
                    <th class="px-4 py-3">Usuario asignado</th>
                    <th class="px-4 py-3">Versión app</th>
                    <th class="px-4 py-3">Última sincronización</th>
                    <th class="px-4 py-3">Última IP</th>
                    <th class="px-4 py-3">Estado</th>
                    <th class="px-4 py-3"></th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                @foreach ($devices as $device)
                    <tr wire:key="device-{{ $device->id }}">
                        <td class="px-4 py-3 font-mono text-xs text-slate-500">{{ $device->uuid }}</td>
                        <td class="px-4 py-3 text-slate-700">{{ $device->model ?? '—' }}</td>
                        <td class="px-4 py-3 text-slate-500">{{ $device->user?->fullName() ?? 'Sin asignar' }}</td>
                        <td class="px-4 py-3 text-slate-500">{{ $device->app_version ?? '—' }}</td>
                        <td class="px-4 py-3 text-slate-400">{{ $device->last_sync_at?->diffForHumans() ?? 'Nunca' }}</td>
                        <td class="px-4 py-3 font-mono text-xs text-slate-400">{{ $device->last_ip_address ?? '—' }}</td>
                        <td class="px-4 py-3">
                            @if ($device->revoked_at)
                                <span class="rounded-full bg-red-100 px-2 py-0.5 text-xs font-medium text-red-700">Revocado</span>
                            @elseif ($device->is_active)
                                <span class="rounded-full bg-emerald-100 px-2 py-0.5 text-xs font-medium text-emerald-700">Activo</span>
                            @else
                                <span class="rounded-full bg-slate-200 px-2 py-0.5 text-xs font-medium text-slate-600">Inactivo</span>
                            @endif
                        </td>
                        <td class="px-4 py-3 text-right">
                            <div class="flex items-center justify-end gap-3">
                                @can('devices.edit')
                                    @if (! $device->is_active && ! $device->revoked_at)
                                        <button type="button" wire:click="activate({{ $device->id }})" class="text-slate-500 hover:text-slate-800">Activar</button>
                                    @endif
                                @endcan
                                @can('devices.disable')
                                    @if ($device->is_active)
                                        <button type="button" wire:click="deactivate({{ $device->id }})" wire:confirm="¿Desactivar este dispositivo?" class="text-slate-500 hover:text-slate-800">Desactivar</button>
                                    @endif
                                    @unless ($device->revoked_at)
                                        <button type="button" wire:click="revoke({{ $device->id }})" wire:confirm="¿Revocar el acceso de este dispositivo? Esta acción cerrará su sesión activa." class="text-slate-500 hover:text-red-700">Revocar</button>
                                    @endunless
                                @endcan
                            </div>
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>

    {{ $devices->links() }}
</div>
