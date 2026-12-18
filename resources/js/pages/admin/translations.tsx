import { router, useForm } from '@inertiajs/react';
import { Pencil, RotateCcw } from 'lucide-react';
import type { FormEvent } from 'react';
import { useState } from 'react';
import Pagination from '@/components/data/pagination';
import SearchInput from '@/components/data/search-input';
import FormField from '@/components/form-field';
import PageHeader from '@/components/page-header';
import { TonePill } from '@/components/status-badge';
import { Button } from '@/components/ui/button';
import { Checkbox } from '@/components/ui/checkbox';
import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogTitle,
} from '@/components/ui/dialog';
import { Label } from '@/components/ui/label';
import { NativeSelect } from '@/components/ui/native-select';
import { Textarea } from '@/components/ui/textarea';
import { useFormat } from '@/hooks/use-format';
import { useTableFilters } from '@/hooks/use-table-filters';
import { useTranslation } from '@/hooks/use-translation';
import { destroy, index, update } from '@/routes/admin/translations';
import type { PaginatedList } from '@/types/communication';

type Text = {
    key: string;
    english: string;
    context: string | null;
    shared: string | null;
    override: string | null;
};

type Props = {
    texts: PaginatedList<Text>;
    language: {
        code: string;
        direction: 'ltr' | 'rtl';
        completion: number;
        changed: number;
    };
    locales: Record<string, string>;
    filters: { locale: string; search: string; changed: boolean };
    can: { edit: boolean };
};

function WordingDialog({
    text,
    language,
    onClose,
}: {
    text: Text;
    language: Props['language'];
    onClose: () => void;
}) {
    const { t } = useTranslation();
    const form = useForm({
        locale: language.code,
        key: text.key,
        text: text.override ?? text.shared ?? text.english,
    });

    const submit = (event: FormEvent): void => {
        event.preventDefault();
        form.put(update.url(), { preserveScroll: true, onSuccess: onClose });
    };

    return (
        <Dialog open onOpenChange={(open) => !open && onClose()}>
            <DialogContent>
                <DialogTitle>{t('Your wording')}</DialogTitle>
                <DialogDescription>
                    {t(
                        'Everyone in the institute who reads this language sees your wording instead of the shared one. Keep words in braces, such as {example}, exactly as they are.',
                        { example: '{name}' },
                    )}
                </DialogDescription>
                <form onSubmit={submit} className="grid gap-4">
                    <div className="grid gap-1 text-sm">
                        <p className="text-muted-foreground">{t('English')}</p>
                        <p dir="ltr" lang="en">
                            {text.english}
                        </p>
                    </div>
                    <FormField
                        label={t('Wording')}
                        id="wording"
                        error={form.errors.text}
                    >
                        <Textarea
                            id="wording"
                            dir={language.direction}
                            lang={language.code}
                            value={form.data.text}
                            onChange={(event) =>
                                form.setData('text', event.target.value)
                            }
                            rows={4}
                            required
                        />
                    </FormField>
                    <div className="flex justify-end gap-2">
                        <Button
                            type="button"
                            variant="outline"
                            onClick={onClose}
                        >
                            {t('Cancel')}
                        </Button>
                        <Button type="submit" disabled={form.processing}>
                            {t('Save')}
                        </Button>
                    </div>
                </form>
            </DialogContent>
        </Dialog>
    );
}

export default function Translations({
    texts,
    language,
    locales,
    filters,
    can,
}: Props) {
    const { t } = useTranslation();
    const format = useFormat();
    const [editing, setEditing] = useState<Text | null>(null);
    const { values, update: updateFilters } = useTableFilters(index.url(), {
        locale: filters.locale,
        search: filters.search,
        changed: filters.changed ? '1' : '',
    });

    const reset = (text: Text): void => {
        router.delete(destroy.url(), {
            data: { locale: language.code, key: text.key },
            preserveScroll: true,
        });
    };

    return (
        <div className="flex flex-1 flex-col gap-6 p-4 md:p-6">
            <PageHeader
                title={t('Wording')}
                description={t(
                    'Change any text of the app for your institute, in any language: for example "Pupils" instead of "Students". {language} is {percent} translated; you changed {changed, plural, one {# text} other {# texts}}.',
                    {
                        language: locales[language.code] ?? language.code,
                        percent: format.percent(language.completion),
                        changed: language.changed,
                    },
                )}
            />

            <div className="flex flex-col gap-3 md:flex-row md:items-center">
                <NativeSelect
                    aria-label={t('Language')}
                    value={values.locale}
                    onChange={(event) =>
                        updateFilters({ locale: event.target.value })
                    }
                    className="md:w-52"
                >
                    {Object.entries(locales).map(([code, name]) => (
                        <option key={code} value={code}>
                            {name}
                        </option>
                    ))}
                </NativeSelect>
                <SearchInput
                    value={values.search}
                    onChange={(search) =>
                        updateFilters({ search }, { debounce: true })
                    }
                    placeholder={t('Search the texts')}
                />
                <Label className="flex items-center gap-2 text-sm font-normal">
                    <Checkbox
                        checked={values.changed === '1'}
                        onCheckedChange={(checked) =>
                            updateFilters({ changed: checked ? '1' : '' })
                        }
                    />
                    {t('Only texts you changed')}
                </Label>
            </div>

            {texts.data.length === 0 ? (
                <p className="rounded-xl border border-dashed p-10 text-center text-sm text-muted-foreground">
                    {t('No texts match.')}
                </p>
            ) : (
                <ul className="divide-y rounded-2xl border bg-card shadow-sm">
                    {texts.data.map((text) => (
                        <li
                            key={text.key}
                            className="flex flex-col gap-3 p-4 sm:flex-row sm:items-start sm:justify-between"
                        >
                            <div className="grid min-w-0 gap-1 text-sm">
                                <p
                                    dir="ltr"
                                    lang="en"
                                    className="text-muted-foreground"
                                >
                                    {text.english}
                                    {text.context && (
                                        <span className="ms-2 text-xs">
                                            ({text.context})
                                        </span>
                                    )}
                                </p>
                                <p
                                    dir={language.direction}
                                    lang={language.code}
                                    className={
                                        text.override
                                            ? 'line-through opacity-60'
                                            : ''
                                    }
                                >
                                    {text.shared ?? (
                                        <span className="text-muted-foreground italic">
                                            {t('Not translated yet')}
                                        </span>
                                    )}
                                </p>
                                {text.override && (
                                    <p
                                        dir={language.direction}
                                        lang={language.code}
                                        className="font-medium"
                                    >
                                        <TonePill tone="info">
                                            {t('Yours')}
                                        </TonePill>{' '}
                                        {text.override}
                                    </p>
                                )}
                            </div>
                            {can.edit && (
                                <div className="flex shrink-0 gap-2">
                                    <Button
                                        size="sm"
                                        variant="outline"
                                        onClick={() => setEditing(text)}
                                    >
                                        <Pencil aria-hidden /> {t('Change')}
                                    </Button>
                                    {text.override && (
                                        <Button
                                            size="sm"
                                            variant="ghost"
                                            onClick={() => reset(text)}
                                        >
                                            <RotateCcw aria-hidden />{' '}
                                            {t('Use the shared one')}
                                        </Button>
                                    )}
                                </div>
                            )}
                        </li>
                    ))}
                </ul>
            )}

            <Pagination meta={texts.meta} />

            {editing && (
                <WordingDialog
                    text={editing}
                    language={language}
                    onClose={() => setEditing(null)}
                />
            )}
        </div>
    );
}
