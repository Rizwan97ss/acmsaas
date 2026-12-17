import { Link } from '@inertiajs/react';
import { KeyRound, FileUp, Plus } from 'lucide-react';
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
import { create, index, show } from '@/routes/people/students';
import type { EnumOption, Paginated, SectionOption, Student } from '@/types';

type Props = {
    students: Paginated<Student>;
    filters: { search?: string; section_id?: number; status?: string };
    sections: SectionOption[];
    statuses: EnumOption[];
    can: { create: boolean };
};

export default function StudentsIndex({
    students,
    filters,
    sections,
    statuses,
    can,
}: Props) {
    const { t } = useTranslation();

    const { values, update } = useTableFilters(index.url(), {
        search: filters.search ?? '',
        section_id: filters.section_id ?? '',
        status: filters.status ?? '',
    });

    const columns: Column<Student>[] = [
        {
            key: 'name',
            header: t('Student'),
            cell: (student) => (
                <Link
                    href={show(student.id)}
                    className="block min-w-48 hover:underline"
                >
                    <span className="block font-medium">
                        {student.full_name}
                    </span>
                    <span className="block font-mono text-xs text-muted-foreground">
                        {student.admission_no}
                    </span>
                </Link>
            ),
        },
        {
            key: 'section',
            header: t('Class'),
            cell: (student) =>
                student.current_enrollment?.section ? (
                    <span>
                        {student.current_enrollment.section}
                        {student.current_enrollment.roll_number !== null && (
                            <span className="text-muted-foreground">
                                {' '}
                                · #{student.current_enrollment.roll_number}
                            </span>
                        )}
                    </span>
                ) : (
                    <span className="text-muted-foreground">
                        {t('Not enrolled')}
                    </span>
                ),
        },
        {
            key: 'gender',
            header: t('Gender'),
            cell: (student) => student.gender_label,
        },
        {
            key: 'status',
            header: t('Status'),
            cell: (student) => (
                <Badge
                    variant={
                        student.status === 'active' ? 'secondary' : 'outline'
                    }
                >
                    {student.status_label}
                </Badge>
            ),
        },
        {
            key: 'portal',
            header: t('Portal'),
            cell: (student) =>
                student.has_portal_account ? (
                    <KeyRound
                        className="size-4 text-emerald-600"
                        aria-label={t('Has a portal account')}
                    />
                ) : (
                    <span
                        className="text-muted-foreground"
                        aria-label={t('No portal account')}
                    >
                        —
                    </span>
                ),
        },
    ];

    return (
        <div className="flex flex-1 flex-col gap-6 p-4 md:p-6">
            <PageHeader
                title={t('Students')}
                description={t(
                    'Student records, their current class and portal access.',
                )}
                actions={
                    can.create && (
                        <>
                            <Button variant="outline" asChild>
                                <Link href={importPage('students')}>
                                    <FileUp aria-hidden /> {t('Import')}
                                </Link>
                            </Button>
                            <Button asChild>
                                <Link href={create()}>
                                    <Plus aria-hidden /> {t('New student')}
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
                    placeholder={t('Name, admission no. or exact national ID')}
                />
                <NativeSelect
                    aria-label={t('Filter by section')}
                    value={values.section_id}
                    onChange={(e) => update({ section_id: e.target.value })}
                    className="md:w-56"
                >
                    <option value="">{t('All sections')}</option>
                    {sections.map((section) => (
                        <option key={section.id} value={section.id}>
                            {section.name}
                        </option>
                    ))}
                </NativeSelect>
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
                caption={t('Students')}
                rows={students.data}
                columns={columns}
                rowKey={(student) => student.id}
                empty={t('No students match these filters.')}
            />
            <Pagination meta={students.meta} />
        </div>
    );
}

StudentsIndex.layout = {
    breadcrumbs: [{ title: msg('Students'), href: index() }],
};
