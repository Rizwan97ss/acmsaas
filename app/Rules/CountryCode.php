<?php

namespace App\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use libphonenumber\PhoneNumberUtil;

/**
 * A two-letter ISO 3166 country code that phone numbers can be read for.
 */
class CountryCode implements ValidationRule
{
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (! in_array(strtoupper((string) $value), PhoneNumberUtil::getInstance()->getSupportedRegions(), true)) {
            $fail(__('Enter a two-letter country code, such as PK or GB.'));
        }
    }
}
