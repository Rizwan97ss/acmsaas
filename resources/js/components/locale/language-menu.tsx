import { router } from '@inertiajs/react';
import { Languages } from 'lucide-react';
import { Button } from '@/components/ui/button';
import {
    DropdownMenu,
    DropdownMenuContent,
    DropdownMenuRadioGroup,
    DropdownMenuRadioItem,
    DropdownMenuSub,
    DropdownMenuSubContent,
    DropdownMenuSubTrigger,
    DropdownMenuTrigger,
} from '@/components/ui/dropdown-menu';
import { useTranslation } from '@/hooks/use-translation';
import { cn } from '@/lib/utils';
import { update } from '@/routes/locale';

function LanguageOptions() {
    const { t, locale } = useTranslation();

    // The platform console answers on the same path, so this works there too.
    const choose = (code: string): void =>
        router.put(
            update.url(),
            { locale: code },
            {
                preserveScroll: true,
                preserveState: true,
                // Pages fetched ahead of time are in the previous language.
                onSuccess: () => router.flushAll(),
            },
        );

    return (
        <DropdownMenuRadioGroup value={locale.current} onValueChange={choose}>
            {locale.available.map((option) => (
                <DropdownMenuRadioItem key={option.code} value={option.code}>
                    <span lang={option.code} dir={option.direction}>
                        {option.native}
                    </span>
                    {option.beta && (
                        <span className="ms-auto ps-3 text-xs text-muted-foreground">
                            {t('Beta')}
                        </span>
                    )}
                </DropdownMenuRadioItem>
            ))}
        </DropdownMenuRadioGroup>
    );
}

const useCurrentName = (): string => {
    const { locale } = useTranslation();

    return (
        locale.available.find((option) => option.code === locale.current)
            ?.native ?? locale.current
    );
};

/** The language button of pages without an account menu. */
export function LanguageMenu({ className }: { className?: string }) {
    const { t } = useTranslation();
    const current = useCurrentName();

    return (
        <DropdownMenu>
            <DropdownMenuTrigger asChild>
                <Button
                    variant="ghost"
                    size="sm"
                    className={cn('rounded-full', className)}
                    aria-label={t('Language: {language}', {
                        language: current,
                    })}
                >
                    <Languages aria-hidden />
                    <span>{current}</span>
                </Button>
            </DropdownMenuTrigger>
            <DropdownMenuContent
                align="end"
                className="max-h-80 min-w-52 overflow-y-auto"
            >
                <LanguageOptions />
            </DropdownMenuContent>
        </DropdownMenu>
    );
}

/** The same choice inside the account menu. */
export function LanguageSubmenu() {
    const { t } = useTranslation();

    return (
        <DropdownMenuSub>
            <DropdownMenuSubTrigger className="gap-2">
                <Languages className="me-2 size-4 text-muted-foreground" />
                {t('Language')}
            </DropdownMenuSubTrigger>
            <DropdownMenuSubContent className="max-h-80 min-w-52 overflow-y-auto">
                <LanguageOptions />
            </DropdownMenuSubContent>
        </DropdownMenuSub>
    );
}
