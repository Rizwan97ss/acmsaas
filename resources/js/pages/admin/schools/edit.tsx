import SchoolForm from '@/components/admin/school-form';
import PageHeader from '@/components/page-header';
import { useTranslation } from '@/hooks/use-translation';
import { msg } from '@/lib/i18n';
import { index, update } from '@/routes/admin/schools';
import type { Option, School } from '@/types';

export default function EditSchool({
    school,
    parents,
}: {
    school: School;
    parents: Option[];
}) {
    const { t } = useTranslation();

    return (
        <div className="flex flex-1 flex-col gap-6 p-4 md:p-6">
            <PageHeader
                title={t('Edit {school}', { school: school.name })}
                description={school.code}
            />
            <SchoolForm
                school={school}
                parents={parents}
                action={update.form(school.id)}
                submitLabel={t('Save changes')}
            />
        </div>
    );
}

EditSchool.layout = {
    breadcrumbs: [{ title: msg('Schools'), href: index() }],
};
