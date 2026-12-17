<?php

namespace App\Enums;

/**
 * Where a tenant (institute) stands. Only active tenants can be reached.
 */
enum TenantStatus: string
{
    case Provisioning = 'provisioning';
    case Active = 'active';
    case Suspended = 'suspended';

    public function label(): string
    {
        return match ($this) {
            self::Provisioning => __('Being set up'),
            self::Active => __('Active'),
            self::Suspended => __('Suspended'),
        };
    }
}
