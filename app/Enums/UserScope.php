<?php

namespace App\Enums;

/**
 * Whether an account works across every school of the institute or only in its own.
 * Platform access is always this explicit choice, never the absence of a school.
 */
enum UserScope: string
{
    case Platform = 'platform';
    case School = 'school';
}
