<?php

use App\Http\Controllers\Central\AuthController;
use App\Http\Controllers\Central\DomainController;
use App\Http\Controllers\Central\SecurityController;
use App\Http\Controllers\Central\TenantController;
use App\Http\Controllers\Central\TranslationController;
use App\Http\Controllers\Central\TwoFactorChallengeController;
use App\Http\Controllers\LocaleController;
use App\Http\Middleware\EnsurePlatformTwoFactor;
use Illuminate\Support\Facades\Route;

/*
| Platform console (central domain only; see bootstrap/app.php).
*/
Route::name('central.')->group(function () {
    Route::get('/', fn () => to_route('central.tenants.index'))->name('home');
    Route::put('locale', LocaleController::class)->middleware('throttle:30,1')->name('locale.update');

    Route::middleware('guest:platform')->group(function () {
        Route::get('login', [AuthController::class, 'create'])->name('login');
        Route::post('login', [AuthController::class, 'store'])->middleware('throttle:5,1')->name('login.store');
        Route::get('two-factor-challenge', [TwoFactorChallengeController::class, 'create'])->name('two-factor.login');
        Route::post('two-factor-challenge', [TwoFactorChallengeController::class, 'store'])->middleware('throttle:5,1')->name('two-factor.login.store');
    });

    Route::middleware(['auth:platform', EnsurePlatformTwoFactor::class])->group(function () {
        Route::post('logout', [AuthController::class, 'destroy'])->name('logout');

        Route::get('security', [SecurityController::class, 'show'])->name('security.show');
        Route::post('security/two-factor', [SecurityController::class, 'enable'])->middleware('throttle:6,1')->name('security.enable');
        Route::post('security/two-factor/confirm', [SecurityController::class, 'confirm'])->middleware('throttle:6,1')->name('security.confirm');
        Route::post('security/recovery-codes', [SecurityController::class, 'recoveryCodes'])->middleware('throttle:6,1')->name('security.recovery-codes');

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

        Route::get('translations', [TranslationController::class, 'index'])->name('translations.index');
        Route::put('translations/suggestions/{suggestion}', [TranslationController::class, 'update'])->name('translations.suggestions.update');
    });
});
