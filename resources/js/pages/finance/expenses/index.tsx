import { router, useForm } from '@inertiajs/react';
import { Check, Pencil, Plus, X } from 'lucide-react';
import type { FormEvent } from 'react';
import { useState } from 'react';
import Pagination from '@/components/data/pagination';
import FormField from '@/components/form-field';
import PageHeader from '@/components/page-header';
import StatCard from '@/components/stat-card';
import { TonePill } from '@/components/status-badge';
import { Button } from '@/components/ui/button';
import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogTitle,
} from '@/components/ui/dialog';
import { Input } from '@/components/ui/input';
import { NativeSelect } from '@/components/ui/native-select';
import { useFormat } from '@/hooks/use-format';
import { useMoney } from '@/hooks/use-money';
import { useTranslation } from '@/hooks/use-translation';
import { msg } from '@/lib/i18n';
import { store as storeCategory } from '@/routes/finance/expense-categories';
import { index, review, store, update } from '@/routes/finance/expenses';
import type { EnumOption, Option, Paginated } from '@/types';

type Expense = {
    id: number;
    number: string;
    payee: string;
    description: string;
    category: string;
    expense_category_id: number;
    amount: number;
    currency: string;
    spent_on: string;
    method: string;
    method_label: string;
    reference: string | null;
    status: string;
    status_label: string;
    submitted_by: string | null;
    reviewed_by: string | null;
    review_note: string | null;
    can: { review: boolean; update: boolean };
};

type Props = {
    expenses: Pick<Paginated<Expense>, 'data' | 'meta'>;
    totals: { approved: number; pending: number };
    categories: Option[];
    statuses: EnumOption[];
    methods: EnumOption[];
    filters: { status?: string; category_id?: number; month?: string };
    can: { create: boolean };
};

const statusTone = {
    approved: 'success',
    pending: 'warning',
    rejected: 'danger',
} as const;

function ExpenseDialog({
    expense,
    categories,
    methods,
    onClose,
}: {
    expense: Expense | null;
    categories: Option[];
    methods: EnumOption[];
    onClose: () => void;
}) {
    const { t } = useTranslation();

    const money = useMoney(expense?.currency);
    const format = useFormat();
    const form = useForm({
        expense_category_id:
            expense?.expense_category_id ?? categories[0]?.id ?? '',
        payee: expense?.payee ?? '',
        description: expense?.description ?? '',
        amount: expense ? money.toMajor(expense.amount) : '',
        spent_on: expense?.spent_on ?? format.today(),
        method: expense?.method ?? 'bank_transfer',
        reference: expense?.reference ?? '',
    });
    const [newCategory, setNewCategory] = useState('');

    const submit = (event: FormEvent): void => {
        event.preventDefault();
        const options = { preserveScroll: true, onSuccess: onClose };

        if (expense) {
            form.put(update.url(expense.id), options);
        } else {
            form.post(store.url(), options);
        }
    };

    return (
        <Dialog open onOpenChange={(open) => !open && onClose()}>
            <DialogContent className="sm:max-w-lg">
                <DialogTitle>
                    {expense ? t('Edit expense') : t('Submit expense')}
                </DialogTitle>
                <DialogDescription>
                    {t(
                        'Expenses reach the books once someone else approves them.',
                    )}
                </DialogDescription>
                <form onSubmit={submit} className="grid gap-4 sm:grid-cols-2">
                    <FormField
                        id="exp-payee"
                        label={t('Paid to')}
                        error={form.errors.payee}
                        required
                    >
                        <Input
                            id="exp-payee"
                            value={form.data.payee}
                            onChange={(e) =>
                                form.setData('payee', e.target.value)
                            }
                            required
                        />
                    </FormField>
                    <FormField
                        id="exp-category"
                        label={t('Category')}
                        error={form.errors.expense_category_id}
                        required
                    >
                        <NativeSelect
                            id="exp-category"
                            value={form.data.expense_category_id}
                            onChange={(e) =>
                                form.setData(
                                    'expense_category_id',
                                    Number(e.target.value),
                                )
                            }
                        >
                            {categories.map((category) => (
                                <option key={category.id} value={category.id}>
                                    {category.name}
                                </option>
                            ))}
                        </NativeSelect>
                    </FormField>
                    <FormField
                        id="exp-description"
                        label={t('Description')}
                        error={form.errors.description}
                        required
                        className="sm:col-span-2"
                    >
                        <Input
                            id="exp-description"
                            value={form.data.description}
                            onChange={(e) =>
                                form.setData('description', e.target.value)
                            }
                            required
                        />
                    </FormField>
                    <FormField
                        id="exp-amount"
                        label={t('Amount ({currency})', {
                            currency: money.currency,
                        })}
                        error={form.errors.amount}
                        required
                    >
                        <Input
                            id="exp-amount"
                            type="number"
                            min={0.01}
                            step={money.decimals ? '0.01' : '1'}
                            value={form.data.amount}
                            onChange={(e) =>
                                form.setData('amount', e.target.value)
                            }
                            required
                        />
                    </FormField>
                    <FormField
                        id="exp-date"
                        label={t('Date')}
                        error={form.errors.spent_on}
                        required
                    >
                        <Input
                            id="exp-date"
                            type="date"
                            value={form.data.spent_on}
                            onChange={(e) =>
                                form.setData('spent_on', e.target.value)
                            }
                            required
                        />
                    </FormField>
                    <FormField
                        id="exp-method"
                        label={t('Paid by')}
                        error={form.errors.method}
                        required
                    >
                        <NativeSelect
                            id="exp-method"
                            value={form.data.method}
                            onChange={(e) =>
                                form.setData('method', e.target.value)
                            }
                        >
                            {methods.map((method) => (
                                <option key={method.value} value={method.value}>
                                    {method.label}
                                </option>
                            ))}
                        </NativeSelect>
                    </FormField>
                    <FormField
                        id="exp-reference"
                        label={t('Reference')}
                        error={form.errors.reference}
                    >
                        <Input
                            id="exp-reference"
                            value={form.data.reference}
                            onChange={(e) =>
                                form.setData('reference', e.target.value)
                            }
                            placeholder={t('Bill or cheque no.')}
                        />
                    </FormField>
                    <div className="flex items-end gap-2 sm:col-span-2">
                        <Input
                            aria-label={t('New category')}
                            placeholder={t('New category…')}
                            value={newCategory}
                            onChange={(e) => setNewCategory(e.target.value)}
                        />
                        <Button
                            type="button"
                            variant="outline"
                            disabled={newCategory.trim() === ''}
                            onClick={() =>
                                router.post(
                                    storeCategory.url(),
                                    { name: newCategory },
                                    {
                                        preserveScroll: true,
                                        preserveState: true,
                                        onSuccess: () => setNewCategory(''),
                                    },
                                )
                            }
                        >
                            {t('Add category')}
                        </Button>
                    </div>
                    <div className="flex justify-end sm:col-span-2">
                        <Button type="submit" disabled={form.processing}>
                            {expense ? t('Save changes') : t('Submit expense')}
                        </Button>
                    </div>
                </form>
            </DialogContent>
        </Dialog>
    );
}

export default function ExpensesIndex({
    expenses,
    totals,
    categories,
    statuses,
    methods,
    filters,
    can,
}: Props) {
    const { t } = useTranslation();

    const money = useMoney();
    const format = useFormat();
    const [editing, setEditing] = useState<Expense | 'new' | null>(null);
    const visit = (changes: Partial<Props['filters']>): void =>
        router.get(
            index.url(),
            Object.fromEntries(
                Object.entries({ ...filters, ...changes }).filter(
                    ([, value]) => value !== '' && value !== undefined,
                ),
            ),
            { preserveScroll: true, replace: true },
        );

    const decide = (
        expense: Expense,
        decision: 'approved' | 'rejected',
    ): void => {
        const note =
            decision === 'rejected'
                ? window.prompt(t('Reason for rejecting (optional)'))
                : null;
        router.post(
            review.url(expense.id),
            { decision, note },
            { preserveScroll: true },
        );
    };

    return (
        <div className="flex flex-1 flex-col gap-6 p-4 md:p-6">
            <PageHeader
                title={t('Expenses')}
                description={t(
                    'Spending submitted for approval, and what has been approved.',
                )}
                actions={
                    can.create && (
                        <Button onClick={() => setEditing('new')}>
                            <Plus aria-hidden /> {t('Submit expense')}
                        </Button>
                    )
                }
            />
            <section
                aria-label={t('Totals')}
                className="grid gap-4 sm:grid-cols-2"
            >
                <StatCard
                    label={t('Approved')}
                    value={money.format(totals.approved)}
                    tone="pink"
                />
                <StatCard
                    label={t('Awaiting approval')}
                    value={money.format(totals.pending)}
                    tone="orange"
                />
            </section>
            <div className="flex flex-col gap-2 sm:flex-row">
                <NativeSelect
                    aria-label={t('Status')}
                    value={filters.status ?? ''}
                    onChange={(e) => visit({ status: e.target.value })}
                    className="sm:w-44"
                >
                    <option value="">{t('Any status')}</option>
                    {statuses.map((status) => (
                        <option key={status.value} value={status.value}>
                            {status.label}
                        </option>
                    ))}
                </NativeSelect>
                <NativeSelect
                    aria-label={t('Category')}
                    value={filters.category_id ?? ''}
                    onChange={(e) =>
                        visit({
                            category_id:
                                e.target.value === ''
                                    ? undefined
                                    : Number(e.target.value),
                        })
                    }
                    className="sm:w-52"
                >
                    <option value="">{t('All categories')}</option>
                    {categories.map((category) => (
                        <option key={category.id} value={category.id}>
                            {category.name}
                        </option>
                    ))}
                </NativeSelect>
                <Input
                    type="month"
                    aria-label={t('Month')}
                    value={filters.month ?? ''}
                    onChange={(e) => visit({ month: e.target.value })}
                    className="sm:w-44"
                />
            </div>
            <ul className="divide-y overflow-hidden rounded-2xl border bg-card shadow-sm">
                {expenses.data.map((expense) => (
                    <li
                        key={expense.id}
                        className="flex flex-col gap-3 p-4 sm:flex-row sm:items-center"
                    >
                        <div className="min-w-0 flex-1">
                            <p className="font-medium">
                                {expense.payee}{' '}
                                <span className="text-sm font-normal text-muted-foreground">
                                    · {expense.category}
                                </span>
                            </p>
                            <p className="text-sm text-muted-foreground">
                                {expense.description}
                            </p>
                            <p className="text-xs text-muted-foreground">
                                {[
                                    expense.number,
                                    format.date(
                                        `${expense.spent_on}T12:00:00Z`,
                                    ),
                                    expense.method_label,
                                    expense.submitted_by &&
                                        t('by {name}', {
                                            name: expense.submitted_by,
                                        }),
                                    expense.review_note &&
                                        `“${expense.review_note}”`,
                                ]
                                    .filter(Boolean)
                                    .join(' · ')}
                            </p>
                        </div>
                        <p className="text-lg font-bold tabular-nums">
                            {money.format(expense.amount, expense.currency)}
                        </p>
                        <TonePill
                            tone={
                                statusTone[
                                    expense.status as keyof typeof statusTone
                                ] ?? 'neutral'
                            }
                        >
                            {expense.status_label}
                        </TonePill>
                        <div className="flex gap-1">
                            {expense.can.update && (
                                <Button
                                    variant="ghost"
                                    size="icon"
                                    aria-label={t('Edit')}
                                    onClick={() => setEditing(expense)}
                                >
                                    <Pencil aria-hidden />
                                </Button>
                            )}
                            {expense.can.review && (
                                <>
                                    <Button
                                        size="sm"
                                        className="bg-emerald-600 text-white hover:bg-emerald-700"
                                        onClick={() =>
                                            decide(expense, 'approved')
                                        }
                                    >
                                        <Check aria-hidden /> {t('Approve')}
                                    </Button>
                                    <Button
                                        size="sm"
                                        variant="outline"
                                        onClick={() =>
                                            decide(expense, 'rejected')
                                        }
                                    >
                                        <X aria-hidden /> {t('Reject')}
                                    </Button>
                                </>
                            )}
                        </div>
                    </li>
                ))}
                {expenses.data.length === 0 && (
                    <li className="p-8 text-center text-sm text-muted-foreground">
                        {t('No expenses found.')}
                    </li>
                )}
            </ul>
            <Pagination meta={expenses.meta} />
            {editing && (
                <ExpenseDialog
                    key={editing === 'new' ? 'new' : editing.id}
                    expense={editing === 'new' ? null : editing}
                    categories={categories}
                    methods={methods}
                    onClose={() => setEditing(null)}
                />
            )}
        </div>
    );
}

ExpensesIndex.layout = {
    breadcrumbs: [{ title: msg('Expenses'), href: index() }],
};
