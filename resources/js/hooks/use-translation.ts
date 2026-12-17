import { use, useCallback } from 'react';
import { useTranslation as useI18next } from 'react-i18next';
import { LocaleContext } from '@/components/locale/locale-provider';
import { translate } from '@/lib/i18n';
import type { LocaleProps, TranslationValues } from '@/lib/i18n';

type Translation = {
    /**
     * Translate an English text: t('Save'), t('Hello {name}', { name }),
     * t('{count, plural, one {# book} other {# books}}', { count }).
     * Where one English word has several meanings, add which: t('Mark|verb').
     */
    t: (key: string, values?: TranslationValues) => string;
    locale: LocaleProps;
};

export function useTranslation(): Translation {
    const { i18n } = useI18next();
    const locale = use(LocaleContext);

    if (locale === null) {
        throw new Error('useTranslation needs a LocaleProvider.');
    }

    const t = useCallback(
        (key: string, values?: TranslationValues) =>
            translate(i18n, key, values),
        [i18n],
    );

    return { t, locale };
}
