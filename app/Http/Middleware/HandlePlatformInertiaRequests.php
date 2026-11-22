<?php

namespace App\Http\Middleware;

use App\Models\Central\PlatformAdmin;
use Illuminate\Http\Request;
use Inertia\Middleware;

/**
 * Shared page data for the platform console. Deliberately separate from the tenant
 * app's HandleInertiaRequests: nothing here touches a tenant database.
 */
class HandlePlatformInertiaRequests extends Middleware
{
    protected $rootView = 'app';

    public function version(Request $request): ?string
    {
        return parent::version($request);
    }

    /**
     * @return array<string, mixed>
     */
    public function share(Request $request): array
    {
        $admin = $request->user('platform');

        return [
            ...parent::share($request),
            'name' => config('app.name'),
            'platform' => [
                'admin' => $admin instanceof PlatformAdmin ? ['id' => $admin->id, 'name' => $admin->name, 'email' => $admin->email] : null,
                'centralDomain' => config('multitenancy.central_domains.0'),
            ],
        ];
    }
}
