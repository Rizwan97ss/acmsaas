import type { RoleFormOptions } from '@/components/admin/role-form';
import RoleForm from '@/components/admin/role-form';
import PageHeader from '@/components/page-header';
import { useTranslation } from '@/hooks/use-translation';
import { msg } from '@/lib/i18n';
import { create, index, store } from '@/routes/admin/roles';

export default function CreateRole(props: RoleFormOptions) {
    const { t } = useTranslation();

    return (
        <div className="flex flex-1 flex-col gap-6 p-4 md:p-6">
            <PageHeader
                title={t('New role')}
                description={t(
                    'Choose exactly what members of this role can see and do.',
                )}
            />
            <RoleForm
                {...props}
                method="post"
                submitUrl={store.url()}
                submitLabel={t('Create role')}
            />
        </div>
    );
}

CreateRole.layout = {
    breadcrumbs: [
        { title: msg('Roles & permissions'), href: index() },
        { title: msg('New role'), href: create() },
    ],
};
