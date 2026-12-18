import { Link, router } from '@inertiajs/react';
import { BookText } from 'lucide-react';
import PageHeader from '@/components/page-header';
import StatCard from '@/components/stat-card';
import { Button } from '@/components/ui/button';
import {
    Card,
    CardContent,
    CardDescription,
    CardHeader,
    CardTitle,
} from '@/components/ui/card';
import { Input } from '@/components/ui/input';
import { useFormat } from '@/hooks/use-format';
import { useMoney } from '@/hooks/use-money';
import { useTranslation } from '@/hooks/use-translation';
import { msg } from '@/lib/i18n';
import { cn } from '@/lib/utils';
import { journal, overview } from '@/routes/finance/accounting';

type Balance = {
    code: string;
    name: string;
    type: string;
    debit: number;
    credit: number;
    balance: number;
};

type Props = {
    filters: { from: string; to: string };
    trialBalance: Balance[];
    income: Balance[];
    expenses: Balance[];
    totals: {
        income: number;
        expenses: number;
        net: number;
        receivable: number;
    };
    monthly: { month: string; income: number; expenses: number }[];
};

/**
 * Two series compared side by side per month: income (emerald) and expenses (rose),
 * each labelled in the legend and the accessible table.
 */
function MonthlyChart({ monthly }: { monthly: Props['monthly'] }) {
    const { t } = useTranslation();

    const money = useMoney();
    const format = useFormat();
    const max = Math.max(
        1,
        ...monthly.flatMap((month) => [month.income, month.expenses]),
    );
    const label = (month: string): string =>
        new Date(`${month}-01T12:00:00Z`).toLocaleDateString(format.locale, {
            month: 'short',
            timeZone: 'UTC',
        });

    return (
        <figure>
            <figcaption className="mb-3 flex gap-4 text-xs text-muted-foreground">
                <span className="flex items-center gap-1.5">
                    <span
                        className="size-2.5 rounded-sm bg-emerald-500"
                        aria-hidden
                    />{' '}
                    {t('Income')}
                </span>
                <span className="flex items-center gap-1.5">
                    <span
                        className="size-2.5 rounded-sm bg-rose-500"
                        aria-hidden
                    />{' '}
                    {t('Expenses')}
                </span>
            </figcaption>
            <div className="flex h-48 items-end gap-3 border-b" aria-hidden>
                {monthly.map((month) => (
                    <div
                        key={month.month}
                        className="group relative flex h-full flex-1 items-end justify-center gap-0.5"
                    >
                        <div
                            className="w-1/3 rounded-t-[4px] bg-gradient-to-t from-emerald-600 to-emerald-400"
                            style={{
                                height: `${(Math.max(0, month.income) / max) * 100}%`,
                            }}
                        />
                        <div
                            className="w-1/3 rounded-t-[4px] bg-gradient-to-t from-rose-600 to-rose-400"
                            style={{
                                height: `${(Math.max(0, month.expenses) / max) * 100}%`,
                            }}
                        />
                        <div className="pointer-events-none absolute -top-2 left-1/2 z-10 hidden -translate-x-1/2 -translate-y-full rounded-md border bg-popover px-2 py-1 text-xs whitespace-nowrap shadow-md group-hover:block">
                            <p className="font-medium">{label(month.month)}</p>
                            <p>
                                {t('Income {amount}', {
                                    amount: money.format(month.income),
                                })}
                            </p>
                            <p>
                                {t('Expenses {amount}', {
                                    amount: money.format(month.expenses),
                                })}
                            </p>
                        </div>
                    </div>
                ))}
            </div>
            <div
                className="mt-1.5 flex gap-3 text-center text-xs text-muted-foreground"
                aria-hidden
            >
                {monthly.map((month) => (
                    <span key={month.month} className="flex-1">
                        {label(month.month)}
                    </span>
                ))}
            </div>
            <table className="sr-only">
                <caption>{t('Income and expenses by month')}</caption>
                <tbody>
                    {monthly.map((month) => (
                        <tr key={month.month}>
                            <th scope="row">{month.month}</th>
                            <td>
                                {t('Income {amount}', {
                                    amount: money.format(month.income),
                                })}
                            </td>
                            <td>
                                {t('Expenses {amount}', {
                                    amount: money.format(month.expenses),
                                })}
                            </td>
                        </tr>
                    ))}
                </tbody>
            </table>
        </figure>
    );
}

export default function AccountingOverview({
    filters,
    trialBalance,
    income,
    expenses,
    totals,
    monthly,
}: Props) {
    const { t } = useTranslation();

    const money = useMoney();
    const visit = (changes: Partial<Props['filters']>): void =>
        router.get(
            overview.url(),
            { ...filters, ...changes },
            { preserveScroll: true, replace: true },
        );
    const debitTotal = trialBalance.reduce((sum, row) => sum + row.debit, 0);
    const creditTotal = trialBalance.reduce((sum, row) => sum + row.credit, 0);

    return (
        <div className="flex flex-1 flex-col gap-6 p-4 md:p-6">
            <PageHeader
                title={t('Accounting')}
                description={t(
                    'Figures come from the double-entry ledger posted by invoices, payments, expenses and payroll.',
                )}
                actions={
                    <Button variant="outline" asChild>
                        <Link href={journal()}>
                            <BookText aria-hidden /> {t('Journal')}
                        </Link>
                    </Button>
                }
            />
            <div className="flex flex-col gap-2 sm:flex-row">
                <Input
                    type="date"
                    aria-label={t('From|date')}
                    value={filters.from}
                    onChange={(e) =>
                        e.target.value && visit({ from: e.target.value })
                    }
                    className="sm:w-44"
                />
                <Input
                    type="date"
                    aria-label={t('To|date')}
                    value={filters.to}
                    onChange={(e) =>
                        e.target.value && visit({ to: e.target.value })
                    }
                    className="sm:w-44"
                />
            </div>
            <section
                aria-label={t('Summary')}
                className="grid gap-4 sm:grid-cols-2 xl:grid-cols-4"
            >
                <StatCard
                    label={t('Income')}
                    value={money.format(totals.income)}
                    tone="emerald"
                />
                <StatCard
                    label={t('Expenses')}
                    value={money.format(totals.expenses)}
                    tone="pink"
                />
                <StatCard
                    label={totals.net >= 0 ? t('Surplus') : t('Deficit')}
                    value={money.format(Math.abs(totals.net))}
                    tone={totals.net >= 0 ? 'sky' : 'orange'}
                />
                <StatCard
                    label={t('Fees outstanding')}
                    value={money.format(totals.receivable)}
                    tone="violet"
                />
            </section>
            <div className="grid gap-4 lg:grid-cols-5">
                <Card className="lg:col-span-3">
                    <CardHeader>
                        <CardTitle>{t('Last six months')}</CardTitle>
                    </CardHeader>
                    <CardContent>
                        <MonthlyChart monthly={monthly} />
                    </CardContent>
                </Card>
                <Card className="lg:col-span-2">
                    <CardHeader>
                        <CardTitle>{t('Income statement')}</CardTitle>
                        <CardDescription>
                            {t('For the selected period')}
                        </CardDescription>
                    </CardHeader>
                    <CardContent className="space-y-1 text-sm">
                        {[...income, ...expenses].map((row) => (
                            <div
                                key={row.code}
                                className="flex justify-between py-1"
                            >
                                <span>{row.name}</span>
                                <span
                                    className={cn(
                                        'tabular-nums',
                                        row.type === 'expense' &&
                                            'text-rose-700 dark:text-rose-400',
                                    )}
                                >
                                    {row.type === 'expense' ? '−' : ''}
                                    {money.format(row.balance)}
                                </span>
                            </div>
                        ))}
                        <div className="flex justify-between border-t pt-2 font-semibold">
                            <span>{t('Net')}</span>
                            <span className="tabular-nums">
                                {money.format(totals.net)}
                            </span>
                        </div>
                    </CardContent>
                </Card>
            </div>
            <Card>
                <CardHeader>
                    <CardTitle>{t('Trial balance')}</CardTitle>
                    <CardDescription>
                        {t(
                            'All postings up to {to}. Debits and credits always match.',
                            { to: filters.to },
                        )}
                    </CardDescription>
                </CardHeader>
                <CardContent className="overflow-x-auto">
                    <table className="w-full text-sm">
                        <caption className="sr-only">
                            {t('Trial balance')}
                        </caption>
                        <thead className="text-start text-xs text-muted-foreground uppercase">
                            <tr>
                                <th scope="col" className="py-2 font-medium">
                                    {t('Account')}
                                </th>
                                <th
                                    scope="col"
                                    className="py-2 text-end font-medium"
                                >
                                    {t('Debit')}
                                </th>
                                <th
                                    scope="col"
                                    className="py-2 text-end font-medium"
                                >
                                    {t('Credit')}
                                </th>
                                <th
                                    scope="col"
                                    className="py-2 text-end font-medium"
                                >
                                    {t('Balance')}
                                </th>
                            </tr>
                        </thead>
                        <tbody className="divide-y">
                            {trialBalance.map((row) => (
                                <tr key={row.code}>
                                    <td className="py-2">
                                        <span className="font-mono text-xs text-muted-foreground">
                                            {row.code}
                                        </span>{' '}
                                        {row.name}
                                    </td>
                                    <td className="py-2 text-end tabular-nums">
                                        {money.format(row.debit)}
                                    </td>
                                    <td className="py-2 text-end tabular-nums">
                                        {money.format(row.credit)}
                                    </td>
                                    <td className="py-2 text-end font-medium tabular-nums">
                                        {money.format(row.balance)}
                                    </td>
                                </tr>
                            ))}
                            <tr className="font-semibold">
                                <td className="py-2">{t('Total')}</td>
                                <td className="py-2 text-end tabular-nums">
                                    {money.format(debitTotal)}
                                </td>
                                <td className="py-2 text-end tabular-nums">
                                    {money.format(creditTotal)}
                                </td>
                                <td />
                            </tr>
                        </tbody>
                    </table>
                </CardContent>
            </Card>
        </div>
    );
}

AccountingOverview.layout = {
    breadcrumbs: [{ title: msg('Accounting'), href: overview() }],
};
