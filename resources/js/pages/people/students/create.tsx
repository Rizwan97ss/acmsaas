import type { StudentFormOptions } from '@/components/people/student-form';
import StudentForm from '@/components/people/student-form';
import PageHeader from '@/components/page-header';
import { useTranslation } from '@/hooks/use-translation';
import { msg } from '@/lib/i18n';
import { create, index, store } from '@/routes/people/students';

export default function CreateStudent(props: StudentFormOptions) {
    const { t } = useTranslation();

    return (
        <div className="flex flex-1 flex-col gap-6 p-4 md:p-6">
            <PageHeader
                title={t('New student')}
                description={t(
                    "Add guardians and a portal account from the student's profile afterwards.",
                )}
            />
            <StudentForm
                {...props}
                action={store.form()}
                submitLabel={t('Create student')}
            />
        </div>
    );
}

CreateStudent.layout = {
    breadcrumbs: [
        { title: msg('Students'), href: index() },
        { title: msg('New'), href: create() },
    ],
};
