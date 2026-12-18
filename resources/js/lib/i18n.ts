import { createInstance } from 'i18next';
import type { i18n as I18n } from 'i18next';
import ICU from 'i18next-icu';

/**
 * Texts come from lang/{locale}.json, the files PHP reads too. The English text is the key,
 * so English needs no file here. Other languages are downloaded only when used.
 */

export type Messages = Record<string, string>;

export type LocaleOption = {
    code: string;
    name: string;
    native: string;
    direction: 'ltr' | 'rtl';
    beta: boolean;
};

export type LocaleProps = {
    current: string;
    direction: 'ltr' | 'rtl';
    /** The script's font: a stylesheet in resources/css/fonts. */
    font: string;
    /** Intl numbering system for numbers inside texts: latn, arab or arabext. */
    digits?: string;
    /** The institute's own wordings per language, used before the shared files. */
    overrides?: Record<string, Messages>;
    /** The language is machine-translated: offer "suggest a fix". */
    machine?: boolean;
    /** Where to look for a text, in order. Ends with English. */
    chain: string[];
    available: LocaleOption[];
};

const SOURCE = 'en';

const files = import.meta.glob<Messages>(['/lang/*.json', '!/lang/en.json'], {
    import: 'default',
});

const loaded = new Map<string, Messages>();

export async function loadMessages(locales: string[]): Promise<void> {
    await Promise.all(
        locales.map(async (locale) => {
            const load = files[`/lang/${locale}.json`];

            if (!load || loaded.has(locale)) {
                return;
            }

            try {
                loaded.set(locale, await load());
            } catch {
                // Offline, or replaced by a newer release: English is better than no page.
            }
        }),
    );
}

export const loadEveryLocale = (): Promise<void> =>
    loadMessages(Object.keys(files).map((path) => path.slice(6, -5)));

/**
 * A new instance per language rather than a shared one that changes: the server renders
 * pages for many people at once.
 */
export function createI18n(
    chain: string[],
    digits = 'latn',
    overrides: Record<string, Messages> = {},
): I18n {
    const instance = createInstance();

    void instance.use(new ICU()).init({
        // "{count, number}" and plural "#" use the school's digits.
        i18nFormat: {
            parseLngForICU: (lng: string) => `${lng}-u-nu-${digits}`,
        },
        lng: chain[0],
        fallbackLng: chain.slice(1),
        load: 'currentOnly',
        resources: Object.fromEntries(
            chain.map((locale) => [
                locale,
                {
                    translation: {
                        ...loaded.get(locale),
                        ...overrides[locale],
                    },
                },
            ]),
        ),
        // Keys are sentences, so dots and colons in them mean nothing.
        keySeparator: false,
        nsSeparator: false,
        returnEmptyString: false,
        initAsync: false,
        interpolation: { escapeValue: false },
    });

    return instance;
}

export type TranslationValues = Record<string, string | number>;

/** The t() of useTranslation(), for functions outside a component that are given it. */
export type Translate = (key: string, values?: TranslationValues) => string;

/** The English text of a key: without its context ("Mark|verb" is "Mark"). */
export const sourceText = (key: string): string =>
    key.replace(/(?<=\S)\|[a-z][a-z ]*$/, '');

export function translate(
    i18n: I18n,
    key: string,
    values: TranslationValues = {},
): string {
    // The plural rules must be those of the language the text was found in.
    const found = i18n.languages.find((locale) =>
        Boolean(i18n.getResource(locale, 'translation', key)),
    );

    return i18n.t(key, {
        ...values,
        lng: found ?? SOURCE,
        defaultValue: sourceText(key),
    });
}

/**
 * Marks a text defined outside a component (a list of menu items, say) so that lang:check
 * finds it. Pass it to t() where it is shown.
 */
export const msg = (key: string): string => key;
