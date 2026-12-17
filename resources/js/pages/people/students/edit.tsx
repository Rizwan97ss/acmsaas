import type { StudentFormOptions } from '@/components/people/student-form';
import StudentForm from '@/components/people/student-form';
import PageHeader from '@/components/page-header';
import { useTranslation } from '@/hooks/use-translation';
import { msg } from '@/lib/i18n';
import { index, update } from '@/routes/people/students';
import type { Student } from '@/types';

export default function EditStudent({
    student,
    ...options
}: StudentFormOptions & { student: Student }) {
    const { t } = useTranslation();

    return (
        <div className="flex flex-1 flex-col gap-6 p-4 md:p-6">
            <PageHeader
                title={t('Edit {name}', { name: student.full_name })}
                description={student.admission_no}
            />
            <StudentForm
                {...options}
                student={student}
                action={update.form(student.id)}
                submitLabel={t('Save changes')}
            />
        </div>
    );
}

EditStudent.layout = {
    breadcrumbs: [{ title: msg('Students'), href: index() }],
};
