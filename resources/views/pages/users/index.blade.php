<?php

use App\Models\User;
use App\Modules\Users\UserService;
use Illuminate\Support\Facades\Gate;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\WithPagination;

new #[Layout('layouts::app')] #[Title('Usuarios')] class extends Component
{
    use WithPagination;

    public string $search = '';

    public function updatingSearch(): void
    {
        $this->resetPage();
    }

    public function toggleActive(User $user, UserService $userService): void
    {
        Gate::authorize('users.edit');

        $user->is_active ? $userService->deactivate($user) : $userService->activate($user);
    }

    public function revokeTokens(User $user, UserService $userService): void
    {
        Gate::authorize('users.edit');

        $userService->revokeTokens($user);

        session()->flash('success', "Se revocaron las sesiones de {$user->username}.");
    }

    public function with(): array
    {
        return [
            'users' => User::query()
                ->with('roles')
                ->when($this->search, fn ($query) => $query
                    ->where(fn ($q) => $q
                        ->where('name', 'like', "%{$this->search}%")
                        ->orWhere('last_name', 'like', "%{$this->search}%")
                        ->orWhere('username', 'like', "%{$this->search}%")
                        ->orWhere('email', 'like', "%{$this->search}%")))
                ->orderBy('name')
                ->paginate(15),
        ];
    }
};
?>

<div class="space-y-4">
    <div class="flex items-center justify-between">
        <input
            type="search"
            wire:model.live.debounce.300ms="search"
            placeholder="Buscar por nombre, usuario o correo..."
            class="w-80 rounded-md border-slate-300 text-sm shadow-sm focus:border-slate-500 focus:ring-slate-500"
        >

        @can('users.create')
            <a href="{{ route('users.create') }}" wire:navigate class="rounded-md bg-slate-900 px-4 py-2 text-sm font-medium text-white hover:bg-slate-800">
                Nuevo usuario
            </a>
        @endcan
    </div>

    <div class="overflow-hidden rounded-lg border border-slate-200 bg-white">
        <table class="min-w-full divide-y divide-slate-200 text-sm">
            <thead class="bg-slate-50 text-left text-xs font-medium uppercase tracking-wide text-slate-500">
                <tr>
                    <th class="px-4 py-3">Nombre</th>
                    <th class="px-4 py-3">Usuario</th>
                    <th class="px-4 py-3">Correo</th>
                    <th class="px-4 py-3">Roles</th>
                    <th class="px-4 py-3">Estado</th>
                    <th class="px-4 py-3">Último acceso</th>
                    <th class="px-4 py-3">Última IP</th>
                    <th class="px-4 py-3"></th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                @foreach ($users as $user)
                    <tr wire:key="user-{{ $user->id }}">
                        <td class="px-4 py-3 text-slate-700">{{ $user->fullName() }}</td>
                        <td class="px-4 py-3 text-slate-500">{{ $user->username }}</td>
                        <td class="px-4 py-3 text-slate-500">{{ $user->email }}</td>
                        <td class="px-4 py-3 text-slate-500">{{ $user->roles->pluck('name')->implode(', ') ?: '—' }}</td>
                        <td class="px-4 py-3">
                            <span class="rounded-full px-2 py-0.5 text-xs font-medium {{ $user->is_active ? 'bg-emerald-100 text-emerald-700' : 'bg-slate-200 text-slate-600' }}">
                                {{ $user->is_active ? 'Activo' : 'Inactivo' }}
                            </span>
                        </td>
                        <td class="px-4 py-3 text-slate-400">{{ $user->last_login_at?->diffForHumans() ?? 'Nunca' }}</td>
                        <td class="px-4 py-3 font-mono text-xs text-slate-400">{{ $user->last_ip_address ?? '—' }}</td>
                        <td class="px-4 py-3 text-right">
                            <div class="flex items-center justify-end gap-3">
                                @can('users.edit')
                                    <a href="{{ route('users.edit', $user) }}" wire:navigate class="text-slate-500 hover:text-slate-800">Editar</a>
                                @endcan

                                @can('users.edit')
                                    <button
                                        type="button"
                                        wire:click="toggleActive({{ $user->id }})"
                                        wire:confirm="¿Seguro que desea {{ $user->is_active ? 'desactivar' : 'activar' }} a {{ $user->username }}?"
                                        class="text-slate-500 hover:text-slate-800"
                                    >
                                        {{ $user->is_active ? 'Desactivar' : 'Activar' }}
                                    </button>
                                @endcan

                                @can('users.edit')
                                    <button
                                        type="button"
                                        wire:click="revokeTokens({{ $user->id }})"
                                        wire:confirm="¿Revocar todas las sesiones de {{ $user->username }}?"
                                        class="text-slate-500 hover:text-red-700"
                                    >
                                        Revocar sesiones
                                    </button>
                                @endcan
                            </div>
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>

    {{ $users->links() }}
</div>
