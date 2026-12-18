<?php

namespace App\Services\Localization;

use App\Services\Finance\Money;
use App\Services\Settings\SettingsService;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use IntlDateFormatter;
use IntlDatePatternGenerator;
use NumberFormatter;

/**
 * Dates, numbers and money for the server's own output (emails, PDFs), the same way
 * the browser shows them (useFormat, useMoney): in the current language, with the
 * school's time zone, date and time format, digits and calendar.
 *
 * Not a singleton: it reads the language and settings each time it is used.
 */
class Formatter
{
    /** Numeric formats keep their order in every language; "d M Y" is a skeleton the language arranges ("31. Jan. 2026"). */
    private const array DATE_PATTERNS = ['Y-m-d' => 'yyyy-MM-dd', 'd/m/Y' => 'dd/MM/yyyy', 'm/d/Y' => 'MM/dd/yyyy', 'd M Y' => 'skeleton:dMMMy'];

    private const array TIME_PATTERNS = ['H:i' => 'HH:mm', 'h:i A' => 'hh:mm a'];

    /** Setting value => ICU calendar name. */
    private const array CALENDARS = ['gregory' => 'gregorian', 'islamic-umalqura' => 'islamic-umalqura', 'persian' => 'persian', 'buddhist' => 'buddhist', 'japanese' => 'japanese'];

    public function __construct(private SettingsService $settings) {}

    /**
     * A calendar date. A date without a time (2026-01-31) is never moved by the time zone.
     */
    public function date(CarbonInterface|string|null $value, ?int $schoolId = null): string
    {
        return $this->format($value, $schoolId, withTime: false);
    }

    public function dateTime(CarbonInterface|string|null $value, ?int $schoolId = null): string
    {
        return $this->format($value, $schoolId, withTime: true);
    }

    public function number(int|float $value, int $decimals = 0, ?int $schoolId = null): string
    {
        $formatter = new NumberFormatter($this->locale($schoolId), NumberFormatter::DECIMAL);
        $formatter->setAttribute(NumberFormatter::FRACTION_DIGITS, $decimals);

        return (string) $formatter->format($value);
    }

    /**
     * Minor units (cents) in their currency.
     */
    public function money(int $minor, string $currency, ?int $schoolId = null): string
    {
        $decimals = Money::decimals($currency);
        $formatter = new NumberFormatter($this->locale($schoolId), NumberFormatter::CURRENCY);
        $formatter->setAttribute(NumberFormatter::FRACTION_DIGITS, $decimals);

        return (string) $formatter->formatCurrency($minor / 10 ** $decimals, strtoupper($currency));
    }

    private function format(CarbonInterface|string|null $value, ?int $schoolId, bool $withTime): string
    {
        if ($value === null || $value === '') {
            return '—';
        }

        $dateOnly = is_string($value) && preg_match('/^\d{4}-\d{2}-\d{2}$/', $value) === 1;
        $timezone = $dateOnly ? 'UTC' : (string) $this->setting('localization.timezone', $schoolId);
        $moment = $dateOnly ? CarbonImmutable::parse($value, 'UTC') : CarbonImmutable::parse($value)->setTimezone($timezone);

        $calendar = (string) $this->setting('localization.calendar', $schoolId);
        $date = self::DATE_PATTERNS[(string) $this->setting('localization.date_format', $schoolId)] ?? null;
        $time = self::TIME_PATTERNS[(string) $this->setting('localization.time_format', $schoolId)] ?? 'HH:mm';

        // Other calendars than the Gregorian, and "as the language writes it", use the language's own style.
        $formatter = $calendar !== 'gregory' || $date === null
            ? new IntlDateFormatter($this->locale($schoolId), IntlDateFormatter::MEDIUM, IntlDateFormatter::NONE, $timezone, IntlDateFormatter::TRADITIONAL)
            : new IntlDateFormatter($this->locale($schoolId), IntlDateFormatter::NONE, IntlDateFormatter::NONE, $timezone, IntlDateFormatter::GREGORIAN, $date);

        if ($date !== null && str_starts_with($date, 'skeleton:') && $calendar === 'gregory') {
            $formatter->setPattern((string) (new IntlDatePatternGenerator($this->locale($schoolId)))->getBestPattern(substr($date, 9)));
        }

        $text = (string) $formatter->format($moment->toDateTime());

        if (! $withTime || $dateOnly) {
            return $text;
        }

        $clock = new IntlDateFormatter($this->locale($schoolId), IntlDateFormatter::NONE, IntlDateFormatter::NONE, $timezone, IntlDateFormatter::GREGORIAN, $time);

        return $text.' '.$clock->format($moment->toDateTime());
    }

    /**
     * The language with the school's digits and calendar, as ICU reads it: ar@numbers=latn;calendar=gregorian.
     */
    private function locale(?int $schoolId): string
    {
        $calendar = self::CALENDARS[(string) $this->setting('localization.calendar', $schoolId)] ?? 'gregorian';

        return str_replace('-', '_', app()->getLocale()).'@numbers='.$this->setting('localization.digits', $schoolId).';calendar='.$calendar;
    }

    private function setting(string $key, ?int $schoolId): mixed
    {
        return $schoolId === null ? $this->settings->current($key) : $this->settings->get($key, $schoolId);
    }
}
