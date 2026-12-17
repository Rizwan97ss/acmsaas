<?php

namespace App\Services\Localization;

/**
 * Marks an English text that is translated somewhere else, so lang:check finds it. For
 * places that run before the language is known (config files) or that also need the
 * English text (import columns).
 */
class Text
{
    public static function mark(string $text): string
    {
        return $text;
    }
}
