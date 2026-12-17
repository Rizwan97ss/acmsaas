import type { ClassFormOptions } from '@/components/academics/class-form';
import ClassForm from '@/components/academics/class-form';
import PageHeader from '@/components/page-header';
import { useTranslation } from '@/hooks/use-translation';
import { msg } from '@/lib/i18n';
import { create, index, store } from '@/routes/academics/classes';

export default function CreateClass(props: ClassFormOptions) {
    const { t } = useTranslation();

    return (
        <div className="flex flex-1 flex-col gap-6 p-4 md:p-6">
            <PageHeader
                title={t('New class')}
                description={t(
                    'Add a grade level with its sections and subjects.',
                )}
            />
            <ClassForm
                {...props}
                method="post"
                submitUrl={store.url()}
                submitLabel={t('Create class')}
            />
        </div>
    );
}

CreateClass.layout = {
    breadcrumbs: [
        { title: msg('Classes & sections'), href: index() },
        { title: msg('New'), href: create() },
    ],
};
