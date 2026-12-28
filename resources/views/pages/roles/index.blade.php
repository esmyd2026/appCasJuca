<?php

use App\Modules\Roles\RoleService;
use Illuminate\Support\Facades\Gate;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;
use Spatie\Permission\Models\Role;

new #[Layout('layouts::app')] #[Title('Roles y permisos')] class extends Component
{
    public function delete(Role $role, RoleService $roleService): void
    {
        Gate::authorize('roles.delete');

        if ($role->users()->exists()) {
            session()->flash('error', "No se puede eliminar {$role->name} porque tiene usuarios asignados.");

            return;
        }

        $roleService->delete($role);

        session()->flash('success', "Rol {$role->name} eliminado.");
    }

    public function with(): array
    {
        return [
            'roles' => Role::withCount(['users', 'permissions'])->orderBy('name')->get(),
        ];
    }
};
?>

<div class="space-y-6">
    <div class="flex items-center justify-between">
        <div class="flex gap-2 text-sm">
            <span class="rounded-md bg-slate-900 px-3 py-1.5 font-medium text-white">Roles</span>
            @can('permissions.view')
                <a href="{{ route('permissions.index') }}" wire:navigate class="rounded-md px-3 py-1.5 font-medium text-slate-600 hover:bg-slate-100">Permisos</a>
            @endcan
        </div>

        @can('roles.create')
            <a href="{{ route('roles.create') }}" wire:navigate class="rounded-md bg-slate-900 px-4 py-2 text-sm font-medium text-white hover:bg-slate-800">
                Nuevo rol
            </a>
        @endcan
    </div>

    @if (session('error'))
        <div class="rounded-md border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700">{{ session('error') }}</div>
    @endif

    <div class="overflow-hidden rounded-lg border border-slate-200 bg-white">
        <table class="min-w-full divide-y divide-slate-200 text-sm">
            <thead class="bg-slate-50 text-left text-xs font-medium uppercase tracking-wide text-slate-500">
                <tr>
                    <th class="px-4 py-3">Rol</th>
                    <th class="px-4 py-3">Permisos asignados</th>
                    <th class="px-4 py-3">Usuarios</th>
                    <th class="px-4 py-3"></th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                @foreach ($roles as $role)
                    <tr wire:key="role-{{ $role->id }}">
                        <td class="px-4 py-3 font-medium text-slate-700">{{ $role->name }}</td>
                        <td class="px-4 py-3 text-slate-500">{{ $role->permissions_count }}</td>
                        <td class="px-4 py-3 text-slate-500">{{ $role->users_count }}</td>
                        <td class="px-4 py-3 text-right">
                            <div class="flex items-center justify-end gap-3">
                                @can('roles.edit')
                                    <a href="{{ route('roles.edit', $role) }}" wire:navigate class="text-slate-500 hover:text-slate-800">Editar</a>
                                @endcan
                                @can('roles.delete')
                                    <button
                                        type="button"
                                        wire:click="delete({{ $role->id }})"
                                        wire:confirm="¿Eliminar el rol {{ $role->name }}?"
                                        class="text-slate-500 hover:text-red-700"
                                    >
                                        Eliminar
                                    </button>
                                @endcan
                            </div>
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
</div>
