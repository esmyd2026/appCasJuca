<?php

use App\Modules\Authentication\AuthService;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Attributes\Validate;
use Livewire\Component;

new #[Layout('layouts::guest')] #[Title('Iniciar sesión')] class extends Component
{
    #[Validate('required|string')]
    public string $username = '';

    #[Validate('required|string')]
    public string $password = '';

    public function login(AuthService $authService): void
    {
        $this->validate();

        $authService->loginForWeb($this->username, $this->password);

        $this->redirect(route('dashboard'), navigate: true);
    }
};
?>

<div class="rounded-lg bg-white p-8 shadow-xl">
    <div class="mb-6 text-center">
        <h1 class="text-xl font-semibold text-slate-900">CasJuca</h1>
        <p class="text-sm text-slate-500">Panel administrativo</p>
    </div>

    <form wire:submit="login" class="space-y-4">
        <div>
            <label for="username" class="block text-sm font-medium text-slate-700">Usuario o correo electrónico</label>
            <input
                id="username"
                type="text"
                wire:model="username"
                autofocus
                autocomplete="username"
                class="mt-1 block w-full rounded-md border-slate-300 shadow-sm focus:border-slate-500 focus:ring-slate-500"
            >
            @error('username')
                <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
            @enderror
        </div>

        <div>
            <label for="password" class="block text-sm font-medium text-slate-700">Contraseña</label>
            <input
                id="password"
                type="password"
                wire:model="password"
                autocomplete="current-password"
                class="mt-1 block w-full rounded-md border-slate-300 shadow-sm focus:border-slate-500 focus:ring-slate-500"
            >
            @error('password')
                <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
            @enderror
        </div>

        <button
            type="submit"
            wire:loading.attr="disabled"
            wire:target="login"
            class="flex w-full items-center justify-center rounded-md bg-slate-900 px-4 py-2 text-sm font-medium text-white hover:bg-slate-800 disabled:opacity-60"
        >
            <span wire:loading.remove wire:target="login">Iniciar sesión</span>
            <span wire:loading wire:target="login">Procesando...</span>
        </button>
    </form>
</div>
