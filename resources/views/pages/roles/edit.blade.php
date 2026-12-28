<?php

use App\Modules\Roles\RoleService;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

new #[Layout('layouts::app')] #[Title('Editar rol')] class extends Component
{
    public Role $role;

    public string $name = '';

    /** @var array<int, string> */
    public array $selectedPermissions = [];

    public function mount(Role $role): void
    {
        $this->role = $role;
        $this->name = $role->name;
        $this->selectedPermissions = $role->permissions->pluck('name')->all();
    }

    #[Computed]
    public function permissionGroups()
    {
        return Permission::orderBy('name')->get()->groupBy(fn ($permission) => str($permission->name)->before('.'));
    }

    protected function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255', 'unique:roles,name,'.$this->role->id],
            'selectedPermissions' => ['array'],
            'selectedPermissions.*' => ['string', 'exists:permissions,name'],
        ];
    }

    public function save(RoleService $roleService): void
    {
        $data = $this->validate();

        $roleService->update($this->role, $data['name'], $data['selectedPermissions']);

        session()->flash('success', 'Rol actualizado correctamente.');

        $this->redirect(route('roles.index'), navigate: true);
    }
};
?>

<div class="max-w-2xl space-y-6">
    <form wire:submit="save" class="space-y-4 rounded-lg border border-slate-200 bg-white p-6">
        <div>
            <label class="block text-sm font-medium text-slate-700">Nombre del rol</label>
            <input type="text" wire:model="name" class="mt-1 block w-full rounded-md border-slate-300 shadow-sm" @if($this->role->name === 'SUPERADMIN') disabled @endif>
            @error('name') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
        </div>

        <div>
            <span class="block text-sm font-medium text-slate-700">Permisos</span>
            <div class="mt-2 space-y-3">
                @foreach ($this->permissionGroups as $group => $permissions)
                    <div>
                        <p class="text-xs font-semibold uppercase text-slate-400">{{ $group }}</p>
                        <div class="mt-1 flex flex-wrap gap-4">
                            @foreach ($permissions as $permission)
                                <label class="flex items-center gap-2 text-sm text-slate-600">
                                    <input type="checkbox" wire:model="selectedPermissions" value="{{ $permission->name }}" class="rounded border-slate-300">
                                    {{ $permission->name }}
                                </label>
                            @endforeach
                        </div>
                    </div>
                @endforeach
            </div>
        </div>

        <div class="flex items-center gap-3 pt-2">
            <button type="submit" class="rounded-md bg-slate-900 px-4 py-2 text-sm font-medium text-white hover:bg-slate-800">
                Guardar
            </button>
            <a href="{{ route('roles.index') }}" wire:navigate class="text-sm text-slate-500 hover:text-slate-800">Cancelar</a>
        </div>
    </form>
</div>
