<?php

use App\Modules\Permissions\PermissionService;
use Illuminate\Support\Facades\Gate;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;
use Spatie\Permission\Models\Permission;

new #[Layout('layouts::app')] #[Title('Permisos')] class extends Component
{
    public string $name = '';

    public function create(PermissionService $permissionService): void
    {
        Gate::authorize('permissions.manage');

        $this->validate(['name' => ['required', 'string', 'max:255', 'unique:permissions,name', 'regex:/^[a-z_]+\.[a-z_]+$/']], [
            'name.regex' => 'El permiso debe seguir la convención recurso.accion, por ejemplo inventory.view.',
        ]);

        $permissionService->create($this->name);

        $this->reset('name');

        session()->flash('success', 'Permiso creado correctamente.');
    }

    public function delete(Permission $permission, PermissionService $permissionService): void
    {
        Gate::authorize('permissions.manage');

        if ($permission->roles()->exists()) {
            session()->flash('error', "No se puede eliminar {$permission->name} porque está asignado a uno o más roles.");

            return;
        }

        $permissionService->delete($permission);
    }

    public function with(): array
    {
        return [
            'permissions' => Permission::withCount('roles')->orderBy('name')->get(),
        ];
    }
};
?>

<div class="space-y-6">
    <div class="flex gap-2 text-sm">
        @can('roles.view')
            <a href="{{ route('roles.index') }}" wire:navigate class="rounded-md px-3 py-1.5 font-medium text-slate-600 hover:bg-slate-100">Roles</a>
        @endcan
        <span class="rounded-md bg-slate-900 px-3 py-1.5 font-medium text-white">Permisos</span>
    </div>

    @if (session('error'))
        <div class="rounded-md border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700">{{ session('error') }}</div>
    @endif

    @can('permissions.manage')
        <form wire:submit="create" class="flex items-end gap-3 rounded-lg border border-slate-200 bg-white p-4">
            <div class="flex-1">
                <label class="block text-sm font-medium text-slate-700">Nuevo permiso</label>
                <input type="text" wire:model="name" placeholder="recurso.accion" class="mt-1 block w-full rounded-md border-slate-300 shadow-sm">
                @error('name') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
            </div>
            <button type="submit" class="rounded-md bg-slate-900 px-4 py-2 text-sm font-medium text-white hover:bg-slate-800">
                Crear
            </button>
        </form>
    @endcan

    <div class="overflow-hidden rounded-lg border border-slate-200 bg-white">
        <table class="min-w-full divide-y divide-slate-200 text-sm">
            <thead class="bg-slate-50 text-left text-xs font-medium uppercase tracking-wide text-slate-500">
                <tr>
                    <th class="px-4 py-3">Permiso</th>
                    <th class="px-4 py-3">Roles que lo usan</th>
                    <th class="px-4 py-3"></th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                @foreach ($permissions as $permission)
                    <tr wire:key="permission-{{ $permission->id }}">
                        <td class="px-4 py-3 font-mono text-slate-700">{{ $permission->name }}</td>
                        <td class="px-4 py-3 text-slate-500">{{ $permission->roles_count }}</td>
                        <td class="px-4 py-3 text-right">
                            @can('permissions.manage')
                                <button
                                    type="button"
                                    wire:click="delete({{ $permission->id }})"
                                    wire:confirm="¿Eliminar el permiso {{ $permission->name }}?"
                                    class="text-slate-500 hover:text-red-700"
                                >
                                    Eliminar
                                </button>
                            @endcan
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
</div>
