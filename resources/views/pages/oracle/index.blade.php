<?php

use App\Modules\Oracle\OracleService;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

new #[Layout('layouts::app')] #[Title('Conexión Oracle')] class extends Component
{
    public ?bool $connected = null;

    public string $message = '';

    public ?float $latencyMs = null;

    public bool $checking = false;

    public function test(OracleService $oracleService): void
    {
        $this->checking = true;

        $result = $oracleService->checkConnection();

        $this->connected = $result['connected'];
        $this->message = $result['message'];
        $this->latencyMs = $result['latency_ms'];
        $this->checking = false;
    }

    public function with(): array
    {
        return [
            'config' => [
                'tns' => config('database.connections.oracle.tns'),
                'host' => config('database.connections.oracle.host'),
                'port' => config('database.connections.oracle.port'),
                'service_name' => config('database.connections.oracle.service_name'),
            ],
        ];
    }
};
?>

<div class="max-w-2xl space-y-6">
    <div class="rounded-lg border border-slate-200 bg-white p-6">
        <h2 class="text-sm font-semibold text-slate-800">Configuración actual</h2>
        <dl class="mt-3 grid grid-cols-2 gap-y-2 text-sm">
            @if ($config['tns'])
                <dt class="text-slate-500">Alias TNS</dt>
                <dd class="font-mono text-slate-700">{{ $config['tns'] }}</dd>
            @else
                <dt class="text-slate-500">Host</dt>
                <dd class="font-mono text-slate-700">{{ $config['host'] ?: '— no configurado —' }}</dd>
                <dt class="text-slate-500">Puerto</dt>
                <dd class="font-mono text-slate-700">{{ $config['port'] }}</dd>
                <dt class="text-slate-500">Service name</dt>
                <dd class="font-mono text-slate-700">{{ $config['service_name'] ?: '— no configurado —' }}</dd>
            @endif
        </dl>
        <p class="mt-3 text-xs text-slate-400">
            Estos valores se definen mediante variables de entorno (ORACLE_TNS o ORACLE_HOST/PORT/SERVICE_NAME,
            ORACLE_USERNAME, ORACLE_PASSWORD) y nunca se escriben en el código fuente.
        </p>
    </div>

    <div class="rounded-lg border border-slate-200 bg-white p-6">
        <div class="flex items-center justify-between">
            <h2 class="text-sm font-semibold text-slate-800">Estado de la conexión</h2>
            <button
                type="button"
                wire:click="test"
                wire:loading.attr="disabled"
                class="rounded-md bg-slate-900 px-4 py-2 text-sm font-medium text-white hover:bg-slate-800 disabled:opacity-60"
            >
                <span wire:loading.remove>Probar conexión</span>
                <span wire:loading>Probando...</span>
            </button>
        </div>

        @if ($connected !== null)
            <div class="mt-4 rounded-md border px-4 py-3 text-sm {{ $connected ? 'border-emerald-200 bg-emerald-50 text-emerald-800' : 'border-red-200 bg-red-50 text-red-700' }}">
                {{ $message }}
                @if ($latencyMs !== null)
                    <span class="text-xs opacity-75">({{ $latencyMs }} ms)</span>
                @endif
            </div>
        @endif
    </div>
</div>
