import type { RoleFormOptions } from '@/components/admin/role-form';
import RoleForm from '@/components/admin/role-form';
import PageHeader from '@/components/page-header';
import { useTranslation } from '@/hooks/use-translation';
import { msg } from '@/lib/i18n';
import { index, update } from '@/routes/admin/roles';
import type { Role } from '@/types';

type Props = RoleFormOptions & {
    role: Role & { permissions: string[] };
};

export default function EditRole({ role, ...options }: Props) {
    const { t } = useTranslation();

    return (
        <div className="flex flex-1 flex-col gap-6 p-4 md:p-6">
            <PageHeader
                title={t('Edit {role}', { role: role.name })}
                description={
                    role.is_system
                        ? t('System role — changes apply to every school.')
                        : role.school?.name
                }
            />
            <RoleForm
                {...options}
                method="put"
                submitUrl={update.url(role.id)}
                submitLabel={t('Save changes')}
                initial={{
                    name: role.name,
                    description: role.description ?? '',
                    parent_id: role.parent_id,
                    permissions: role.permissions,
                }}
            />
        </div>
    );
}

EditRole.layout = {
    breadcrumbs: [{ title: msg('Roles & permissions'), href: index() }],
};
