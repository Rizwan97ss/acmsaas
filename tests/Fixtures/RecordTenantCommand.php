<?php

namespace Tests\Fixtures;

use App\Multitenancy\TenantManager;
use Illuminate\Console\Command;

/**
 * Test command: notes each tenant it ran in.
 */
class RecordTenantCommand extends Command
{
    protected $signature = 'test:record-tenant';

    /**
     * @var list<string|null>
     */
    public static array $visited = [];

    public function handle(TenantManager $manager): int
    {
        self::$visited[] = $manager->current()?->slug;

        return self::SUCCESS;
    }
}
