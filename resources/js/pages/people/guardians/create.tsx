import PageHeader from '@/components/page-header';
import GuardianForm from '@/components/people/guardian-form';
import { useTranslation } from '@/hooks/use-translation';
import { msg } from '@/lib/i18n';
import { create, index, store } from '@/routes/people/guardians';

export default function CreateGuardian() {
    const { t } = useTranslation();

    return (
        <div className="flex flex-1 flex-col gap-6 p-4 md:p-6">
            <PageHeader
                title={t('New guardian')}
                description={t(
                    "Link the guardian to students from each student's profile.",
                )}
            />
            <GuardianForm
                action={store.form()}
                submitLabel={t('Create guardian')}
            />
        </div>
    );
}

CreateGuardian.layout = {
    breadcrumbs: [
        { title: msg('Guardians'), href: index() },
        { title: msg('New'), href: create() },
    ],
};
