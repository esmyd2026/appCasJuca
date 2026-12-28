<!DOCTYPE html>
<html lang="es" class="h-full bg-slate-50">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $title ?? 'Panel administrativo' }} · {{ config('app.name') }}</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="h-full font-sans text-slate-900 antialiased">
    <div class="flex h-full" x-data="{ sidebarOpen: false }">
        {{-- Sidebar --}}
        <aside
            class="fixed inset-y-0 left-0 z-30 w-64 transform bg-slate-900 text-slate-200 transition-transform lg:static lg:translate-x-0"
            :class="sidebarOpen ? 'translate-x-0' : '-translate-x-full'"
        >
            <div class="flex h-16 items-center gap-2 border-b border-slate-800 px-6">
                <span class="text-lg font-semibold text-white">CasJuca</span>
                <span class="text-xs text-slate-400">Plataforma</span>
            </div>

            <nav class="space-y-1 px-3 py-4 text-sm">
                <x-nav-link href="{{ route('dashboard') }}" :active="request()->routeIs('dashboard')">
                    Dashboard
                </x-nav-link>

                @can('users.view')
                    <x-nav-link href="{{ route('users.index') }}" :active="request()->routeIs('users.*')">
                        Usuarios
                    </x-nav-link>
                @endcan

                @can('roles.view')
                    <x-nav-link href="{{ route('roles.index') }}" :active="request()->routeIs('roles.*')">
                        Roles y permisos
                    </x-nav-link>
                @endcan

                @can('devices.view')
                    <x-nav-link href="{{ route('devices.index') }}" :active="request()->routeIs('devices.*')">
                        Dispositivos
                    </x-nav-link>
                @endcan

                @can('oracle.view')
                    <x-nav-link href="{{ route('oracle.index') }}" :active="request()->routeIs('oracle.index')">
                        Conexión Oracle
                    </x-nav-link>
                @endcan

                @can('sync.view')
                    <x-nav-link href="{{ route('oracle.sync-clientes') }}" :active="request()->routeIs('oracle.sync-clientes')">
                        Sincronización Oracle
                    </x-nav-link>
                @endcan

                @can('audit.view')
                    <x-nav-link href="{{ route('audit.index') }}" :active="request()->routeIs('audit.*')">
                        Auditoría
                    </x-nav-link>
                @endcan
            </nav>
        </aside>

        <div
            class="fixed inset-0 z-20 bg-slate-900/50 lg:hidden"
            x-show="sidebarOpen"
            x-cloak
            @click="sidebarOpen = false"
        ></div>

        {{-- Main column --}}
        <div class="flex min-h-full flex-1 flex-col lg:pl-0">
            <header class="flex h-16 items-center justify-between border-b border-slate-200 bg-white px-4 sm:px-6">
                <button type="button" class="text-slate-500 lg:hidden" @click="sidebarOpen = true">
                    <span class="sr-only">Abrir menú</span>
                    &#9776;
                </button>

                <h1 class="text-base font-semibold text-slate-800">{{ $title ?? '' }}</h1>

                <div class="relative" x-data="{ open: false }">
                    <button type="button" class="flex items-center gap-2 text-sm text-slate-700" @click="open = !open">
                        <span>{{ auth()->user()?->fullName() }}</span>
                    </button>

                    <div
                        x-show="open"
                        x-cloak
                        @click.outside="open = false"
                        class="absolute right-0 mt-2 w-48 rounded-md border border-slate-200 bg-white py-1 shadow-lg"
                    >
                        <form method="POST" action="{{ route('logout') }}">
                            @csrf
                            <button type="submit" class="block w-full px-4 py-2 text-left text-sm text-slate-700 hover:bg-slate-50">
                                Cerrar sesión
                            </button>
                        </form>
                    </div>
                </div>
            </header>

            <main class="flex-1 p-4 sm:p-6">
                @if (session('success'))
                    <div class="mb-4 rounded-md border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800">
                        {{ session('success') }}
                    </div>
                @endif

                {{ $slot }}
            </main>
        </div>
    </div>
</body>
</html>
