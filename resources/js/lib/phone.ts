import { parsePhoneNumberFromString } from 'libphonenumber-js/min';
import type { CountryCode } from 'libphonenumber-js/min';

/**
 * A stored phone number (+923001234567) as people write it: the national form for
 * a number of the school's country (0300 1234567), the international form for any
 * other (+44 20 7946 0958). What cannot be read is shown as it was typed.
 */
export function formatPhone(value: string, country?: string | null): string {
    const number = parsePhoneNumberFromString(
        value,
        (country?.toUpperCase() || undefined) as CountryCode | undefined,
    );

    if (!number) {
        return value;
    }

    return country && number.country === country.toUpperCase()
        ? number.formatNational()
        : number.formatInternational();
}
