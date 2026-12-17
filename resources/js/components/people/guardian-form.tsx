import { Form, Link } from '@inertiajs/react';
import FormField from '@/components/form-field';
import { Button } from '@/components/ui/button';
import { Card, CardContent } from '@/components/ui/card';
import { Input } from '@/components/ui/input';
import { NativeSelect } from '@/components/ui/native-select';
import { Textarea } from '@/components/ui/textarea';
import { useTranslation } from '@/hooks/use-translation';
import { index } from '@/routes/people/guardians';
import type { Guardian } from '@/types';
import type { RouteFormDefinition } from '@/wayfinder';

type Props = {
    guardian?: Guardian;
    action: RouteFormDefinition<'post'>;
    submitLabel: string;
};

export default function GuardianForm({ guardian, action, submitLabel }: Props) {
    const { t, locale } = useTranslation();

    return (
        <Form
            {...action}
            options={{ preserveScroll: true }}
            className="max-w-3xl space-y-6"
        >
            {({ errors, processing }) => (
                <>
                    <Card>
                        <CardContent className="grid gap-5 sm:grid-cols-2">
                            <FormField
                                id="first_name"
                                label={t('First name')}
                                error={errors.first_name}
                                required
                            >
                                <Input
                                    id="first_name"
                                    name="first_name"
                                    defaultValue={guardian?.first_name}
                                    required
                                    maxLength={100}
                                />
                            </FormField>
                            <FormField
                                id="last_name"
                                label={t('Last name')}
                                error={errors.last_name}
                                required
                            >
                                <Input
                                    id="last_name"
                                    name="last_name"
                                    defaultValue={guardian?.last_name}
                                    required
                                    maxLength={100}
                                />
                            </FormField>
                            <FormField
                                id="phone"
                                label={t('Phone')}
                                error={errors.phone}
                                required
                                description={t(
                                    'Encrypted; searchable by exact number.',
                                )}
                            >
                                <Input
                                    id="phone"
                                    name="phone"
                                    type="tel"
                                    defaultValue={guardian?.phone ?? ''}
                                    required
                                />
                            </FormField>
                            <FormField
                                id="email"
                                label={t('Email')}
                                error={errors.email}
                                description={t('Needed for a portal account.')}
                            >
                                <Input
                                    id="email"
                                    name="email"
                                    type="email"
                                    defaultValue={guardian?.email ?? ''}
                                />
                            </FormField>
                            <FormField
                                id="occupation"
                                label={t('Occupation')}
                                error={errors.occupation}
                            >
                                <Input
                                    id="occupation"
                                    name="occupation"
                                    defaultValue={guardian?.occupation ?? ''}
                                />
                            </FormField>
                            <FormField
                                id="locale"
                                label={t('Language')}
                                error={errors.locale}
                                description={t(
                                    'For emails to this guardian. With a portal account, their own setting is used.',
                                )}
                            >
                                <NativeSelect
                                    id="locale"
                                    name="locale"
                                    defaultValue={guardian?.locale ?? ''}
                                >
                                    <option value="">
                                        {t("The school's language")}
                                    </option>
                                    {locale.available.map((option) => (
                                        <option
                                            key={option.code}
                                            value={option.code}
                                        >
                                            {option.native}
                                        </option>
                                    ))}
                                </NativeSelect>
                            </FormField>
                            <FormField
                                id="address"
                                label={t('Address')}
                                error={errors.address}
                                className="sm:col-span-2"
                            >
                                <Textarea
                                    id="address"
                                    name="address"
                                    defaultValue={guardian?.address ?? ''}
                                    rows={2}
                                />
                            </FormField>
                        </CardContent>
                    </Card>
                    <div className="flex gap-2">
                        <Button type="submit" disabled={processing}>
                            {submitLabel}
                        </Button>
                        <Button variant="ghost" asChild>
                            <Link href={index()}>{t('Cancel')}</Link>
                        </Button>
                    </div>
                </>
            )}
        </Form>
    );
}
