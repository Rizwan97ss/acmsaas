import { Link } from '@inertiajs/react';
import { Pencil, FileUp, Plus } from 'lucide-react';
import ConfirmDelete from '@/components/confirm-delete';
import type { Column } from '@/components/data/data-table';
import { DataTable } from '@/components/data/data-table';
import Pagination from '@/components/data/pagination';
import SearchInput from '@/components/data/search-input';
import PageHeader from '@/components/page-header';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { NativeSelect } from '@/components/ui/native-select';
import { useTableFilters } from '@/hooks/use-table-filters';
import { useTranslation } from '@/hooks/use-translation';
import { msg } from '@/lib/i18n';
import { show as importPage } from '@/routes/imports';
import { create, destroy, edit, index } from '@/routes/people/staff';
import type { Employee, EnumOption, Paginated } from '@/types';

type Props = {
    employees: Paginated<Employee>;
    filters: { search?: string; kind?: string; status?: string };
    statuses: EnumOption[];
    teachingOnly: boolean;
    can: { create: boolean };
};

export default function StaffIndex({
    employees,
    filters,
    statuses,
    teachingOnly,
    can,
}: Props) {
    const { t } = useTranslation();

    const { values, update } = useTableFilters(index.url(), {
        search: filters.search ?? '',
        kind: filters.kind ?? '',
        status: filters.status ?? '',
    });

    const columns: Column<Employee>[] = [
        {
            key: 'name',
            header: t('Name'),
            cell: (employee) => (
                <div className="min-w-48">
                    <p className="font-medium">{employee.full_name}</p>
                    <p className="font-mono text-xs text-muted-foreground">
                        {employee.employee_no}
                    </p>
                </div>
            ),
        },
        {
            key: 'role',
            header: t('Role'),
            cell: (employee) => (
                <div>
                    <p>{employee.designation}</p>
                    <p className="text-xs text-muted-foreground">
                        {employee.department ?? '—'}
                    </p>
                </div>
            ),
        },
        {
            key: 'type',
            header: t('Type'),
            cell: (employee) => (
                <Badge variant="outline">
                    {employee.is_teaching ? t('Teaching') : t('Non-teaching')}
                </Badge>
            ),
        },
        {
            key: 'employment',
            header: t('Employment'),
            cell: (employee) => employee.employment_type_label,
        },
        {
            key: 'status',
            header: t('Status'),
            cell: (employee) => (
                <Badge
                    variant={
                        employee.status === 'active' ? 'secondary' : 'outline'
                    }
                >
                    {employee.status_label}
                </Badge>
            ),
        },
        {
            key: 'account',
            header: t('Account'),
            cell: (employee) =>
                employee.user ? (
                    <span className="text-xs">{employee.user.email}</span>
                ) : (
                    <span className="text-muted-foreground">—</span>
                ),
        },
        {
            key: 'actions',
            header: '',
            className: 'text-right',
            cell: (employee) => (
                <div className="flex justify-end gap-1">
                    {employee.can.update && (
                        <Button variant="ghost" size="sm" asChild>
                            <Link
                                href={edit(employee.id)}
                                aria-label={t('Edit {name}', {
                                    name: employee.full_name,
                                })}
                            >
                                <Pencil aria-hidden />
                            </Link>
                        </Button>
                    )}
                    {employee.can.delete && (
                        <ConfirmDelete
                            action={destroy(employee.id)}
                            label={t('Archive')}
                            title={t('Archive {name}?', {
                                name: employee.full_name,
                            })}
                            description={t(
                                'The record is kept for history but hidden from the directory.',
                            )}
                        />
                    )}
                </div>
            ),
        },
    ];

    return (
        <div className="flex flex-1 flex-col gap-6 p-4 md:p-6">
            <PageHeader
                title={teachingOnly ? t('Teachers') : t('Staff')}
                description={
                    teachingOnly
                        ? t('Teaching staff of the school.')
                        : t('Teaching and non-teaching staff.')
                }
                actions={
                    can.create && (
                        <>
                            <Button variant="outline" asChild>
                                <Link href={importPage('staff')}>
                                    <FileUp aria-hidden /> {t('Import')}
                                </Link>
                            </Button>
                            <Button asChild>
                                <Link href={create()}>
                                    <Plus aria-hidden /> {t('New staff member')}
                                </Link>
                            </Button>
                        </>
                    )
                }
            />
            <div className="flex flex-col gap-2 md:flex-row">
                <SearchInput
                    value={values.search}
                    onChange={(search) =>
                        update({ search }, { debounce: true })
                    }
                    placeholder={t('Name, number or designation')}
                />
                {!teachingOnly && (
                    <NativeSelect
                        aria-label={t('Filter by type')}
                        value={values.kind}
                        onChange={(e) => update({ kind: e.target.value })}
                        className="md:w-48"
                    >
                        <option value="">{t('All staff')}</option>
                        <option value="teaching">{t('Teaching')}</option>
                        <option value="non_teaching">
                            {t('Non-teaching')}
                        </option>
                    </NativeSelect>
                )}
                <NativeSelect
                    aria-label={t('Filter by status')}
                    value={values.status}
                    onChange={(e) => update({ status: e.target.value })}
                    className="md:w-44"
                >
                    <option value="">{t('Any status')}</option>
                    {statuses.map((status) => (
                        <option key={status.value} value={status.value}>
                            {status.label}
                        </option>
                    ))}
                </NativeSelect>
            </div>
            <DataTable
                caption={t('Staff')}
                rows={employees.data}
                columns={columns}
                rowKey={(employee) => employee.id}
                empty={t('No staff found.')}
            />
            <Pagination meta={employees.meta} />
        </div>
    );
}

StaffIndex.layout = {
    breadcrumbs: [{ title: msg('Staff'), href: index() }],
};
