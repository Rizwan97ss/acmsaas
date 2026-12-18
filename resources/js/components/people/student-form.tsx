import { Form, Link } from '@inertiajs/react';
import FormField from '@/components/form-field';
import { Button } from '@/components/ui/button';
import {
    Card,
    CardContent,
    CardDescription,
    CardHeader,
    CardTitle,
} from '@/components/ui/card';
import { Input } from '@/components/ui/input';
import { NativeSelect } from '@/components/ui/native-select';
import { Textarea } from '@/components/ui/textarea';
import { useFormat } from '@/hooks/use-format';
import { useTranslation } from '@/hooks/use-translation';
import { index } from '@/routes/people/students';
import type { EnumOption, SectionOption, Student, YearOption } from '@/types';
import type { RouteFormDefinition } from '@/wayfinder';

export type StudentFormOptions = {
    years: YearOption[];
    sections: SectionOption[];
    statuses: EnumOption[];
    genders: EnumOption[];
    bloodGroups: string[];
};

type Props = StudentFormOptions & {
    student?: Student;
    action: RouteFormDefinition<'post'>;
    submitLabel: string;
};

export default function StudentForm({
    student,
    years,
    sections,
    statuses,
    genders,
    bloodGroups,
    action,
    submitLabel,
}: Props) {
    const { t } = useTranslation();

    const currentYear = years.find((year) => year.is_current) ?? years[0];
    const format = useFormat();
    const today = format.today();

    return (
        <Form
            {...action}
            options={{ preserveScroll: true }}
            className="space-y-6"
        >
            {({ errors, processing }) => (
                <>
                    <Card>
                        <CardHeader>
                            <CardTitle>{t('Student')}</CardTitle>
                        </CardHeader>
                        <CardContent className="grid gap-5 sm:grid-cols-2 lg:grid-cols-3">
                            <FormField
                                id="first_name"
                                label={t('First name')}
                                error={errors.first_name}
                                required
                            >
                                <Input
                                    id="first_name"
                                    name="first_name"
                                    defaultValue={student?.first_name}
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
                                    defaultValue={student?.last_name}
                                    required
                                    maxLength={100}
                                />
                            </FormField>
                            <FormField
                                id="admission_no"
                                label={t('Admission number')}
                                error={errors.admission_no}
                                description={
                                    student
                                        ? undefined
                                        : t('Leave empty to generate one.')
                                }
                            >
                                <Input
                                    id="admission_no"
                                    name="admission_no"
                                    defaultValue={student?.admission_no}
                                    maxLength={32}
                                    className="uppercase"
                                />
                            </FormField>
                            <FormField
                                id="gender"
                                label={t('Gender')}
                                error={errors.gender}
                                required
                            >
                                <NativeSelect
                                    id="gender"
                                    name="gender"
                                    defaultValue={student?.gender ?? ''}
                                    required
                                >
                                    <option value="" disabled>
                                        {t('Select…')}
                                    </option>
                                    {genders.map((gender) => (
                                        <option
                                            key={gender.value}
                                            value={gender.value}
                                        >
                                            {gender.label}
                                        </option>
                                    ))}
                                </NativeSelect>
                            </FormField>
                            <FormField
                                id="date_of_birth"
                                label={t('Date of birth')}
                                error={errors.date_of_birth}
                                required
                            >
                                <Input
                                    id="date_of_birth"
                                    name="date_of_birth"
                                    type="date"
                                    defaultValue={student?.date_of_birth}
                                    max={today}
                                    required
                                />
                            </FormField>
                            <FormField
                                id="admission_date"
                                label={t('Admission date')}
                                error={errors.admission_date}
                                required
                            >
                                <Input
                                    id="admission_date"
                                    name="admission_date"
                                    type="date"
                                    defaultValue={
                                        student?.admission_date ?? today
                                    }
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
                                    defaultValue={student?.email ?? ''}
                                />
                            </FormField>
                            <FormField
                                id="blood_group"
                                label={t('Blood group')}
                                error={errors.blood_group}
                            >
                                <NativeSelect
                                    id="blood_group"
                                    name="blood_group"
                                    defaultValue={student?.blood_group ?? ''}
                                >
                                    <option value="">{t('Unknown')}</option>
                                    {bloodGroups.map((group) => (
                                        <option key={group} value={group}>
                                            {group}
                                        </option>
                                    ))}
                                </NativeSelect>
                            </FormField>
                            {student && (
                                <FormField
                                    id="status"
                                    label={t('Status')}
                                    error={errors.status}
                                    required
                                >
                                    <NativeSelect
                                        id="status"
                                        name="status"
                                        defaultValue={student.status}
                                    >
                                        {statuses.map((status) => (
                                            <option
                                                key={status.value}
                                                value={status.value}
                                            >
                                                {status.label}
                                            </option>
                                        ))}
                                    </NativeSelect>
                                </FormField>
                            )}
                        </CardContent>
                    </Card>

                    <Card>
                        <CardHeader>
                            <CardTitle>{t('Confidential details')}</CardTitle>
                            <CardDescription>
                                {t(
                                    'Encrypted at rest and only shown to staff who can edit students.',
                                )}
                            </CardDescription>
                        </CardHeader>
                        <CardContent className="grid gap-5 sm:grid-cols-2">
                            <FormField
                                id="national_id"
                                label={t('National ID')}
                                error={errors.national_id}
                            >
                                <Input
                                    id="national_id"
                                    name="national_id"
                                    defaultValue={student?.national_id ?? ''}
                                    maxLength={32}
                                    autoComplete="off"
                                />
                            </FormField>
                            <FormField
                                id="address"
                                label={t('Address')}
                                error={errors.address}
                            >
                                <Input
                                    id="address"
                                    name="address"
                                    defaultValue={student?.address ?? ''}
                                    maxLength={500}
                                />
                            </FormField>
                            <FormField
                                id="medical_notes"
                                label={t('Medical notes')}
                                error={errors.medical_notes}
                                className="sm:col-span-2"
                                description={t(
                                    'Allergies, conditions and medication.',
                                )}
                            >
                                <Textarea
                                    id="medical_notes"
                                    name="medical_notes"
                                    defaultValue={student?.medical_notes ?? ''}
                                    rows={3}
                                    maxLength={2000}
                                />
                            </FormField>
                        </CardContent>
                    </Card>

                    {!student && currentYear && (
                        <Card>
                            <CardHeader>
                                <CardTitle>{t('Enrollment')}</CardTitle>
                                <CardDescription>
                                    {t(
                                        'Optionally place the student in a section now.',
                                    )}
                                </CardDescription>
                            </CardHeader>
                            <CardContent className="grid gap-5 sm:grid-cols-2">
                                <FormField
                                    id="enrollment_year"
                                    label={t('Academic year')}
                                    error={
                                        errors['enrollment.academic_year_id']
                                    }
                                >
                                    <NativeSelect
                                        id="enrollment_year"
                                        name="enrollment[academic_year_id]"
                                        defaultValue={currentYear.id}
                                    >
                                        {years.map((year) => (
                                            <option
                                                key={year.id}
                                                value={year.id}
                                            >
                                                {year.is_current
                                                    ? t('{year} (current)', {
                                                          year: year.name,
                                                      })
                                                    : `${year.name}`}
                                            </option>
                                        ))}
                                    </NativeSelect>
                                </FormField>
                                <FormField
                                    id="enrollment_section"
                                    label={t('Section')}
                                    error={errors['enrollment.section_id']}
                                >
                                    <NativeSelect
                                        id="enrollment_section"
                                        name="enrollment[section_id]"
                                        defaultValue=""
                                    >
                                        <option value="">
                                            {t('Do not enroll yet')}
                                        </option>
                                        {sections.map((section) => (
                                            <option
                                                key={section.id}
                                                value={section.id}
                                            >
                                                {section.name}
                                            </option>
                                        ))}
                                    </NativeSelect>
                                </FormField>
                            </CardContent>
                        </Card>
                    )}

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
