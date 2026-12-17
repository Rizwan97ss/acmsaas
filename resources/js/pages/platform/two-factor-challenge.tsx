import { Head, Link, useForm } from '@inertiajs/react';
import { KeyRound } from 'lucide-react';
import type { FormEvent } from 'react';
import { useState } from 'react';
import FormField from '@/components/form-field';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Spinner } from '@/components/ui/spinner';
import { useTranslation } from '@/hooks/use-translation';
import { login } from '@/routes/central';
import { store } from '@/routes/central/two-factor/login';

/**
 * Second sign-in step for platform admins: a code from their authenticator app, or
 * one of their single-use recovery codes.
 */
export default function PlatformTwoFactorChallenge() {
    const { t } = useTranslation();

    const [useRecovery, setUseRecovery] = useState(false);
    const form = useForm({ code: '', recovery_code: '' });

    const submit = (event: FormEvent): void => {
        event.preventDefault();
        form.transform((data) =>
            useRecovery
                ? { recovery_code: data.recovery_code }
                : { code: data.code },
        );
        form.post(store.url(), {
            onFinish: () => form.reset('code', 'recovery_code'),
        });
    };

    return (
        <div className="flex min-h-screen items-center justify-center bg-gradient-to-br from-navy-950 via-navy-900 to-royal-800 p-4">
            <Head title={t('Two-factor sign in')} />
            <form
                onSubmit={submit}
                className="w-full max-w-sm space-y-5 rounded-2xl bg-card p-7 shadow-2xl"
            >
                <div className="flex flex-col items-center gap-2 text-center">
                    <span className="flex size-12 items-center justify-center rounded-xl bg-gold-400 text-navy-950">
                        <KeyRound className="size-6" aria-hidden />
                    </span>
                    <h1 className="text-xl font-semibold">
                        {t('Two-factor sign in')}
                    </h1>
                    <p className="text-sm text-muted-foreground">
                        {useRecovery
                            ? t(
                                  'Enter one of your recovery codes. Each code works once.',
                              )
                            : t(
                                  'Enter the 6-digit code from your authenticator app.',
                              )}
                    </p>
                </div>
                {useRecovery ? (
                    <FormField
                        id="recovery_code"
                        label={t('Recovery code')}
                        required
                        error={form.errors.recovery_code}
                    >
                        <Input
                            id="recovery_code"
                            autoComplete="one-time-code"
                            autoFocus
                            value={form.data.recovery_code}
                            onChange={(event) =>
                                form.setData(
                                    'recovery_code',
                                    event.target.value,
                                )
                            }
                        />
                    </FormField>
                ) : (
                    <FormField
                        id="code"
                        label={t('Authentication code')}
                        required
                        error={form.errors.code}
                    >
                        <Input
                            id="code"
                            inputMode="numeric"
                            autoComplete="one-time-code"
                            maxLength={6}
                            autoFocus
                            value={form.data.code}
                            onChange={(event) =>
                                form.setData('code', event.target.value)
                            }
                        />
                    </FormField>
                )}
                <Button
                    type="submit"
                    className="w-full"
                    disabled={form.processing}
                >
                    {form.processing && <Spinner />} {t('Continue')}
                </Button>
                <div className="flex justify-between text-sm">
                    <button
                        type="button"
                        className="text-muted-foreground underline-offset-4 hover:underline"
                        onClick={() => {
                            setUseRecovery(!useRecovery);
                            form.clearErrors();
                        }}
                    >
                        {useRecovery
                            ? t('Use authenticator code')
                            : t('Use a recovery code')}
                    </button>
                    <Link
                        href={login()}
                        className="text-muted-foreground underline-offset-4 hover:underline"
                    >
                        {t('Start over')}
                    </Link>
                </div>
            </form>
        </div>
    );
}
