import { Link, router } from '@inertiajs/react';
import { Printer } from 'lucide-react';
import type { Column } from '@/components/data/data-table';
import { DataTable } from '@/components/data/data-table';
import Pagination from '@/components/data/pagination';
import PageHeader from '@/components/page-header';
import StatCard from '@/components/stat-card';
import type { StatTone } from '@/components/stat-card';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { useFormat } from '@/hooks/use-format';
import { useMoney } from '@/hooks/use-money';
import { useTranslation } from '@/hooks/use-translation';
import { msg } from '@/lib/i18n';
import { show as showInvoice } from '@/routes/finance/invoices';
import { index, receipt } from '@/routes/finance/payments';
import type { Paginated } from '@/types';

type Row = {
    id: number;
    receipt_no: string;
    invoice_id: number;
    invoice_number: string;
    student: string;
    amount: number;
    currency: string;
    method: string;
    paid_on: string;
    received_by: string | null;
};

type Props = {
    payments: Pick<Paginated<Row>, 'data' | 'meta'>;
    byMethod: { method: string; total: number; count: number }[];
    total: number;
    filters: { from: string; to: string };
};

const tones: StatTone[] = ['emerald', 'sky', 'violet', 'orange', 'pink'];

export default function PaymentsIndex({
    payments,
    byMethod,
    total,
    filters,
}: Props) {
    const { t } = useTranslation();

    const money = useMoney();
    const format = useFormat();
    const visit = (changes: Partial<Props['filters']>): void =>
        router.get(
            index.url(),
            { ...filters, ...changes },
            { preserveScroll: true, replace: true },
        );

    const columns: Column<Row>[] = [
        {
            key: 'receipt',
            header: t('Receipt'),
            cell: (row) => (
                <span className="font-mono text-xs">{row.receipt_no}</span>
            ),
        },
        {
            key: 'date',
            header: t('Date'),
            className: 'whitespace-nowrap',
            cell: (row) => format.date(`${row.paid_on}T12:00:00Z`),
        },
        { key: 'student', header: t('Student'), cell: (row) => row.student },
        {
            key: 'invoice',
            header: t('Invoice'),
            cell: (row) => (
                <Link
                    href={showInvoice(row.invoice_id)}
                    className="font-mono text-xs hover:underline"
                >
                    {row.invoice_number}
                </Link>
            ),
        },
        { key: 'method', header: t('Method'), cell: (row) => row.method },
        {
            key: 'amount',
            header: t('Amount'),
            className: 'text-right font-semibold tabular-nums',
            headerClassName: 'text-right',
            cell: (row) => money.format(row.amount, row.currency),
        },
        {
            key: 'print',
            header: '',
            className: 'text-right',
            cell: (row) => (
                <Button variant="ghost" size="sm" asChild>
                    <Link
                        href={receipt(row.id)}
                        aria-label={t('Print receipt {receiptNo}', {
                            receiptNo: row.receipt_no,
                        })}
                    >
                        <Printer aria-hidden />
                    </Link>
                </Button>
            ),
        },
    ];

    return (
        <div className="flex flex-1 flex-col gap-6 p-4 md:p-6">
            <PageHeader
                title={t('Payments')}
                description={t(
                    'Receipts collected in the period. Reversed payments are excluded.',
                )}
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
                aria-label={t('Collections')}
                className="grid gap-4 sm:grid-cols-2 xl:grid-cols-4"
            >
                <StatCard
                    label={t('Collected')}
                    value={money.format(total)}
                    hint={t(
                        '{total, plural, one {# receipt} other {# receipts}}',
                        { total: payments.meta.total },
                    )}
                    tone="emerald"
                />
                {byMethod.map((row, i) => (
                    <StatCard
                        key={row.method}
                        label={row.method}
                        value={money.format(row.total)}
                        hint={t(
                            '{count, plural, one {# receipt} other {# receipts}}',
                            { count: row.count },
                        )}
                        tone={tones[(i + 1) % tones.length]}
                    />
                ))}
            </section>
            <DataTable
                caption={t('Payments')}
                rows={payments.data}
                columns={columns}
                rowKey={(row) => row.id}
                empty={t('No payments in this period.')}
            />
            <Pagination meta={payments.meta} />
        </div>
    );
}

PaymentsIndex.layout = {
    breadcrumbs: [{ title: msg('Payments'), href: index() }],
};
