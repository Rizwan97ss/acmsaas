import { usePage } from '@inertiajs/react';
import { useFormat } from '@/hooks/use-format';

/** ISO 4217 currencies without minor units: amounts are stored as they are (App\Services\Finance\Money). */
const WHOLE_UNITS = new Set([
    'BIF',
    'CLP',
    'DJF',
    'GNF',
    'ISK',
    'JPY',
    'KMF',
    'KRW',
    'PYG',
    'RWF',
    'UGX',
    'UYI',
    'VND',
    'VUV',
    'XAF',
    'XOF',
    'XPF',
]);

/** Decimal places a currency is stored with: 0 (yen, won) or 2. */
export const decimalsOf = (currency: string): number =>
    WHOLE_UNITS.has(currency.toUpperCase()) ? 0 : 2;

function formatterFor(locale: string, currency: string): Intl.NumberFormat {
    const decimals = decimalsOf(currency);

    try {
        return new Intl.NumberFormat(locale, {
            style: 'currency',
            currency,
            minimumFractionDigits: decimals,
            maximumFractionDigits: decimals,
        });
    } catch {
        return new Intl.NumberFormat(locale, {
            minimumFractionDigits: decimals,
            maximumFractionDigits: decimals,
        });
    }
}

/**
 * Formats integer minor units (cents; whole yen). Saved records carry the currency they
 * were made in: pass it here for a page about one record, or to `format` for a row in a
 * list. Without one, the school's current currency is used (totals, forms for new records).
 */
export function useMoney(recordCurrency?: string) {
    const { preferences } = usePage().props;
    const { locale } = useFormat();
    const currency = recordCurrency ?? preferences.currency ?? 'USD';
    const formatter = formatterFor(locale, currency);

    return {
        currency,
        decimals: decimalsOf(currency),
        format: (
            minor: number | null | undefined,
            rowCurrency: string = currency,
        ): string =>
            minor === null || minor === undefined
                ? '—'
                : (rowCurrency === currency
                      ? formatter
                      : formatterFor(locale, rowCurrency)
                  ).format(minor / 10 ** decimalsOf(rowCurrency)),
        /** Minor units as plain digits for a form field: "1500.50", "1500" for yen. */
        toMajor: (minor: number): string =>
            (minor / 10 ** decimalsOf(currency)).toFixed(decimalsOf(currency)),
    };
}
