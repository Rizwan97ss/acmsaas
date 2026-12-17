import PageHeader from '@/components/page-header';
import type { EmployeeFormOptions } from '@/components/people/employee-form';
import EmployeeForm from '@/components/people/employee-form';
import { useTranslation } from '@/hooks/use-translation';
import { msg } from '@/lib/i18n';
import { create, index, store } from '@/routes/people/staff';

export default function CreateEmployee(props: EmployeeFormOptions) {
    const { t } = useTranslation();

    return (
        <div className="flex flex-1 flex-col gap-6 p-4 md:p-6">
            <PageHeader title={t('New staff member')} />
            <EmployeeForm
                {...props}
                action={store.form()}
                submitLabel={t('Add staff member')}
            />
        </div>
    );
}

CreateEmployee.layout = {
    breadcrumbs: [
        { title: msg('Staff'), href: index() },
        { title: msg('New'), href: create() },
    ],
};
