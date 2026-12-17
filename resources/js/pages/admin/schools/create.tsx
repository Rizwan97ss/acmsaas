import SchoolForm from '@/components/admin/school-form';
import PageHeader from '@/components/page-header';
import { useTranslation } from '@/hooks/use-translation';
import { msg } from '@/lib/i18n';
import { create, index, store } from '@/routes/admin/schools';
import type { Option } from '@/types';

export default function CreateSchool({ parents }: { parents: Option[] }) {
    const { t } = useTranslation();

    return (
        <div className="flex flex-1 flex-col gap-6 p-4 md:p-6">
            <PageHeader
                title={t('New school')}
                description={t('Add an independent school or a branch campus.')}
            />
            <SchoolForm
                parents={parents}
                action={store.form()}
                submitLabel={t('Create school')}
            />
        </div>
    );
}

CreateSchool.layout = {
    breadcrumbs: [
        { title: msg('Schools'), href: index() },
        { title: msg('New school'), href: create() },
    ],
};
