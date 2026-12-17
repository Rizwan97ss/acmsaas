import AcademicYearForm from '@/components/academics/academic-year-form';
import PageHeader from '@/components/page-header';
import { useTranslation } from '@/hooks/use-translation';
import { msg } from '@/lib/i18n';
import { create, index, store } from '@/routes/academics/academic-years';

export default function CreateAcademicYear() {
    const { t } = useTranslation();

    return (
        <div className="flex flex-1 flex-col gap-6 p-4 md:p-6">
            <PageHeader
                title={t('New academic year')}
                description={t('Define the year and its terms.')}
            />
            <AcademicYearForm
                method="post"
                submitUrl={store.url()}
                submitLabel={t('Create year')}
            />
        </div>
    );
}

CreateAcademicYear.layout = {
    breadcrumbs: [
        { title: msg('Academic years'), href: index() },
        { title: msg('New'), href: create() },
    ],
};
