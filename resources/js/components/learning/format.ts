/** The language on screen (LocaleProvider keeps <html lang> current). */
const pageLanguage = (): string | undefined =>
    typeof document === 'undefined'
        ? undefined
        : document.documentElement.lang || undefined;

/** "1.2 MB", in the language's own units and digits. */
export function fileSize(bytes: number, locale?: string): string {
    const units = ['byte', 'kilobyte', 'megabyte', 'gigabyte'];
    let value = bytes;
    let unit = 0;

    while (value >= 1024 && unit < units.length - 1) {
        value /= 1024;
        unit++;
    }

    return new Intl.NumberFormat(locale ?? pageLanguage(), {
        style: 'unit',
        unit: units[unit],
        unitDisplay: 'short',
        maximumFractionDigits: unit === 0 || value >= 10 ? 0 : 1,
    }).format(value);
}

/** "in 3 days", "2 hours ago", for upcoming classes and deadlines. */
export function relativeTime(
    iso: string,
    locale?: string,
    now = Date.now(),
): string {
    const diff = new Date(iso).getTime() - now;
    const abs = Math.abs(diff);
    const formatter = new Intl.RelativeTimeFormat(locale ?? pageLanguage(), {
        numeric: 'auto',
    });
    const units: [Intl.RelativeTimeFormatUnit, number][] = [
        ['day', 86_400_000],
        ['hour', 3_600_000],
        ['minute', 60_000],
    ];

    for (const [unit, size] of units) {
        if (abs >= size || unit === 'minute') {
            return formatter.format(Math.round(diff / size), unit);
        }
    }

    return '';
}

/** ISO timestamp → value for an <input type="datetime-local"> in the viewer's time zone. */
export function isoToLocalInput(iso: string | null | undefined): string {
    if (!iso) {
        return '';
    }

    const date = new Date(iso);
    date.setMinutes(date.getMinutes() - date.getTimezoneOffset());

    return date.toISOString().slice(0, 16);
}

/** datetime-local value → ISO timestamp with the viewer's offset, so the server stores the right moment. */
export function localInputToIso(value: string): string | null {
    return value === '' ? null : new Date(value).toISOString();
}
