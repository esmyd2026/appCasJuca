<?php

use App\Models\AuditLog;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\WithPagination;

new #[Layout('layouts::app')] #[Title('Auditoría')] class extends Component
{
    use WithPagination;

    public function with(): array
    {
        return [
            'logs' => AuditLog::with('user')->latest('created_at')->paginate(25),
        ];
    }
};
?>

<div class="space-y-4">
    <div class="overflow-hidden rounded-lg border border-slate-200 bg-white">
        <table class="min-w-full divide-y divide-slate-200 text-sm">
            <thead class="bg-slate-50 text-left text-xs font-medium uppercase tracking-wide text-slate-500">
                <tr>
                    <th class="px-4 py-3">Fecha</th>
                    <th class="px-4 py-3">Usuario</th>
                    <th class="px-4 py-3">Acción</th>
                    <th class="px-4 py-3">IP</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                @foreach ($logs as $log)
                    <tr wire:key="log-{{ $log->id }}">
                        <td class="px-4 py-3 text-slate-400">{{ $log->created_at->format('Y-m-d H:i:s') }}</td>
                        <td class="px-4 py-3 text-slate-700">{{ $log->user?->username ?? 'Sistema' }}</td>
                        <td class="px-4 py-3 font-mono text-xs text-slate-600">{{ $log->action }}</td>
                        <td class="px-4 py-3 text-slate-400">{{ $log->ip_address ?? '—' }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>

    {{ $logs->links() }}
</div>
