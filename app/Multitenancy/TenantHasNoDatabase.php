<?php

namespace App\Multitenancy;

use App\Models\Central\Tenant;
use RuntimeException;

/**
 * The tenant is still an application (or was rejected): there is no database to enter.
 */
class TenantHasNoDatabase extends RuntimeException
{
    public function __construct(Tenant $tenant)
    {
        parent::__construct("Tenant {$tenant->slug} has no database yet.");
    }
}
