import { router } from '@inertiajs/react';
import { DirectionProvider } from '@radix-ui/react-direction';
import { createContext, useEffect, useState } from 'react';
import type { ReactNode } from 'react';
import { I18nextProvider } from 'react-i18next';
import { createI18n, loadMessages } from '@/lib/i18n';
import type { LocaleProps } from '@/lib/i18n';

export const LocaleContext = createContext<LocaleProps | null>(null);

// Loaded only when a language that needs one is chosen; the first page gets its own from the server.
const fonts = import.meta.glob('../../../css/fonts/*.css');

/** Load a script's font (a key from config/locales.php), for text in another language than the page's. */
export const loadFont = (key: string): Promise<unknown> =>
    fonts[`../../../css/fonts/${key}.css`]?.() ?? Promise.resolve();

const sameLanguage = (a: LocaleProps, b: LocaleProps): boolean =>
    a.chain.join() === b.chain.join() &&
    a.digits === b.digits &&
    JSON.stringify(a.overrides) === JSON.stringify(b.overrides);

const i18nFor = (locale: LocaleProps) =>
    createI18n(locale.chain, locale.digits, locale.overrides);

/**
 * Gives the page its language and direction, and follows when a visit changes them: the
 * language menu, or signing in to an account with another language.
 */
export function LocaleProvider({
    initial,
    children,
}: {
    initial: LocaleProps;
    children: ReactNode;
}) {
    const [state, setState] = useState(() => ({
        locale: initial,
        i18n: i18nFor(initial),
    }));
    const { locale, i18n } = state;

    useEffect(() => {
        let latest = locale;

        // Not 'navigate': going back shows an old page, whose language may be the previous one.
        return router.on('success', (event) => {
            const next = event.detail.page.props.locale as
                | LocaleProps
                | undefined;

            if (!next || sameLanguage(latest, next)) {
                return;
            }

            latest = next;
            void loadMessages(next.chain).then(() => {
                // Someone who switches twice quickly gets the last choice.
                if (latest === next) {
                    setState({ locale: next, i18n: i18nFor(next) });
                }
            });
        });
    }, [locale]);

    useEffect(() => {
        document.documentElement.lang = locale.current;
        document.documentElement.dir = locale.direction;
        void loadFont(locale.font).then(() => {
            document.documentElement.dataset.font = locale.font;
        });
    }, [locale]);

    return (
        <LocaleContext value={locale}>
            <DirectionProvider dir={locale.direction}>
                <I18nextProvider i18n={i18n}>{children}</I18nextProvider>
            </DirectionProvider>
        </LocaleContext>
    );
}
