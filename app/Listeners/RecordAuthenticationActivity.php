<?php

namespace App\Listeners;

use App\Models\User;
use App\Multitenancy\TenantManager;
use App\Services\Audit\AuditLogger;
use Illuminate\Auth\Events\Failed;
use Illuminate\Auth\Events\Lockout;
use Illuminate\Auth\Events\Login;
use Illuminate\Auth\Events\Logout;
use Illuminate\Auth\Events\PasswordReset;
use Illuminate\Http\Request;

/**
 * Writes authentication activity to the audit trail and tracks last login details.
 */
class RecordAuthenticationActivity
{
    /*
     * Dependencies are resolved when an event fires, never injected: the event dispatcher
     * builds listeners from the application it was created with, which under Octane is the
     * worker's base application, so injected services would belong to an earlier request
     * (its IP address, school and tenant).
     */

    private function audit(): AuditLogger
    {
        return app(AuditLogger::class);
    }

    private function request(): Request
    {
        return app(Request::class);
    }

    /**
     * Only tenant sign-ins go to the tenant's audit trail; the platform console keeps its
     * own (central) log.
     */
    private function appliesTo(string $guard): bool
    {
        return $guard !== 'platform' && app(TenantManager::class)->initialized();
    }

    public function handleLogin(Login $event): void
    {
        if (! $event->user instanceof User || ! $this->appliesTo($event->guard)) {
            return;
        }

        $event->user->forceFill([
            'last_login_at' => now(),
            'last_login_ip' => $this->request()->ip(),
        ])->saveQuietly();

        $this->audit()->log('auth.login', $event->user, [], ['remember' => $event->remember], $event->user);
    }

    public function handleLogout(Logout $event): void
    {
        if ($event->user instanceof User && $this->appliesTo($event->guard)) {
            $this->audit()->log('auth.logout', $event->user, actor: $event->user);
        }
    }

    public function handleFailed(Failed $event): void
    {
        if (! $this->appliesTo($event->guard)) {
            return;
        }

        $user = $event->user instanceof User ? $event->user : null;

        $this->audit()->log('auth.failed', $user, [], ['email' => $event->credentials['email'] ?? null], $user);
    }

    public function handleLockout(Lockout $event): void
    {
        if (! app(TenantManager::class)->initialized()) {
            return;
        }

        $this->audit()->log('auth.lockout', null, [], ['email' => $event->request->input('email')]);
    }

    public function handlePasswordReset(PasswordReset $event): void
    {
        if ($event->user instanceof User) {
            $this->audit()->log('auth.password_reset', $event->user, actor: $event->user);
        }
    }
}
