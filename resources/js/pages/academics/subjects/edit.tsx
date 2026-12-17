import SubjectForm from '@/components/academics/subject-form';
import PageHeader from '@/components/page-header';
import { useTranslation } from '@/hooks/use-translation';
import { msg } from '@/lib/i18n';
import { index, update } from '@/routes/academics/subjects';
import type { Subject } from '@/types';

export default function EditSubject({
    subject,
    types,
}: {
    subject: Subject;
    types: { value: string; label: string }[];
}) {
    const { t } = useTranslation();

    return (
        <div className="flex flex-1 flex-col gap-6 p-4 md:p-6">
            <PageHeader
                title={t('Edit {subject}', { subject: subject.name })}
            />
            <SubjectForm
                subject={subject}
                types={types}
                action={update.form(subject.id)}
                submitLabel={t('Save changes')}
            />
        </div>
    );
}

EditSubject.layout = {
    breadcrumbs: [{ title: msg('Subjects'), href: index() }],
};
