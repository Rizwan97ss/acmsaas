import PageHeader from '@/components/page-header';
import type { AdmissionFormOptions } from '@/components/people/admission-form';
import AdmissionForm from '@/components/people/admission-form';
import { useTranslation } from '@/hooks/use-translation';
import { msg } from '@/lib/i18n';
import { create, index, store } from '@/routes/people/admissions';

export default function CreateAdmission(props: AdmissionFormOptions) {
    const { t } = useTranslation();

    return (
        <div className="flex flex-1 flex-col gap-6 p-4 md:p-6">
            <PageHeader
                title={t('New application')}
                description={t('Record an admission enquiry for review.')}
            />
            <AdmissionForm
                {...props}
                action={store.form()}
                submitLabel={t('Record application')}
            />
        </div>
    );
}

CreateAdmission.layout = {
    breadcrumbs: [
        { title: msg('Admissions'), href: index() },
        { title: msg('New'), href: create() },
    ],
};
