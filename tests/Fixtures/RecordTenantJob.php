<?php

namespace Tests\Fixtures;

use App\Models\User;
use App\Multitenancy\TenantManager;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

/**
 * Test job: notes which tenant and database it ran in.
 */
class RecordTenantJob implements ShouldQueue
{
    use Queueable;

    /**
     * @var array{tenant: string|null, users: int}|null
     */
    public static ?array $seen = null;

    public function handle(TenantManager $manager): void
    {
        self::$seen = ['tenant' => $manager->current()?->slug, 'users' => User::query()->count()];
    }
}
