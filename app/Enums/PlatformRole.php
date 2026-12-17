<?php

namespace App\Enums;

/**
 * What a platform admin may do in the console. Enforced per role in a later phase; until
 * then every active admin has full access.
 */
enum PlatformRole: string
{
    case SuperAdmin = 'super_admin';
    case Support = 'support';
    case Billing = 'billing';

    public function label(): string
    {
        return match ($this) {
            self::SuperAdmin => 'Super admin',
            self::Support => 'Support',
            self::Billing => 'Billing',
        };
    }
}
