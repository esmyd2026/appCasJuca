<?php

use App\Models\Cliente;
use App\Modules\Oracle\ClienteOracleSyncService;
use Illuminate\Support\Facades\Gate;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\WithPagination;

new #[Layout('layouts::app')] #[Title('Sincronización Oracle · Clientes')] class extends Component
{
    use WithPagination;

    public string $statusFilter = 'pending';

    /** @var array<int, int> */
    public array $selectedIds = [];

    /** @var array<int, string> */
    public array $selectedFields = [];

    public ?string $resultMessage = null;

    public function mount(ClienteOracleSyncService $syncService): void
    {
        $this->selectedFields = $syncService->availableFields();
    }

    public function updatingStatusFilter(): void
    {
        $this->resetPage();
        $this->selectedIds = [];
    }

    public function toggleSelectAll(): void
    {
        $idsOnPage = $this->clientesQuery()->pluck('id')->all();

        $this->selectedIds = array_values(array_unique(
            count(array_intersect($idsOnPage, $this->selectedIds)) === count($idsOnPage)
                ? array_diff($this->selectedIds, $idsOnPage)
                : array_merge($this->selectedIds, $idsOnPage),
        ));
    }

    public function sync(ClienteOracleSyncService $syncService): void
    {
        Gate::authorize('sync.execute');

        if ($this->selectedIds === [] || $this->selectedFields === []) {
            $this->resultMessage = 'Seleccione al menos un cliente y un campo para sincronizar.';

            return;
        }

        $result = $syncService->syncSelected($this->selectedIds, $this->selectedFields);

        $this->resultMessage = "{$result['synced']} sincronizado(s), {$result['failed']} con error.";

        if ($result['errors'] !== []) {
            $this->resultMessage .= ' '.implode(' | ', array_slice($result['errors'], 0, 3));
        }

        $this->selectedIds = [];
    }

    /**
     * @return \Illuminate\Database\Eloquent\Builder<Cliente>
     */
    private function clientesQuery(): \Illuminate\Database\Eloquent\Builder
    {
        return Cliente::query()->when(
            $this->statusFilter !== 'all',
            fn ($query) => $this->statusFilter === 'pending' ? $query->pending() : $query->synced(),
        );
    }

    public function with(): array
    {
        return [
            'clientes' => $this->clientesQuery()->latest()->paginate(15),
            'availableFields' => app(ClienteOracleSyncService::class)->availableFields(),
            'oracleTable' => config('oracle_sync.clientes.oracle_table'),
        ];
    }
};
?>

<div class="space-y-4">
    <div class="rounded-lg border border-slate-200 bg-white p-4 text-sm text-slate-600">
        Esta pantalla envía registros de la tabla MySQL <code class="font-mono">clientes</code> (capturados desde la
        app móvil) hacia la tabla Oracle <code class="font-mono">{{ $oracleTable }}</code>. El mapeo de campos se
        define en <code class="font-mono">config/oracle_sync.php</code>.
    </div>

    @if ($resultMessage)
        <div class="rounded-md border border-slate-200 bg-slate-50 px-4 py-3 text-sm text-slate-700">
            {{ $resultMessage }}
        </div>
    @endif

    <div class="flex flex-wrap items-center justify-between gap-4 rounded-lg border border-slate-200 bg-white p-4">
        <div class="flex items-center gap-2 text-sm">
            <span class="font-medium text-slate-700">Campos a sincronizar:</span>
            @foreach ($availableFields as $field)
                <label class="flex items-center gap-1 rounded-full border border-slate-300 px-2 py-1 text-xs">
                    <input type="checkbox" wire:model="selectedFields" value="{{ $field }}" @disabled($field === 'uuid')>
                    {{ $field }}
                </label>
            @endforeach
        </div>

        <div class="flex items-center gap-3">
            <select wire:model.live="statusFilter" class="rounded-md border-slate-300 text-sm">
                <option value="pending">Pendientes</option>
                <option value="synced">Ya sincronizados</option>
                <option value="all">Todos</option>
            </select>

            @can('sync.execute')
                <button
                    type="button"
                    wire:click="sync"
                    wire:loading.attr="disabled"
                    class="rounded-md bg-slate-900 px-4 py-2 text-sm font-medium text-white hover:bg-slate-800 disabled:opacity-60"
                >
                    Sincronizar seleccionados ({{ count($selectedIds) }})
                </button>
            @endcan
        </div>
    </div>

    <div class="overflow-hidden rounded-lg border border-slate-200 bg-white">
        <table class="min-w-full divide-y divide-slate-200 text-sm">
            <thead class="bg-slate-50 text-left text-xs font-medium uppercase tracking-wide text-slate-500">
                <tr>
                    <th class="px-4 py-3">
                        <input type="checkbox" wire:click="toggleSelectAll">
                    </th>
                    <th class="px-4 py-3">Nombre</th>
                    <th class="px-4 py-3">Cédula</th>
                    <th class="px-4 py-3">Ciudad</th>
                    <th class="px-4 py-3">Origen</th>
                    <th class="px-4 py-3">Estado Oracle</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                @forelse ($clientes as $cliente)
                    <tr wire:key="cliente-{{ $cliente->id }}">
                        <td class="px-4 py-3">
                            <input type="checkbox" wire:model="selectedIds" value="{{ $cliente->id }}">
                        </td>
                        <td class="px-4 py-3 text-slate-700">{{ $cliente->nombre }}</td>
                        <td class="px-4 py-3 text-slate-500">{{ $cliente->cedula }}</td>
                        <td class="px-4 py-3 text-slate-500">{{ $cliente->ciudad ?? '—' }}</td>
                        <td class="px-4 py-3 text-slate-500">{{ $cliente->origen ?? '—' }}</td>
                        <td class="px-4 py-3">
                            @if ($cliente->oracle_synced_at)
                                <span class="rounded-full bg-emerald-100 px-2 py-0.5 text-xs font-medium text-emerald-700">
                                    Sincronizado {{ $cliente->oracle_synced_at->diffForHumans() }}
                                </span>
                            @elseif ($cliente->oracle_sync_error)
                                <span class="rounded-full bg-red-100 px-2 py-0.5 text-xs font-medium text-red-700" title="{{ $cliente->oracle_sync_error }}">
                                    Error
                                </span>
                            @else
                                <span class="rounded-full bg-slate-200 px-2 py-0.5 text-xs font-medium text-slate-600">
                                    Pendiente
                                </span>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="6" class="px-4 py-6 text-center text-slate-400">No hay clientes en este filtro.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    {{ $clientes->links() }}
</div>
