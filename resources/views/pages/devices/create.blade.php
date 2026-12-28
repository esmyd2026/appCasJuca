<?php

use App\Models\Device;
use App\Models\User;
use App\Modules\Audit\AuditLogger;
use Illuminate\Support\Str;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

new #[Layout('layouts::app')] #[Title('Registrar dispositivo')] class extends Component
{
    public string $uuid = '';

    public string $model = '';

    public ?int $user_id = null;

    public function mount(): void
    {
        $this->uuid = (string) Str::uuid();
    }

    #[Computed]
    public function users()
    {
        return User::orderBy('name')->get(['id', 'name', 'last_name', 'username']);
    }

    protected function rules(): array
    {
        return [
            'uuid' => ['required', 'uuid', 'unique:devices,uuid'],
            'model' => ['nullable', 'string', 'max:255'],
            'user_id' => ['nullable', 'exists:users,id'],
        ];
    }

    public function save(AuditLogger $auditLogger): void
    {
        $data = $this->validate();

        $device = Device::create([
            'uuid' => $data['uuid'],
            'model' => $data['model'],
            'user_id' => $data['user_id'],
            'is_active' => true,
        ]);

        $auditLogger->log('devices.create', $device);

        session()->flash('success', 'Dispositivo registrado correctamente.');

        $this->redirect(route('devices.index'), navigate: true);
    }
};
?>

<div class="max-w-lg space-y-6">
    <form wire:submit="save" class="space-y-4 rounded-lg border border-slate-200 bg-white p-6">
        <div>
            <label class="block text-sm font-medium text-slate-700">UUID del dispositivo</label>
            <input type="text" wire:model="uuid" class="mt-1 block w-full rounded-md border-slate-300 font-mono text-sm shadow-sm">
            @error('uuid') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
        </div>

        <div>
            <label class="block text-sm font-medium text-slate-700">Modelo</label>
            <input type="text" wire:model="model" placeholder="Zebra TC21" class="mt-1 block w-full rounded-md border-slate-300 shadow-sm">
            @error('model') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
        </div>

        <div>
            <label class="block text-sm font-medium text-slate-700">Asignar a usuario</label>
            <select wire:model="user_id" class="mt-1 block w-full rounded-md border-slate-300 shadow-sm">
                <option value="">Sin asignar</option>
                @foreach ($this->users as $user)
                    <option value="{{ $user->id }}">{{ $user->fullName() }} ({{ $user->username }})</option>
                @endforeach
            </select>
            @error('user_id') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
        </div>

        <div class="flex items-center gap-3 pt-2">
            <button type="submit" class="rounded-md bg-slate-900 px-4 py-2 text-sm font-medium text-white hover:bg-slate-800">
                Guardar
            </button>
            <a href="{{ route('devices.index') }}" wire:navigate class="text-sm text-slate-500 hover:text-slate-800">Cancelar</a>
        </div>
    </form>
</div>
