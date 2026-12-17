import { Form, Head } from '@inertiajs/react';
import { LogOut, MailCheck, RotateCw } from 'lucide-react';
import AuthStatus from '@/components/auth-status';
import RichText from '@/components/locale/rich-text';
import TextLink from '@/components/text-link';
import { Button } from '@/components/ui/button';
import { Spinner } from '@/components/ui/spinner';
import { useTranslation } from '@/hooks/use-translation';
import { msg } from '@/lib/i18n';
import { logout } from '@/routes';
import { send } from '@/routes/verification';

export default function VerifyEmail({ status }: { status?: string }) {
    const { t } = useTranslation();

    return (
        <>
            <Head title={t('Email verification')} />

            <div className="mb-6 flex size-12 items-center justify-center rounded-xl bg-navy-50 text-navy-700 ring-1 ring-navy-100 dark:bg-navy-950 dark:text-navy-200 dark:ring-navy-800">
                <MailCheck className="size-6" />
            </div>

            {status === 'verification-link-sent' && (
                <AuthStatus>
                    {t(
                        'A new verification link has been sent to your email address.',
                    )}
                </AuthStatus>
            )}

            <Form {...send.form()} className="grid gap-4">
                {({ processing }) => (
                    <Button
                        size="lg"
                        variant="secondary"
                        className="h-11 w-full"
                        disabled={processing}
                    >
                        {processing ? <Spinner /> : <RotateCw />}
                        {t('Resend verification email')}
                    </Button>
                )}
            </Form>

            <p className="mt-6 text-center text-sm text-muted-foreground">
                <RichText
                    text={t(
                        'Can’t find it? Check your spam folder, or <link>log out</link>',
                    )}
                    tags={{
                        link: (words) => (
                            <TextLink
                                href={logout()}
                                className="inline-flex items-center gap-1"
                            >
                                <LogOut className="size-3.5" />
                                {words}
                            </TextLink>
                        ),
                    }}
                />
            </p>
        </>
    );
}

VerifyEmail.layout = {
    title: msg('Check your inbox'),
    description: msg(
        'We emailed you a link to verify your address. Click it to finish setting up your account.',
    ),
};
