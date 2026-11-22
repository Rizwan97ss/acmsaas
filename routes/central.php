<?php

use App\Http\Controllers\Central\AuthController;
use App\Http\Controllers\Central\DomainController;
use App\Http\Controllers\Central\TenantController;
use Illuminate\Support\Facades\Route;

/*
| Platform console (central domain only; see bootstrap/app.php).
*/
Route::name('central.')->group(function () {
    Route::get('/', fn () => to_route('central.tenants.index'))->name('home');

    Route::middleware('guest:platform')->group(function () {
        Route::get('login', [AuthController::class, 'create'])->name('login');
        Route::post('login', [AuthController::class, 'store'])->middleware('throttle:5,1')->name('login.store');
    });

    Route::middleware('auth:platform')->group(function () {
        Route::post('logout', [AuthController::class, 'destroy'])->name('logout');

        Route::get('tenants', [TenantController::class, 'index'])->name('tenants.index');
        Route::get('tenants/create', [TenantController::class, 'create'])->name('tenants.create');
        Route::post('tenants', [TenantController::class, 'store'])->middleware('throttle:10,1')->name('tenants.store');
        Route::get('tenants/{tenant}', [TenantController::class, 'show'])->name('tenants.show');
        Route::put('tenants/{tenant}', [TenantController::class, 'update'])->name('tenants.update');
        Route::post('tenants/{tenant}/suspend', [TenantController::class, 'suspend'])->name('tenants.suspend');
        Route::post('tenants/{tenant}/activate', [TenantController::class, 'activate'])->name('tenants.activate');
        Route::delete('tenants/{tenant}', [TenantController::class, 'destroy'])->middleware('throttle:5,1')->name('tenants.destroy');

        Route::post('tenants/{tenant}/domains', [DomainController::class, 'store'])->name('tenants.domains.store');
        Route::delete('tenants/{tenant}/domains/{domain}', [DomainController::class, 'destroy'])->name('tenants.domains.destroy');
    });
});
