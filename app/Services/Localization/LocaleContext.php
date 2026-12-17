<?php

namespace App\Services\Localization;

/**
 * What the current request falls back to. A scoped binding: it must never outlive the
 * request, because the next one may be for another school or tenant.
 */
class LocaleContext
{
    public ?string $schoolDefault = null;
}
