<?php

use App\Models\User;
use App\Modules\Users\UserService;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;
use Spatie\Permission\Models\Role;

new #[Layout('layouts::app')] #[Title('Editar usuario')] class extends Component
{
    public User $user;

    public string $name = '';

    public string $last_name = '';

    public string $username = '';

    public string $email = '';

    public string $new_password = '';

    /** @var array<int, string> */
    public array $selectedRoles = [];

    public function mount(User $user): void
    {
        $this->user = $user;
        $this->name = $user->name;
        $this->last_name = (string) $user->last_name;
        $this->username = $user->username;
        $this->email = $user->email;
        $this->selectedRoles = $user->roles->pluck('name')->all();
    }

    #[Computed]
    public function roles()
    {
        return Role::orderBy('name')->get();
    }

    protected function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'last_name' => ['nullable', 'string', 'max:255'],
            'username' => ['required', 'string', 'max:255', 'unique:users,username,'.$this->user->id],
            'email' => ['required', 'email', 'max:255', 'unique:users,email,'.$this->user->id],
            'new_password' => ['nullable', 'string', 'min:8'],
            'selectedRoles' => ['array'],
            'selectedRoles.*' => ['string', 'exists:roles,name'],
        ];
    }

    public function save(UserService $userService): void
    {
        $data = $this->validate();

        $userService->update($this->user, [
            'name' => $data['name'],
            'last_name' => $data['last_name'],
            'username' => $data['username'],
            'email' => $data['email'],
        ]);

        $userService->assignRoles($this->user, $data['selectedRoles']);

        if (filled($data['new_password'])) {
            $userService->resetPassword($this->user, $data['new_password']);
        }

        session()->flash('success', 'Usuario actualizado correctamente.');

        $this->redirect(route('users.index'), navigate: true);
    }
};
?>

<div class="max-w-2xl space-y-6">
    <form wire:submit="save" class="space-y-4 rounded-lg border border-slate-200 bg-white p-6">
        <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
            <div>
                <label class="block text-sm font-medium text-slate-700">Nombre</label>
                <input type="text" wire:model="name" class="mt-1 block w-full rounded-md border-slate-300 shadow-sm">
                @error('name') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
            </div>
            <div>
                <label class="block text-sm font-medium text-slate-700">Apellido</label>
                <input type="text" wire:model="last_name" class="mt-1 block w-full rounded-md border-slate-300 shadow-sm">
                @error('last_name') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
            </div>
        </div>

        <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
            <div>
                <label class="block text-sm font-medium text-slate-700">Usuario</label>
                <input type="text" wire:model="username" class="mt-1 block w-full rounded-md border-slate-300 shadow-sm">
                @error('username') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
            </div>
            <div>
                <label class="block text-sm font-medium text-slate-700">Correo electrónico</label>
                <input type="email" wire:model="email" class="mt-1 block w-full rounded-md border-slate-300 shadow-sm">
                @error('email') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
            </div>
        </div>

        <div>
            <label class="block text-sm font-medium text-slate-700">Nueva contraseña (opcional)</label>
            <input type="password" wire:model="new_password" class="mt-1 block w-full rounded-md border-slate-300 shadow-sm" placeholder="Dejar en blanco para no modificarla">
            @error('new_password') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
        </div>

        <div>
            <span class="block text-sm font-medium text-slate-700">Roles</span>
            <div class="mt-2 flex flex-wrap gap-4">
                @foreach ($this->roles as $role)
                    <label class="flex items-center gap-2 text-sm text-slate-600">
                        <input type="checkbox" wire:model="selectedRoles" value="{{ $role->name }}" class="rounded border-slate-300">
                        {{ $role->name }}
                    </label>
                @endforeach
            </div>
        </div>

        <div class="flex items-center gap-3 pt-2">
            <button type="submit" class="rounded-md bg-slate-900 px-4 py-2 text-sm font-medium text-white hover:bg-slate-800">
                Guardar
            </button>
            <a href="{{ route('users.index') }}" wire:navigate class="text-sm text-slate-500 hover:text-slate-800">Cancelar</a>
        </div>
    </form>
</div>
