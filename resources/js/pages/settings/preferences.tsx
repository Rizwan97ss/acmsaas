import { Head } from '@inertiajs/react';
import Heading from '@/components/heading';
import SettingsForm from '@/components/settings/settings-form';
import { useTranslation } from '@/hooks/use-translation';
import { msg } from '@/lib/i18n';
import { edit, update } from '@/routes/preferences';
import type { SettingField } from '@/types';

type Props = {
    groups: {
        key: string;
        label: string;
        description: string | null;
        fields: SettingField[];
    }[];
};

export default function Preferences({ groups }: Props) {
    const { t } = useTranslation();

    return (
        <>
            <Head title={t('Preferences')} />
            <h1 className="sr-only">{t('Preferences')}</h1>

            {groups.map((group) => (
                <div key={group.key} className="space-y-6">
                    <Heading
                        variant="small"
                        title={group.label}
                        description={t(
                            "Personal overrides. Unticked fields follow your school's settings.",
                        )}
                    />
                    <SettingsForm
                        fields={group.fields}
                        submitUrl={update.url(group.key)}
                        allowInherit
                        inheritLabel={t('Use school setting')}
                    />
                </div>
            ))}
        </>
    );
}

Preferences.layout = {
    breadcrumbs: [{ title: msg('Preferences'), href: edit() }],
};
