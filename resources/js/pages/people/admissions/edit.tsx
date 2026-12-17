import PageHeader from '@/components/page-header';
import type { AdmissionFormOptions } from '@/components/people/admission-form';
import AdmissionForm from '@/components/people/admission-form';
import { useTranslation } from '@/hooks/use-translation';
import { msg } from '@/lib/i18n';
import { index, update } from '@/routes/people/admissions';
import type { AdmissionApplication } from '@/types';

export default function EditAdmission({
    application,
    ...options
}: AdmissionFormOptions & { application: AdmissionApplication }) {
    const { t } = useTranslation();

    return (
        <div className="flex flex-1 flex-col gap-6 p-4 md:p-6">
            <PageHeader
                title={t('Edit {applicationNo}', {
                    applicationNo: application.application_no,
                })}
            />
            <AdmissionForm
                {...options}
                application={application}
                action={update.form(application.id)}
                submitLabel={t('Save changes')}
            />
        </div>
    );
}

EditAdmission.layout = {
    breadcrumbs: [{ title: msg('Admissions'), href: index() }],
};
