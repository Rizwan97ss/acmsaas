import { Link } from '@inertiajs/react';
import { FileUp, Plus } from 'lucide-react';
import type { Column } from '@/components/data/data-table';
import { DataTable } from '@/components/data/data-table';
import Pagination from '@/components/data/pagination';
import SearchInput from '@/components/data/search-input';
import PageHeader from '@/components/page-header';
import AdmissionStatusBadge from '@/components/people/admission-status-badge';
import { Button } from '@/components/ui/button';
import { useFormat } from '@/hooks/use-format';
import { useTableFilters } from '@/hooks/use-table-filters';
import { useTranslation } from '@/hooks/use-translation';
import { msg } from '@/lib/i18n';
import { cn } from '@/lib/utils';
import { show as importPage } from '@/routes/imports';
import { create, index, show } from '@/routes/people/admissions';
import type { AdmissionApplication, EnumOption, Paginated } from '@/types';

type Props = {
    applications: Paginated<AdmissionApplication>;
    filters: { search?: string; status?: string };
    statuses: EnumOption[];
    counts: Record<string, number>;
    can: { create: boolean };
};

export default function AdmissionsIndex({
    applications,
    filters,
    statuses,
    counts,
    can,
}: Props) {
    const { t } = useTranslation();

    const format = useFormat();
    const { values, update } = useTableFilters(index.url(), {
        search: filters.search ?? '',
        status: filters.status ?? '',
    });

    const columns: Column<AdmissionApplication>[] = [
        {
            key: 'applicant',
            header: t('Applicant'),
            cell: (application) => (
                <Link
                    href={show(application.id)}
                    className="block min-w-48 hover:underline"
                >
                    <span className="block font-medium">
                        {application.full_name}
                    </span>
                    <span className="block font-mono text-xs text-muted-foreground">
                        {application.application_no}
                    </span>
                </Link>
            ),
        },
        {
            key: 'class',
            header: t('Class'),
            cell: (application) => (
                <span>
                    {application.school_class}{' '}
                    <span className="text-muted-foreground">
                        · {application.academic_year}
                    </span>
                </span>
            ),
        },
        {
            key: 'guardian',
            header: t('Guardian'),
            cell: (application) => application.guardian_name,
        },
        {
            key: 'received',
            header: t('Received'),
            className: 'whitespace-nowrap',
            cell: (application) => format.date(application.created_at),
        },
        {
            key: 'status',
            header: t('Status'),
            cell: (application) => (
                <AdmissionStatusBadge
                    status={application.status}
                    label={application.status_label}
                />
            ),
        },
    ];

    const tabs = [{ value: '', label: t('All') }, ...statuses];

    return (
        <div className="flex flex-1 flex-col gap-6 p-4 md:p-6">
            <PageHeader
                title={t('Admissions')}
                description={t(
                    'Applications move from pending to approved or rejected, then approved applicants are enrolled.',
                )}
                actions={
                    can.create && (
                        <>
                            <Button variant="outline" asChild>
                                <Link href={importPage('admissions')}>
                                    <FileUp aria-hidden /> {t('Import')}
                                </Link>
                            </Button>
                            <Button asChild>
                                <Link href={create()}>
                                    <Plus aria-hidden /> {t('New application')}
                                </Link>
                            </Button>
                        </>
                    )
                }
            />
            <div className="flex flex-col gap-3 md:flex-row md:items-center md:justify-between">
                <nav
                    aria-label={t('Filter by status')}
                    className="flex gap-1 overflow-x-auto"
                >
                    {tabs.map((tab) => {
                        const total =
                            tab.value === ''
                                ? Object.values(counts).reduce(
                                      (sum, count) => sum + Number(count),
                                      0,
                                  )
                                : Number(counts[tab.value] ?? 0);
                        const active = values.status === tab.value;

                        return (
                            <button
                                key={tab.value}
                                type="button"
                                aria-pressed={active}
                                onClick={() => update({ status: tab.value })}
                                className={cn(
                                    'rounded-md px-3 py-1.5 text-sm whitespace-nowrap hover:bg-muted',
                                    active && 'bg-muted font-medium',
                                )}
                            >
                                {tab.label}{' '}
                                <span className="text-muted-foreground tabular-nums">
                                    {total}
                                </span>
                            </button>
                        );
                    })}
                </nav>
                <SearchInput
                    value={values.search}
                    onChange={(search) =>
                        update({ search }, { debounce: true })
                    }
                    placeholder={t('Name, number or guardian')}
                />
            </div>
            <DataTable
                caption={t('Admission applications')}
                rows={applications.data}
                columns={columns}
                rowKey={(application) => application.id}
                empty={t('No applications.')}
            />
            <Pagination meta={applications.meta} />
        </div>
    );
}

AdmissionsIndex.layout = {
    breadcrumbs: [{ title: msg('Admissions'), href: index() }],
};
