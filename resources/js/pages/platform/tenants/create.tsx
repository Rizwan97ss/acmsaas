import { useForm } from '@inertiajs/react';
import type { FormEvent } from 'react';
import FormField from '@/components/form-field';
import PlatformLayout from '@/components/platform/platform-layout';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { NativeSelect } from '@/components/ui/native-select';
import { Spinner } from '@/components/ui/spinner';
import { useTranslation } from '@/hooks/use-translation';
import { store } from '@/routes/central/tenants';

/**
 * Set up a new institute: its own database, its subdomain, and the owner account that
 * signs in there first.
 */
export default function TenantCreate({
    centralDomain,
}: {
    centralDomain: string;
    reserved: string[];
}) {
    const { t } = useTranslation();

    const form = useForm({
        name: '',
        slug: '',
        branches_mode: 'single',
        contact_name: '',
        contact_email: '',
        owner_name: '',
        owner_email: '',
        owner_password: '',
        owner_password_confirmation: '',
    });

    const submit = (event: FormEvent): void => {
        event.preventDefault();
        form.post(store.url());
    };

    const suggestSlug = (name: string): string =>
        name
            .toLowerCase()
            .normalize('NFKD')
            .replace(/[^a-z0-9]+/g, '-')
            .replace(/^-+|-+$/g, '')
            .replace(/^[0-9-]+/, '')
            .slice(0, 30);

    return (
        <PlatformLayout title={t('New institute')}>
            <form
                onSubmit={submit}
                className="grid max-w-3xl gap-6 rounded-2xl border bg-card p-6 shadow-sm"
            >
                <fieldset className="grid gap-4 sm:grid-cols-2">
                    <legend className="mb-2 text-sm font-semibold">
                        {t('Institute')}
                    </legend>
                    <FormField
                        id="name"
                        label={t('Name')}
                        required
                        error={form.errors.name}
                        className="sm:col-span-2"
                    >
                        <Input
                            id="name"
                            value={form.data.name}
                            onChange={(event) => {
                                const name = event.target.value;
                                form.setData((data) => ({
                                    ...data,
                                    name,
                                    slug:
                                        data.slug === '' ||
                                        data.slug === suggestSlug(data.name)
                                            ? suggestSlug(name)
                                            : data.slug,
                                }));
                            }}
                            placeholder={t('e.g. Greenfield High School')}
                        />
                    </FormField>
                    <FormField
                        id="slug"
                        label={t('Address')}
                        required
                        error={form.errors.slug}
                        description={t(
                            'Lowercase letters, numbers and hyphens. It cannot be changed later.',
                        )}
                        className="sm:col-span-2"
                    >
                        <div className="flex items-center rounded-md border focus-within:ring-2 focus-within:ring-ring">
                            <Input
                                id="slug"
                                value={form.data.slug}
                                onChange={(event) =>
                                    form.setData(
                                        'slug',
                                        event.target.value.toLowerCase(),
                                    )
                                }
                                className="border-0 focus-visible:ring-0"
                                placeholder="greenfield"
                            />
                            <span className="pe-3 text-sm whitespace-nowrap text-muted-foreground">
                                .{centralDomain}
                            </span>
                        </div>
                    </FormField>
                    <FormField
                        id="branches_mode"
                        label={t('Campuses')}
                        error={form.errors.branches_mode}
                    >
                        <NativeSelect
                            id="branches_mode"
                            value={form.data.branches_mode}
                            onChange={(event) =>
                                form.setData(
                                    'branches_mode',
                                    event.target.value,
                                )
                            }
                        >
                            <option value="single">{t('One campus')}</option>
                            <option value="multi">
                                {t('Several branches')}
                            </option>
                        </NativeSelect>
                    </FormField>
                    <div />
                    <FormField
                        id="contact_name"
                        label={t('Contact person')}
                        error={form.errors.contact_name}
                    >
                        <Input
                            id="contact_name"
                            value={form.data.contact_name}
                            onChange={(event) =>
                                form.setData('contact_name', event.target.value)
                            }
                        />
                    </FormField>
                    <FormField
                        id="contact_email"
                        label={t('Contact email')}
                        error={form.errors.contact_email}
                    >
                        <Input
                            id="contact_email"
                            type="email"
                            value={form.data.contact_email}
                            onChange={(event) =>
                                form.setData(
                                    'contact_email',
                                    event.target.value,
                                )
                            }
                        />
                    </FormField>
                </fieldset>

                <fieldset className="grid gap-4 sm:grid-cols-2">
                    <legend className="mb-1 text-sm font-semibold">
                        {t('Owner account')}
                    </legend>
                    <p className="text-sm text-muted-foreground sm:col-span-2">
                        {t(
                            'The first user of the institute, with full rights there. This account exists only in the institute’s own database.',
                        )}
                    </p>
                    <FormField
                        id="owner_name"
                        label={t('Name')}
                        required
                        error={form.errors.owner_name}
                    >
                        <Input
                            id="owner_name"
                            value={form.data.owner_name}
                            onChange={(event) =>
                                form.setData('owner_name', event.target.value)
                            }
                        />
                    </FormField>
                    <FormField
                        id="owner_email"
                        label={t('Email')}
                        required
                        error={form.errors.owner_email}
                    >
                        <Input
                            id="owner_email"
                            type="email"
                            value={form.data.owner_email}
                            onChange={(event) =>
                                form.setData('owner_email', event.target.value)
                            }
                        />
                    </FormField>
                    <FormField
                        id="owner_password"
                        label={t('Password')}
                        required
                        error={form.errors.owner_password}
                        description={t(
                            'At least 12 characters with upper and lower case letters and a number.',
                        )}
                    >
                        <Input
                            id="owner_password"
                            type="password"
                            autoComplete="new-password"
                            value={form.data.owner_password}
                            onChange={(event) =>
                                form.setData(
                                    'owner_password',
                                    event.target.value,
                                )
                            }
                        />
                    </FormField>
                    <FormField
                        id="owner_password_confirmation"
                        label={t('Confirm password')}
                        required
                    >
                        <Input
                            id="owner_password_confirmation"
                            type="password"
                            autoComplete="new-password"
                            value={form.data.owner_password_confirmation}
                            onChange={(event) =>
                                form.setData(
                                    'owner_password_confirmation',
                                    event.target.value,
                                )
                            }
                        />
                    </FormField>
                </fieldset>

                <div className="flex items-center gap-3">
                    <Button type="submit" disabled={form.processing}>
                        {form.processing && <Spinner />}
                        {form.processing
                            ? t('Setting up the database…')
                            : t('Create institute')}
                    </Button>
                    <p className="text-sm text-muted-foreground">
                        {t(
                            'Creates a separate database, its tables and the owner account. Takes a few seconds.',
                        )}
                    </p>
                </div>
            </form>
        </PlatformLayout>
    );
}
