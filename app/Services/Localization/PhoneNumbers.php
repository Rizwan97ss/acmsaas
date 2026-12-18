<?php

namespace App\Services\Localization;

use App\Services\Settings\SettingsService;
use libphonenumber\NumberParseException;
use libphonenumber\PhoneNumberFormat;
use libphonenumber\PhoneNumberUtil;

/**
 * Phone numbers are stored in E.164 form (+923001234567), so the same number typed
 * two ways is one number, and messages can be sent to it. A number typed without a
 * country code is read as one of the school's country (setting localization.country).
 */
class PhoneNumbers
{
    /**
     * The number in E.164 form, or null when it cannot be one. Lenient on purpose: a
     * number of the right length is kept even when its area code is unknown.
     */
    public function toE164(string $input, ?string $country = null): ?string
    {
        $util = PhoneNumberUtil::getInstance();
        $country = strtoupper($country ?? (string) app(SettingsService::class)->current('localization.country'));

        try {
            $number = $util->parse(trim($input), $country === '' ? null : $country);
        } catch (NumberParseException) {
            return null;
        }

        return $util->isPossibleNumber($number) ? $util->format($number, PhoneNumberFormat::E164) : null;
    }

    /**
     * For a form field: what was typed, in E.164 form when it can be read as a number.
     */
    public function normalize(?string $input): ?string
    {
        if ($input === null || trim($input) === '') {
            return null;
        }

        return $this->toE164($input) ?? trim($input);
    }

    /**
     * The digits a blind index is computed from: the E.164 number without its plus, so
     * a search typed with or without the country code finds the same record.
     */
    public function indexDigits(string $input): string
    {
        return (string) preg_replace('/\D+/', '', $this->toE164($input) ?? $input);
    }
}
