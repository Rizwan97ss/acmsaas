import { router, useForm } from '@inertiajs/react';
import { CheckCircle2, ShieldAlert } from 'lucide-react';
import type { FormEvent } from 'react';
import { useEffect, useState } from 'react';
import FormField from '@/components/form-field';
import RichText from '@/components/locale/rich-text';
import PlatformLayout from '@/components/platform/platform-layout';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Spinner } from '@/components/ui/spinner';
import { useTranslation } from '@/hooks/use-translation';
import {
    confirm,
    enable,
    recoveryCodes as recoveryCodesRoute,
} from '@/routes/central/security';

type Props = {
    enabled: boolean;
    setup: { qr: string; secret: string } | null;
};

/**
 * The platform admin's sign-in security. An authenticator app is required before the
 * rest of the console can be used.
 */
export default function PlatformSecurity({ enabled, setup }: Props) {
    const { t } = useTranslation();

    const [codes, setCodes] = useState<string[] | null>(null);
    const start = useForm({ password: '' });
    const verify = useForm({ code: '' });
    const regenerate = useForm({ password: '' });

    useEffect(
        () =>
            router.on('flash', (event) => {
                const flashed = (event as CustomEvent).detail?.flash
                    ?.recoveryCodes as string[] | undefined;

                if (Array.isArray(flashed)) {
                    setCodes(flashed);
                }
            }),
        [],
    );

    const submitStart = (event: FormEvent): void => {
        event.preventDefault();
        start.post(enable.url(), {
            preserveScroll: true,
            onFinish: () => start.reset('password'),
        });
    };

    const submitVerify = (event: FormEvent): void => {
        event.preventDefault();
        verify.post(confirm.url(), {
            preserveScroll: true,
            onFinish: () => verify.reset('code'),
        });
    };

    const submitRegenerate = (event: FormEvent): void => {
        event.preventDefault();
        regenerate.post(recoveryCodesRoute.url(), {
            preserveScroll: true,
            onFinish: () => regenerate.reset('password'),
        });
    };

    return (
        <PlatformLayout title={t('Sign-in security')}>
            <section className="max-w-2xl space-y-5 rounded-2xl border bg-card p-6">
                {enabled ? (
                    <div className="flex items-start gap-3">
                        <CheckCircle2
                            className="mt-0.5 size-5 text-emerald-600"
                            aria-hidden
                        />
                        <div>
                            <h2 className="font-semibold">
                                {t('Two-factor sign-in is on')}
                            </h2>
                            <p className="text-sm text-muted-foreground">
                                {t(
                                    'Every sign-in to the platform console asks for a code from your authenticator app.',
                                )}
                            </p>
                        </div>
                    </div>
                ) : (
                    <div className="flex items-start gap-3 rounded-xl bg-amber-50 p-4 text-amber-900 dark:bg-amber-950 dark:text-amber-100">
                        <ShieldAlert className="mt-0.5 size-5" aria-hidden />
                        <div>
                            <h2 className="font-semibold">
                                {t('Set up two-factor sign-in to continue')}
                            </h2>
                            <p className="text-sm">
                                {t(
                                    'Platform admins can create, suspend and delete every institute, so an authenticator app is required before the console can be used.',
                                )}
                            </p>
                        </div>
                    </div>
                )}

                {!enabled && setup === null && (
                    <form onSubmit={submitStart} className="space-y-4">
                        <FormField
                            id="password"
                            label={t('Confirm your password to start')}
                            required
                            error={start.errors.password}
                        >
                            <Input
                                id="password"
                                type="password"
                                autoComplete="current-password"
                                value={start.data.password}
                                onChange={(event) =>
                                    start.setData(
                                        'password',
                                        event.target.value,
                                    )
                                }
                            />
                        </FormField>
                        <Button type="submit" disabled={start.processing}>
                            {start.processing && <Spinner />}{' '}
                            {t('Set up authenticator app')}
                        </Button>
                    </form>
                )}

                {!enabled && setup !== null && (
                    <form onSubmit={submitVerify} className="space-y-4">
                        <p className="text-sm text-muted-foreground">
                            {t(
                                'Scan this code with your authenticator app, then enter the 6-digit code it shows.',
                            )}
                        </p>
                        <div
                            className="w-fit rounded-xl bg-white p-3"
                            dangerouslySetInnerHTML={{ __html: setup.qr }}
                        />
                        <p className="text-sm">
                            <RichText
                                text={t(
                                    'Or enter this key: <code>{key}</code>',
                                    { key: setup.secret },
                                )}
                                tags={{
                                    code: (words) => (
                                        <code className="rounded bg-muted px-1.5 py-0.5 font-mono">
                                            {words}
                                        </code>
                                    ),
                                }}
                            />
                        </p>
                        <FormField
                            id="code"
                            label={t('Authentication code')}
                            required
                            error={verify.errors.code}
                        >
                            <Input
                                id="code"
                                inputMode="numeric"
                                autoComplete="one-time-code"
                                maxLength={6}
                                value={verify.data.code}
                                onChange={(event) =>
                                    verify.setData('code', event.target.value)
                                }
                            />
                        </FormField>
                        <Button type="submit" disabled={verify.processing}>
                            {verify.processing && <Spinner />} {t('Turn on')}
                        </Button>
                    </form>
                )}

                {codes !== null && (
                    <div className="space-y-2 rounded-xl border border-dashed p-4">
                        <h3 className="font-semibold">
                            {t('Your recovery codes')}
                        </h3>
                        <p className="text-sm text-muted-foreground">
                            {t(
                                'Store these somewhere safe. Each one signs you in once if you lose your phone. They are not shown again.',
                            )}
                        </p>
                        <ul className="grid grid-cols-2 gap-1 font-mono text-sm">
                            {codes.map((code) => (
                                <li key={code}>{code}</li>
                            ))}
                        </ul>
                    </div>
                )}

                {enabled && (
                    <form
                        onSubmit={submitRegenerate}
                        className="space-y-4 border-t pt-5"
                    >
                        <FormField
                            id="regenerate-password"
                            label={t(
                                'New recovery codes (confirm your password)',
                            )}
                            error={regenerate.errors.password}
                        >
                            <Input
                                id="regenerate-password"
                                type="password"
                                autoComplete="current-password"
                                value={regenerate.data.password}
                                onChange={(event) =>
                                    regenerate.setData(
                                        'password',
                                        event.target.value,
                                    )
                                }
                            />
                        </FormField>
                        <Button
                            type="submit"
                            variant="secondary"
                            disabled={regenerate.processing}
                        >
                            {regenerate.processing && <Spinner />}{' '}
                            {t('Replace recovery codes')}
                        </Button>
                    </form>
                )}
            </section>
        </PlatformLayout>
    );
}
