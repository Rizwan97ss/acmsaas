import { Head, useForm } from '@inertiajs/react';
import { ShieldCheck } from 'lucide-react';
import type { FormEvent } from 'react';
import FormField from '@/components/form-field';
import { LanguageMenu } from '@/components/locale/language-menu';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Spinner } from '@/components/ui/spinner';
import { useTranslation } from '@/hooks/use-translation';
import { store } from '@/routes/central/login';

/**
 * Sign-in for platform administrators (central domain only). Institute staff sign in
 * at their own institute's address instead.
 */
export default function PlatformLogin() {
    const { t } = useTranslation();

    const form = useForm({ email: '', password: '' });

    const submit = (event: FormEvent): void => {
        event.preventDefault();
        form.post(store.url(), { onFinish: () => form.reset('password') });
    };

    return (
        <div className="flex min-h-screen flex-col items-center justify-center gap-4 bg-gradient-to-br from-navy-950 via-navy-900 to-royal-800 p-4">
            <Head title={t('Platform sign in')} />
            <form
                onSubmit={submit}
                className="w-full max-w-sm space-y-5 rounded-2xl bg-card p-7 shadow-2xl"
            >
                <div className="flex flex-col items-center gap-2 text-center">
                    <span className="flex size-12 items-center justify-center rounded-xl bg-gold-400 text-navy-950">
                        <ShieldCheck className="size-6" aria-hidden />
                    </span>
                    <h1 className="text-xl font-semibold">
                        {t('Platform console')}
                    </h1>
                    <p className="text-sm text-muted-foreground">
                        {t(
                            'For platform administrators only. Institute staff sign in at their institute’s own address.',
                        )}
                    </p>
                </div>
                <FormField
                    id="email"
                    label={t('Email')}
                    required
                    error={form.errors.email}
                >
                    <Input
                        id="email"
                        type="email"
                        autoComplete="username"
                        autoFocus
                        value={form.data.email}
                        onChange={(event) =>
                            form.setData('email', event.target.value)
                        }
                    />
                </FormField>
                <FormField
                    id="password"
                    label={t('Password')}
                    required
                    error={form.errors.password}
                >
                    <Input
                        id="password"
                        type="password"
                        autoComplete="current-password"
                        value={form.data.password}
                        onChange={(event) =>
                            form.setData('password', event.target.value)
                        }
                    />
                </FormField>
                <Button
                    type="submit"
                    className="w-full"
                    disabled={form.processing}
                >
                    {form.processing && <Spinner />} {t('Sign in')}
                </Button>
            </form>
            <LanguageMenu className="text-white/80 hover:bg-white/10 hover:text-white" />
        </div>
    );
}
