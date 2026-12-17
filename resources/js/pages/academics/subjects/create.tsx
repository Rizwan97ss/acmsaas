import SubjectForm from '@/components/academics/subject-form';
import PageHeader from '@/components/page-header';
import { useTranslation } from '@/hooks/use-translation';
import { msg } from '@/lib/i18n';
import { create, index, store } from '@/routes/academics/subjects';

export default function CreateSubject({
    types,
}: {
    types: { value: string; label: string }[];
}) {
    const { t } = useTranslation();

    return (
        <div className="flex flex-1 flex-col gap-6 p-4 md:p-6">
            <PageHeader title={t('New subject')} />
            <SubjectForm
                types={types}
                action={store.form()}
                submitLabel={t('Create subject')}
            />
        </div>
    );
}

CreateSubject.layout = {
    breadcrumbs: [
        { title: msg('Subjects'), href: index() },
        { title: msg('New'), href: create() },
    ],
};
