<?php

use App\Http\Controllers\Api\V1\Admin\OracleStatusController;
use App\Http\Controllers\Api\V1\Auth\LoginController;
use App\Http\Controllers\Api\V1\Auth\LogoutController;
use App\Http\Controllers\Api\V1\Auth\ProfileController;
use App\Http\Controllers\Api\V1\ClienteController;
use App\Http\Controllers\Api\V1\SyncTestController;
use Illuminate\Support\Facades\Route;

Route::prefix('v1')->name('api.v1.')->group(function () {
    Route::prefix('auth')->name('auth.')->group(function () {
        Route::post('login', LoginController::class)
            ->middleware('throttle:login')
            ->name('login');

        Route::middleware(['auth:sanctum', 'active'])->group(function () {
            Route::post('logout', LogoutController::class)->name('logout');
            Route::get('me', ProfileController::class)->name('me');
        });
    });

    Route::middleware(['auth:sanctum', 'active'])->post('sync-test', SyncTestController::class)->name('sync-test');
    Route::middleware(['auth:sanctum', 'active'])->post('clientes', ClienteController::class)->name('clientes.store');

    Route::middleware(['auth:sanctum', 'active', 'permission:oracle.view'])
        ->prefix('admin')
        ->name('admin.')
        ->group(function () {
            Route::get('oracle/status', OracleStatusController::class)->name('oracle.status');
        });
});
