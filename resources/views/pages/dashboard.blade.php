<?php

use App\Models\AuditLog;
use App\Models\Cliente;
use App\Models\Device;
use App\Models\User;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

new #[Layout('layouts::app')] #[Title('Dashboard')] class extends Component
{
    #[Computed]
    public function stats(): array
    {
        return [
            'users_total' => User::count(),
            'users_active' => User::where('is_active', true)->count(),
            'devices_total' => Device::count(),
            'devices_active' => Device::where('is_active', true)->count(),
            'clientes_pending' => Cliente::pending()->count(),
            'clientes_synced' => Cliente::synced()->count(),
        ];
    }

    #[Computed]
    public function recentLogins()
    {
        return User::query()
            ->whereNotNull('last_login_at')
            ->orderByDesc('last_login_at')
            ->limit(5)
            ->get(['id', 'name', 'last_name', 'username', 'last_login_at']);
    }

    #[Computed]
    public function recentSyncs()
    {
        return AuditLog::query()
            ->whereIn('action', ['sync.test', 'clientes.store'])
            ->with('user')
            ->latest('created_at')
            ->limit(5)
            ->get();
    }
};
?>

<div class="space-y-6">
    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-4">
        <div class="rounded-lg border border-slate-200 bg-white p-5">
            <p class="text-sm text-slate-500">Usuarios registrados</p>
            <p class="mt-1 text-2xl font-semibold text-slate-900">{{ $this->stats['users_total'] }}</p>
        </div>
        <div class="rounded-lg border border-slate-200 bg-white p-5">
            <p class="text-sm text-slate-500">Usuarios activos</p>
            <p class="mt-1 text-2xl font-semibold text-slate-900">{{ $this->stats['users_active'] }}</p>
        </div>
        <div class="rounded-lg border border-slate-200 bg-white p-5">
            <p class="text-sm text-slate-500">Dispositivos registrados</p>
            <p class="mt-1 text-2xl font-semibold text-slate-900">{{ $this->stats['devices_total'] }}</p>
        </div>
        <div class="rounded-lg border border-slate-200 bg-white p-5">
            <p class="text-sm text-slate-500">Dispositivos activos</p>
            <p class="mt-1 text-2xl font-semibold text-slate-900">{{ $this->stats['devices_active'] }}</p>
        </div>
    </div>

    <div class="rounded-lg border border-slate-200 bg-white">
        <div class="border-b border-slate-200 px-5 py-3">
            <h2 class="text-sm font-semibold text-slate-800">Últimas conexiones</h2>
        </div>
        <ul class="divide-y divide-slate-100">
            @forelse ($this->recentLogins as $user)
                <li class="flex items-center justify-between px-5 py-3 text-sm">
                    <span class="text-slate-700">{{ $user->fullName() }} ({{ $user->username }})</span>
                    <span class="text-slate-400">{{ $user->last_login_at->diffForHumans() }}</span>
                </li>
            @empty
                <li class="px-5 py-3 text-sm text-slate-400">Sin conexiones registradas todavía.</li>
            @endforelse
        </ul>
    </div>

    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
        <div class="rounded-lg border border-slate-200 bg-white p-5">
            <p class="text-sm text-slate-500">Clientes pendientes de sincronizar con Oracle</p>
            <p class="mt-1 text-2xl font-semibold text-slate-900">{{ $this->stats['clientes_pending'] }}</p>
        </div>
        <div class="rounded-lg border border-slate-200 bg-white p-5">
            <p class="text-sm text-slate-500">Clientes ya sincronizados</p>
            <p class="mt-1 text-2xl font-semibold text-slate-900">{{ $this->stats['clientes_synced'] }}</p>
        </div>
    </div>

    <div class="rounded-lg border border-slate-200 bg-white">
        <div class="flex items-center justify-between border-b border-slate-200 px-5 py-3">
            <h2 class="text-sm font-semibold text-slate-800">Últimos datos sincronizados desde dispositivos</h2>
            @can('sync.view')
                <a href="{{ route('oracle.sync-clientes') }}" wire:navigate class="text-xs font-medium text-slate-500 hover:text-slate-800">
                    Ver sincronización Oracle →
                </a>
            @endcan
        </div>
        <ul class="divide-y divide-slate-100">
            @forelse ($this->recentSyncs as $log)
                <li class="flex items-center justify-between px-5 py-3 text-sm">
                    <span class="text-slate-700">
                        {{ $log->user?->username ?? 'Dispositivo' }} —
                        <span class="font-mono text-xs text-slate-500">{{ $log->action }}</span>
                        @if (isset($log->metadata['note']))
                            : "{{ $log->metadata['note'] }}"
                        @elseif (isset($log->metadata['nombre']))
                            : {{ $log->metadata['nombre'] }}
                        @endif
                    </span>
                    <span class="text-slate-400">{{ $log->created_at->diffForHumans() }}</span>
                </li>
            @empty
                <li class="px-5 py-3 text-sm text-slate-400">Todavía no se ha sincronizado ningún dato.</li>
            @endforelse
        </ul>
    </div>
</div>
