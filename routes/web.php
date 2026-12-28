<?php

use App\Http\Controllers\Auth\WebLogoutController;
use Illuminate\Support\Facades\Route;

Route::get('/', fn () => redirect()->route(auth()->check() ? 'dashboard' : 'login'));

Route::middleware('guest')->group(function () {
    Route::livewire('/login', 'pages::auth.login')->name('login');
});

Route::middleware(['auth', 'active'])->group(function () {
    Route::post('/logout', WebLogoutController::class)->name('logout');

    Route::livewire('/dashboard', 'pages::dashboard')->name('dashboard');

    Route::middleware('permission:users.view')->prefix('users')->name('users.')->group(function () {
        Route::livewire('/', 'pages::users.index')->name('index');
        Route::livewire('/create', 'pages::users.create')->middleware('permission:users.create')->name('create');
        Route::livewire('/{user}/edit', 'pages::users.edit')->middleware('permission:users.edit')->name('edit');
    });

    Route::middleware('permission:roles.view')->prefix('roles')->name('roles.')->group(function () {
        Route::livewire('/', 'pages::roles.index')->name('index');
        Route::livewire('/create', 'pages::roles.create')->middleware('permission:roles.create')->name('create');
        Route::livewire('/{role}/edit', 'pages::roles.edit')->middleware('permission:roles.edit')->name('edit');
    });

    Route::middleware('permission:permissions.view')->prefix('permissions')->name('permissions.')->group(function () {
        Route::livewire('/', 'pages::permissions.index')->name('index');
    });

    Route::middleware('permission:oracle.view')->prefix('oracle')->name('oracle.')->group(function () {
        Route::livewire('/', 'pages::oracle.index')->name('index');
        Route::livewire('/clientes', 'pages::oracle.sync-clientes')
            ->middleware('permission:sync.view')
            ->name('sync-clientes');
    });

    Route::middleware('permission:devices.view')->prefix('devices')->name('devices.')->group(function () {
        Route::livewire('/', 'pages::devices.index')->name('index');
        Route::livewire('/create', 'pages::devices.create')->middleware('permission:devices.create')->name('create');
    });

    Route::middleware('permission:audit.view')->prefix('audit')->name('audit.')->group(function () {
        Route::livewire('/', 'pages::audit.index')->name('index');
    });
});
