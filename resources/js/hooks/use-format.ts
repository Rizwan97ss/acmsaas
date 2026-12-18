import { usePage } from '@inertiajs/react';
import { use, useMemo } from 'react';
import { LocaleContext } from '@/components/locale/locale-provider';
import { formatPhone } from '@/lib/phone';
import type { Preferences } from '@/types/models';

/** A date without a time ("2026-01-31") is a day on the calendar: no time zone moves it. */
const DATE_ONLY = /^\d{4}-\d{2}-\d{2}$/;

/** "Y-m-d"-style setting => the order and look of its parts. */
const PATTERNS: Record<string, { order: ('d' | 'm' | 'y')[]; sep: string }> = {
    'Y-m-d': { order: ['y', 'm', 'd'], sep: '-' },
    'd/m/Y': { order: ['d', 'm', 'y'], sep: '/' },
    'm/d/Y': { order: ['m', 'd', 'y'], sep: '/' },
    'd M Y': { order: [], sep: '' },
};

const WEEK_START: Record<string, number> = {
    sunday: 0,
    monday: 1,
    saturday: 6,
};

/**
 * The language with the school's digits and calendar, as Intl reads it:
 * "ar-u-nu-latn-ca-gregory".
 */
export function intlLocale(language: string, preferences: Preferences): string {
    const digits = preferences.digits ?? 'latn';
    const calendar = preferences.calendar ?? 'gregory';

    try {
        return Intl.getCanonicalLocales(
            `${language}-u-ca-${calendar}-nu-${digits}`,
        )[0];
    } catch {
        return language;
    }
}

/** Today's date in a time zone, "2026-01-31": for date fields, never the UTC date. */
export function todayIn(timeZone: string): string {
    return new Intl.DateTimeFormat('en-CA', {
        timeZone,
        year: 'numeric',
        month: '2-digit',
        day: '2-digit',
    }).format(new Date());
}

/**
 * Dates, times, numbers, phones and sorting in the language on screen, with the
 * school's time zone, date and time format, digits and calendar (localization
 * settings). Stored dates are always Gregorian; only their display changes.
 */
export function useFormat() {
    const { preferences } = usePage().props;
    const language = use(LocaleContext)?.current ?? 'en';

    return useMemo(() => {
        const locale = intlLocale(language, preferences);
        const timeZone = preferences.timezone ?? 'UTC';
        const dateFormat = preferences.dateFormat ?? 'Y-m-d';
        const hour12 = preferences.timeFormat === 'h:i A';
        const calendar = preferences.calendar ?? 'gregory';
        const collator = new Intl.Collator(language, { numeric: true });

        const parse = (value: string | null | undefined): Date | null => {
            if (!value) {
                return null;
            }

            const date = new Date(
                DATE_ONLY.test(value) ? `${value}T00:00:00Z` : value,
            );

            return Number.isNaN(date.getTime()) ? null : date;
        };

        const zoneOf = (value: string): string =>
            DATE_ONLY.test(value) ? 'UTC' : timeZone;

        const formatDate = (date: Date, zone: string): string => {
            const pattern = PATTERNS[dateFormat];

            // Other calendars, and "as the language writes it", use the language's own style.
            if (calendar !== 'gregory' || !pattern) {
                return new Intl.DateTimeFormat(locale, {
                    timeZone: zone,
                    dateStyle: 'medium',
                }).format(date);
            }

            if (dateFormat === 'd M Y') {
                return new Intl.DateTimeFormat(locale, {
                    timeZone: zone,
                    year: 'numeric',
                    month: 'short',
                    day: 'numeric',
                }).format(date);
            }

            const parts = new Intl.DateTimeFormat(locale, {
                timeZone: zone,
                year: 'numeric',
                month: '2-digit',
                day: '2-digit',
            }).formatToParts(date);
            const part = (type: 'day' | 'month' | 'year') =>
                parts.find((p) => p.type === type)?.value ?? '';
            const byKey = { d: part('day'), m: part('month'), y: part('year') };

            return pattern.order.map((key) => byKey[key]).join(pattern.sep);
        };

        const clock = new Intl.DateTimeFormat(locale, {
            timeZone,
            hour: '2-digit',
            minute: '2-digit',
            hour12,
        });

        return {
            /** The Intl locale, for a formatter not covered here. */
            locale,
            timeZone,
            /** 0 = Sunday, 1 = Monday, 6 = Saturday. */
            weekStartsOn: WEEK_START[preferences.weekStartsOn ?? 'monday'] ?? 1,

            date: (
                value: string | null | undefined,
                fallback = '—',
            ): string => {
                const date = parse(value);

                return date && value
                    ? formatDate(date, zoneOf(value))
                    : fallback;
            },

            dateTime: (
                value: string | null | undefined,
                fallback = '—',
            ): string => {
                const date = parse(value);

                if (!date || !value) {
                    return fallback;
                }

                return DATE_ONLY.test(value)
                    ? formatDate(date, 'UTC')
                    : `${formatDate(date, timeZone)} ${clock.format(date)}`;
            },

            /** A time of day ("14:30" or "14:30:00") or the time of a date and time. */
            time: (
                value: string | null | undefined,
                fallback = '—',
            ): string => {
                if (!value) {
                    return fallback;
                }

                const match = /^(\d{1,2}):(\d{2})/.exec(value);

                if (match && value.length <= 8) {
                    return new Intl.DateTimeFormat(locale, {
                        timeZone: 'UTC',
                        hour: '2-digit',
                        minute: '2-digit',
                        hour12,
                    }).format(
                        new Date(
                            Date.UTC(
                                2000,
                                0,
                                1,
                                Number(match[1]),
                                Number(match[2]),
                            ),
                        ),
                    );
                }

                const date = parse(value);

                return date ? clock.format(date) : fallback;
            },

            /** A month ("2026-01") as "January 2026". */
            month: (
                value: string | null | undefined,
                fallback = '—',
            ): string => {
                const date = parse(value ? `${value.slice(0, 7)}-01` : value);

                return date
                    ? new Intl.DateTimeFormat(locale, {
                          timeZone: 'UTC',
                          year: 'numeric',
                          month: 'long',
                      }).format(date)
                    : fallback;
            },

            number: (
                value: number | null | undefined,
                decimals?: number,
                fallback = '—',
            ): string =>
                value === null || value === undefined || Number.isNaN(value)
                    ? fallback
                    : new Intl.NumberFormat(locale, {
                          minimumFractionDigits: decimals,
                          maximumFractionDigits: decimals ?? 2,
                      }).format(value),

            /** A percentage given as 0–100. */
            percent: (
                value: number | null | undefined,
                decimals = 0,
                fallback = '—',
            ): string =>
                value === null || value === undefined || Number.isNaN(value)
                    ? fallback
                    : new Intl.NumberFormat(locale, {
                          style: 'percent',
                          maximumFractionDigits: decimals,
                      }).format(value / 100),

            /** A stored phone number (+923001234567), as people of the school's country write it. */
            phone: (
                value: string | null | undefined,
                fallback = '—',
            ): string =>
                value ? formatPhone(value, preferences.country) : fallback,

            /** For sort(): names and titles in the language's alphabetical order. */
            compare: (a: string, b: string): number => collator.compare(a, b),

            /** Today in the school's time zone, "2026-01-31", for date fields. */
            today: (): string => todayIn(timeZone),

            /** This month in the school's time zone, "2026-01", for month fields. */
            thisMonth: (): string => todayIn(timeZone).slice(0, 7),
        };
    }, [language, preferences]);
}
