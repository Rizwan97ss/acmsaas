import { usePage } from '@inertiajs/react';

function formatterFor(currency: string): Intl.NumberFormat {
    try {
        return new Intl.NumberFormat(undefined, {
            style: 'currency',
            currency,
        });
    } catch {
        return new Intl.NumberFormat(undefined, {
            minimumFractionDigits: 2,
            maximumFractionDigits: 2,
        });
    }
}

/**
 * Formats integer minor units (cents). Saved records carry the currency they were made in:
 * pass it here for a page about one record, or to `format` for a row in a list. Without
 * one, the school's current currency is used (totals, forms for new records).
 */
export function useMoney(recordCurrency?: string) {
    const { preferences } = usePage().props;
    const currency = recordCurrency ?? preferences.currency ?? 'USD';
    const formatter = formatterFor(currency);

    return {
        currency,
        format: (
            cents: number | null | undefined,
            rowCurrency: string = currency,
        ): string =>
            cents === null || cents === undefined
                ? '—'
                : (rowCurrency === currency
                      ? formatter
                      : formatterFor(rowCurrency)
                  ).format(cents / 100),
        toMajor: (cents: number): string => (cents / 100).toFixed(2),
    };
}
