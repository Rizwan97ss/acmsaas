<?php

namespace App\Services\Finance;

use App\Services\Settings\SettingsService;

/**
 * Converts between the major units people type ("1500.50") and the integer minor
 * units stored in the database, so arithmetic never touches floats.
 *
 * Most currencies have 100 minor units (cents). Some have none (yen, won): their
 * amounts are stored as they are. Currencies with 1,000 minor units (Kuwaiti dinar)
 * are not supported yet, so a school cannot choose one (SupportedCurrency).
 */
final class Money
{
    /** ISO 4217 currencies without minor units. */
    public const array WHOLE_UNITS = ['BIF', 'CLP', 'DJF', 'GNF', 'ISK', 'JPY', 'KMF', 'KRW', 'PYG', 'RWF', 'UGX', 'UYI', 'VND', 'VUV', 'XAF', 'XOF', 'XPF'];

    /** ISO 4217 currencies with three or four decimals. */
    public const array UNSUPPORTED = ['BHD', 'IQD', 'JOD', 'KWD', 'LYD', 'OMR', 'TND', 'CLF', 'UYW'];

    /**
     * Decimal places of a currency: 0 or 2.
     */
    public static function decimals(?string $currency = null): int
    {
        return in_array(self::currency($currency), self::WHOLE_UNITS, true) ? 0 : 2;
    }

    /**
     * An amount as typed ("1500.50") in minor units. Without a currency, the current school's.
     */
    public static function toMinor(string|int|float $amount, ?string $currency = null): int
    {
        return (int) round(((float) $amount) * 10 ** self::decimals($currency));
    }

    /**
     * Minor units as an amount for a form field.
     */
    public static function toMajor(int $minor, ?string $currency = null): float
    {
        $decimals = self::decimals($currency);

        return round($minor / 10 ** $decimals, $decimals);
    }

    /**
     * Minor units as plain digits for a file ("1500.50", "1500" for yen), never localised.
     */
    public static function toMajorString(int $minor, ?string $currency = null): string
    {
        $decimals = self::decimals($currency);

        return number_format($minor / 10 ** $decimals, $decimals, '.', '');
    }

    /**
     * A percentage of an amount, rounded to the nearest minor unit.
     */
    public static function percentOf(int $minor, float $percent): int
    {
        return (int) round($minor * $percent / 100);
    }

    private static function currency(?string $currency): string
    {
        return strtoupper($currency ?? (string) app(SettingsService::class)->current('localization.currency'));
    }
}
