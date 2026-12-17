import type { UserFormOptions } from '@/components/admin/user-form';
import UserForm from '@/components/admin/user-form';
import PageHeader from '@/components/page-header';
import { useTranslation } from '@/hooks/use-translation';
import { msg } from '@/lib/i18n';
import { create, index, store } from '@/routes/admin/users';

export default function CreateUser(props: UserFormOptions) {
    const { t } = useTranslation();

    return (
        <div className="flex flex-1 flex-col gap-6 p-4 md:p-6">
            <PageHeader
                title={t('New user')}
                description={t('Create an account and assign its roles.')}
            />
            <UserForm
                {...props}
                method="post"
                submitUrl={store.url()}
                submitLabel={t('Create user')}
            />
        </div>
    );
}

CreateUser.layout = {
    breadcrumbs: [
        { title: msg('Users'), href: index() },
        { title: msg('New user'), href: create() },
    ],
};
