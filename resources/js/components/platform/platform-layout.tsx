import { Head, Link, router, usePage } from '@inertiajs/react';
import {
    Building2,
    KeyRound,
    Languages,
    LogOut,
    ShieldCheck,
} from 'lucide-react';
import type { ReactNode } from 'react';
import { LanguageMenu } from '@/components/locale/language-menu';
import { Button } from '@/components/ui/button';
import { useTranslation } from '@/hooks/use-translation';
import { logout } from '@/routes/central';
import { show as security } from '@/routes/central/security';
import { index as tenants } from '@/routes/central/tenants';
import { index as translations } from '@/routes/central/translations';

export type PlatformProps = {
    platform: {
        admin: { id: number; name: string; email: string } | null;
        centralDomain: string;
    };
};

/**
 * The platform console shell (central domain only): a slim header with the console
 * name, the signed-in platform admin and sign-out.
 */
export default function PlatformLayout({
    title,
    actions,
    children,
}: {
    title: string;
    actions?: ReactNode;
    children: ReactNode;
}) {
    const { t } = useTranslation();

    const { platform } = usePage<PlatformProps>().props;

    return (
        <div className="min-h-screen bg-gradient-to-b from-navy-50 to-background dark:from-navy-950 dark:to-background">
            <Head title={title} />
            <header className="border-b bg-navy-950 text-white">
                <div className="mx-auto flex max-w-6xl flex-wrap items-center gap-4 px-4 py-3">
                    <Link
                        href={tenants()}
                        className="flex items-center gap-2 font-semibold"
                    >
                        <span className="flex size-8 items-center justify-center rounded-lg bg-gold-400 text-navy-950">
                            <ShieldCheck className="size-5" aria-hidden />
                        </span>
                        {t('ACM SaaS · Platform console')}
                    </Link>
                    <nav className="flex items-center gap-1 text-sm">
                        <Link
                            href={tenants()}
                            className="flex items-center gap-1.5 rounded-lg px-3 py-1.5 text-white/80 hover:bg-white/10 hover:text-white"
                        >
                            <Building2 className="size-4" aria-hidden />{' '}
                            {t('Institutes')}
                        </Link>
                        <Link
                            href={translations()}
                            className="flex items-center gap-1.5 rounded-lg px-3 py-1.5 text-white/80 hover:bg-white/10 hover:text-white"
                        >
                            <Languages className="size-4" aria-hidden />{' '}
                            {t('Translations')}
                        </Link>
                        <Link
                            href={security()}
                            className="flex items-center gap-1.5 rounded-lg px-3 py-1.5 text-white/80 hover:bg-white/10 hover:text-white"
                        >
                            <KeyRound className="size-4" aria-hidden />{' '}
                            {t('Security')}
                        </Link>
                    </nav>
                    <LanguageMenu className="ms-auto hover:bg-white/10 hover:text-white" />
                    {platform.admin && (
                        <div className="flex items-center gap-3 text-sm">
                            <span className="hidden text-white/70 sm:inline">
                                {platform.admin.name}
                            </span>
                            <Button
                                size="sm"
                                variant="secondary"
                                onClick={() => router.post(logout.url())}
                            >
                                <LogOut aria-hidden /> {t('Sign out')}
                            </Button>
                        </div>
                    )}
                </div>
            </header>
            <main className="mx-auto flex max-w-6xl flex-col gap-6 px-4 py-8">
                <div className="flex flex-wrap items-end justify-between gap-3">
                    <h1 className="text-2xl font-semibold">{title}</h1>
                    {actions && <div className="flex gap-2">{actions}</div>}
                </div>
                {children}
            </main>
        </div>
    );
}
