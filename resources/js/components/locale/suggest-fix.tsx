import { useForm } from '@inertiajs/react';
import { MessageSquareText } from 'lucide-react';
import type { FormEvent } from 'react';
import { useState } from 'react';
import FormField from '@/components/form-field';
import { Button } from '@/components/ui/button';
import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogTitle,
} from '@/components/ui/dialog';
import { Textarea } from '@/components/ui/textarea';
import { useTranslation } from '@/hooks/use-translation';
import { store } from '@/routes/translation-suggestions';

/**
 * On a machine-translated language: a link to send a better wording for a text on
 * screen. Text selected on the page is filled in. Suggestions are reviewed before use.
 */
export default function SuggestFix() {
    const { t, locale } = useTranslation();
    const [open, setOpen] = useState(false);
    const form = useForm({
        locale: locale.current,
        shown_text: '',
        suggestion: '',
        page: '',
    });

    if (!locale.machine) {
        return null;
    }

    const start = (): void => {
        const selected = window.getSelection()?.toString().trim() ?? '';

        form.setData({
            locale: locale.current,
            shown_text: selected.slice(0, 1000),
            suggestion: '',
            page: window.location.pathname,
        });
        setOpen(true);
    };

    const submit = (event: FormEvent): void => {
        event.preventDefault();
        form.post(store.url(), {
            preserveScroll: true,
            onSuccess: () => setOpen(false),
        });
    };

    return (
        <>
            <button
                type="button"
                onClick={start}
                className="flex items-center gap-2 rounded-md px-2 py-1.5 text-start text-xs text-sidebar-foreground/70 hover:bg-sidebar-accent hover:text-sidebar-accent-foreground"
            >
                <MessageSquareText className="size-3.5 shrink-0" aria-hidden />
                {t('Beta translation — suggest a fix')}
            </button>
            <Dialog open={open} onOpenChange={setOpen}>
                <DialogContent>
                    <DialogTitle>{t('Suggest a better wording')}</DialogTitle>
                    <DialogDescription>
                        {t(
                            'This language was translated by machine. Tell us which text reads wrong and how you would say it. Select the text on the page first to fill it in.',
                        )}
                    </DialogDescription>
                    <form onSubmit={submit} className="grid gap-4">
                        <FormField
                            id="shown-text"
                            label={t('The text as it is now')}
                            error={form.errors.shown_text}
                        >
                            <Textarea
                                id="shown-text"
                                value={form.data.shown_text}
                                onChange={(event) =>
                                    form.setData(
                                        'shown_text',
                                        event.target.value,
                                    )
                                }
                                rows={2}
                                required
                            />
                        </FormField>
                        <FormField
                            id="suggestion"
                            label={t('How it should read')}
                            error={form.errors.suggestion}
                        >
                            <Textarea
                                id="suggestion"
                                value={form.data.suggestion}
                                onChange={(event) =>
                                    form.setData(
                                        'suggestion',
                                        event.target.value,
                                    )
                                }
                                rows={3}
                                required
                            />
                        </FormField>
                        <div className="flex justify-end gap-2">
                            <Button
                                type="button"
                                variant="outline"
                                onClick={() => setOpen(false)}
                            >
                                {t('Cancel')}
                            </Button>
                            <Button type="submit" disabled={form.processing}>
                                {t('Send')}
                            </Button>
                        </div>
                    </form>
                </DialogContent>
            </Dialog>
        </>
    );
}
