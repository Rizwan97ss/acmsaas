import { Link, router, useForm } from '@inertiajs/react';
import { BadgeCheck, Banknote, FileText, RefreshCw } from 'lucide-react';
import type { FormEvent } from 'react';
import PageHeader from '@/components/page-header';
import StatCard from '@/components/stat-card';
import { TonePill } from '@/components/status-badge';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { useMoney } from '@/hooks/use-money';
import { useTranslation } from '@/hooks/use-translation';
import { msg } from '@/lib/i18n';
import { payrollTones } from '@/lib/status-tones';
import { approve, index, pay, payslip, store } from '@/routes/hr/payroll';

type Props = {
    run: {
        id: number;
        period: string;
        status: string;
        status_label: string;
        total_gross: number;
        total_deductions: number;
        total_net: number;
        currency: string;
        paid_on: string | null;
    };
    payslips: {
        id: number;
        employee: string;
        employee_no: string;
        designation: string;
        gross: number;
        deductions: number;
        net: number;
        unpaid_leave_days: number;
    }[];
    can: { recalculate: boolean; approve: boolean; pay: boolean };
};

export default function PayrollRun({ run, payslips, can }: Props) {
    const { t } = useTranslation();

    const money = useMoney(run.currency);
    const payForm = useForm({ paid_on: new Date().toISOString().slice(0, 10) });
    const month = new Date(`${run.period}-01T12:00:00Z`).toLocaleDateString(
        undefined,
        { month: 'long', year: 'numeric' },
    );

    const markPaid = (event: FormEvent): void => {
        event.preventDefault();
        payForm.post(pay.url(run.id), { preserveScroll: true });
    };

    return (
        <div className="flex flex-1 flex-col gap-6 p-4 md:p-6">
            <PageHeader
                title={t('Payroll · {month}', { month })}
                description={
                    run.paid_on
                        ? t('Paid on {paidOn}', { paidOn: run.paid_on })
                        : t('Payslips become visible to staff once approved.')
                }
                actions={
                    <>
                        <TonePill tone={payrollTones[run.status] ?? 'neutral'}>
                            {run.status_label}
                        </TonePill>
                        {can.recalculate && (
                            <Button
                                variant="outline"
                                onClick={() =>
                                    router.post(store.url(), {
                                        period: run.period,
                                    })
                                }
                            >
                                <RefreshCw aria-hidden /> {t('Recalculate')}
                            </Button>
                        )}
                        {can.approve && (
                            <Button
                                onClick={() =>
                                    router.post(
                                        approve.url(run.id),
                                        {},
                                        { preserveScroll: true },
                                    )
                                }
                                className="bg-gradient-to-r from-sky-600 to-navy-600 text-white"
                            >
                                <BadgeCheck aria-hidden /> {t('Approve')}
                            </Button>
                        )}
                    </>
                }
            />
            <section
                aria-label={t('Totals')}
                className="grid gap-4 sm:grid-cols-3"
            >
                <StatCard
                    label={t('Gross pay')}
                    value={money.format(run.total_gross)}
                    tone="violet"
                />
                <StatCard
                    label={t('Deductions')}
                    value={money.format(run.total_deductions)}
                    tone="orange"
                />
                <StatCard
                    label={t('Net pay')}
                    value={money.format(run.total_net)}
                    hint={t('{count} staff', { count: payslips.length })}
                    tone="emerald"
                />
            </section>
            {can.pay && (
                <form
                    onSubmit={markPaid}
                    className="flex flex-col gap-2 rounded-2xl border bg-card p-4 shadow-sm sm:flex-row sm:items-center"
                >
                    <span className="text-sm font-medium">
                        {t('Salaries transferred on')}
                    </span>
                    <Input
                        type="date"
                        aria-label={t('Paid on')}
                        value={payForm.data.paid_on}
                        onChange={(e) =>
                            payForm.setData('paid_on', e.target.value)
                        }
                        className="sm:w-44"
                        required
                    />
                    <Button
                        type="submit"
                        disabled={payForm.processing}
                        className="bg-gradient-to-r from-emerald-600 to-teal-600 text-white"
                    >
                        <Banknote aria-hidden /> {t('Mark as paid')}
                    </Button>
                </form>
            )}
            <div className="overflow-x-auto rounded-2xl border bg-card shadow-sm">
                <table className="w-full min-w-[640px] text-sm">
                    <caption className="sr-only">{t('Payslips')}</caption>
                    <thead className="bg-gradient-to-r from-navy-50 to-crimson-50 text-left text-xs text-navy-950/70 uppercase dark:from-navy-500/10 dark:to-crimson-500/10 dark:text-navy-100/80">
                        <tr>
                            <th scope="col" className="px-4 py-3 font-medium">
                                {t('Employee')}
                            </th>
                            <th
                                scope="col"
                                className="px-4 py-3 text-right font-medium"
                            >
                                {t('Gross')}
                            </th>
                            <th
                                scope="col"
                                className="px-4 py-3 text-right font-medium"
                            >
                                {t('Deductions')}
                            </th>
                            <th
                                scope="col"
                                className="px-4 py-3 text-right font-medium"
                            >
                                {t('Net')}
                            </th>
                            <th scope="col" className="px-4 py-3" />
                        </tr>
                    </thead>
                    <tbody className="divide-y">
                        {payslips.map((slip) => (
                            <tr key={slip.id}>
                                <td className="px-4 py-2.5">
                                    <p className="font-medium">
                                        {slip.employee}
                                    </p>
                                    <p className="text-xs text-muted-foreground">
                                        {slip.unpaid_leave_days > 0
                                            ? t(
                                                  '{employeeNo} · {designation} · {unpaidLeaveDays, plural, one {# unpaid leave day} other {# unpaid leave days}}',
                                                  {
                                                      employeeNo:
                                                          slip.employee_no,
                                                      designation:
                                                          slip.designation,
                                                      unpaidLeaveDays:
                                                          slip.unpaid_leave_days,
                                                  },
                                              )
                                            : `${slip.employee_no} · ${slip.designation}`}
                                    </p>
                                </td>
                                <td className="px-4 py-2.5 text-right tabular-nums">
                                    {money.format(slip.gross)}
                                </td>
                                <td className="px-4 py-2.5 text-right text-rose-700 tabular-nums dark:text-rose-400">
                                    {money.format(slip.deductions)}
                                </td>
                                <td className="px-4 py-2.5 text-right font-semibold tabular-nums">
                                    {money.format(slip.net)}
                                </td>
                                <td className="px-4 py-2.5 text-right">
                                    <Button variant="ghost" size="sm" asChild>
                                        <Link
                                            href={payslip(slip.id)}
                                            aria-label={t(
                                                'Payslip for {employee}',
                                                { employee: slip.employee },
                                            )}
                                        >
                                            <FileText aria-hidden />
                                        </Link>
                                    </Button>
                                </td>
                            </tr>
                        ))}
                        {payslips.length === 0 && (
                            <tr>
                                <td
                                    colSpan={5}
                                    className="px-4 py-8 text-center text-muted-foreground"
                                >
                                    {t(
                                        'No active staff have a salary profile.',
                                    )}
                                </td>
                            </tr>
                        )}
                    </tbody>
                </table>
            </div>
        </div>
    );
}

PayrollRun.layout = {
    breadcrumbs: [{ title: msg('Payroll'), href: index() }],
};
