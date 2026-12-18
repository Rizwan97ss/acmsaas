import { router } from '@inertiajs/react';
import { Check, X } from 'lucide-react';
import Pagination from '@/components/data/pagination';
import PlatformLayout from '@/components/platform/platform-layout';
import { TonePill } from '@/components/status-badge';
import type { StatusTone } from '@/components/status-badge';
import { Button } from '@/components/ui/button';
import { NativeSelect } from '@/components/ui/native-select';
import { useFormat } from '@/hooks/use-format';
import { useTableFilters } from '@/hooks/use-table-filters';
import { useTranslation } from '@/hooks/use-translation';
import { msg } from '@/lib/i18n';
import { index } from '@/routes/central/translations';
import { update } from '@/routes/central/translations/suggestions';
import type { PaginationMeta } from '@/types/learning';

type Language = {
    code: string;
    name: string;
    native: string;
    status: string;
    tier: 'reviewed' | 'machine';
    offered: boolean;
    completion: number;
    review: number;
    pending: number;
};

type Suggestion = {
    id: number;
    locale: string;
    english: string | null;
    shown_text: string;
    suggestion: string;
    page: string | null;
    tenant: string | null;
    status: string;
    created_at: string | null;
};

type Props = {
    languages: Language[];
    suggestions: { data: Suggestion[]; meta: PaginationMeta };
    filters: { locale: string | null; status: string };
};

const STATUSES: Record<string, string> = {
    pending: msg('Waiting for review'),
    approved: msg('Approved'),
    rejected: msg('Rejected'),
    applied: msg('In the files'),
};

const tierTone: Record<Language['tier'], StatusTone> = {
    reviewed: 'success',
    machine: 'warning',
};

/** A bar for a share, 0–100, with its number. */
function Share({ value }: { value: number }) {
    const format = useFormat();

    return (
        <div className="flex items-center gap-2">
            <div className="h-1.5 w-20 overflow-hidden rounded-full bg-muted">
                <div
                    className="h-full rounded-full bg-primary"
                    style={{ width: `${value}%` }}
                />
            </div>
            <span className="text-xs tabular-nums">
                {format.percent(value, 1)}
            </span>
        </div>
    );
}

export default function Translations({
    languages,
    suggestions,
    filters,
}: Props) {
    const { t } = useTranslation();
    const format = useFormat();
    const { values, update: updateFilters } = useTableFilters(index.url(), {
        locale: filters.locale ?? '',
        status: filters.status,
    });

    const review = (suggestion: Suggestion, status: 'approved' | 'rejected') =>
        router.put(
            update.url(suggestion.id),
            { status },
            { preserveScroll: true },
        );

    return (
        <PlatformLayout title={t('Translations')}>
            <section className="overflow-x-auto rounded-2xl border bg-card shadow-sm">
                <table className="w-full text-sm">
                    <thead className="border-b bg-muted/50 text-start text-xs text-muted-foreground uppercase">
                        <tr>
                            <th className="px-4 py-2 text-start">
                                {t('Language')}
                            </th>
                            <th className="px-4 py-2 text-start">
                                {t('Translated by')}
                            </th>
                            <th className="px-4 py-2 text-start">
                                {t('Complete')}
                            </th>
                            <th className="px-4 py-2 text-start">
                                {t('Reviewed')}
                            </th>
                            <th className="px-4 py-2 text-start">
                                {t('Suggestions')}
                            </th>
                        </tr>
                    </thead>
                    <tbody className="divide-y">
                        {languages.map((language) => (
                            <tr key={language.code}>
                                <td className="px-4 py-2">
                                    <span lang={language.code}>
                                        {language.native}
                                    </span>
                                    <span className="ms-2 text-xs text-muted-foreground">
                                        {language.code}
                                        {!language.offered &&
                                            ` · ${t('not offered yet')}`}
                                    </span>
                                </td>
                                <td className="px-4 py-2">
                                    <TonePill tone={tierTone[language.tier]}>
                                        {language.tier === 'reviewed'
                                            ? t('A native speaker')
                                            : t('Machine')}
                                    </TonePill>
                                </td>
                                <td className="px-4 py-2">
                                    <Share value={language.completion} />
                                </td>
                                <td className="px-4 py-2">
                                    <Share value={language.review} />
                                </td>
                                <td className="px-4 py-2 tabular-nums">
                                    {format.number(language.pending)}
                                </td>
                            </tr>
                        ))}
                    </tbody>
                </table>
            </section>

            <section className="grid gap-4">
                <div className="flex flex-col gap-2 sm:flex-row sm:items-center sm:justify-between">
                    <h2 className="text-lg font-semibold">
                        {t('Suggested wordings')}
                    </h2>
                    <div className="flex gap-2">
                        <NativeSelect
                            aria-label={t('Language')}
                            value={values.locale}
                            onChange={(event) =>
                                updateFilters({ locale: event.target.value })
                            }
                        >
                            <option value="">{t('All languages')}</option>
                            {languages.map((language) => (
                                <option
                                    key={language.code}
                                    value={language.code}
                                >
                                    {language.name}
                                </option>
                            ))}
                        </NativeSelect>
                        <NativeSelect
                            aria-label={t('Status')}
                            value={values.status}
                            onChange={(event) =>
                                updateFilters({ status: event.target.value })
                            }
                        >
                            {Object.entries(STATUSES).map(([code, label]) => (
                                <option key={code} value={code}>
                                    {t(label)}
                                </option>
                            ))}
                        </NativeSelect>
                    </div>
                </div>

                {suggestions.data.length === 0 ? (
                    <p className="rounded-xl border border-dashed p-10 text-center text-sm text-muted-foreground">
                        {t('No suggestions here.')}
                    </p>
                ) : (
                    <ul className="grid gap-3">
                        {suggestions.data.map((suggestion) => (
                            <li
                                key={suggestion.id}
                                className="rounded-2xl border bg-card p-4 shadow-sm"
                            >
                                <p className="text-xs text-muted-foreground">
                                    {[
                                        suggestion.locale,
                                        suggestion.tenant,
                                        suggestion.page,
                                        format.dateTime(suggestion.created_at),
                                    ]
                                        .filter(Boolean)
                                        .join(' · ')}
                                </p>
                                {suggestion.english && (
                                    <p
                                        dir="ltr"
                                        lang="en"
                                        className="mt-2 text-sm"
                                    >
                                        {suggestion.english}
                                    </p>
                                )}
                                <p
                                    dir="auto"
                                    lang={suggestion.locale}
                                    className="mt-1 text-sm text-muted-foreground line-through"
                                >
                                    {suggestion.shown_text}
                                </p>
                                <p
                                    dir="auto"
                                    lang={suggestion.locale}
                                    className="mt-1 font-medium"
                                >
                                    {suggestion.suggestion}
                                </p>
                                {!suggestion.english && (
                                    <p className="mt-1 text-xs text-muted-foreground">
                                        {t(
                                            'No text of the app matches what was on screen exactly, so this cannot be put in the files automatically.',
                                        )}
                                    </p>
                                )}
                                {suggestion.status === 'pending' && (
                                    <div className="mt-3 flex gap-2">
                                        <Button
                                            size="sm"
                                            onClick={() =>
                                                review(suggestion, 'approved')
                                            }
                                        >
                                            <Check aria-hidden /> {t('Approve')}
                                        </Button>
                                        <Button
                                            size="sm"
                                            variant="outline"
                                            onClick={() =>
                                                review(suggestion, 'rejected')
                                            }
                                        >
                                            <X aria-hidden /> {t('Reject')}
                                        </Button>
                                    </div>
                                )}
                            </li>
                        ))}
                    </ul>
                )}

                <Pagination meta={suggestions.meta} />
            </section>
        </PlatformLayout>
    );
}
