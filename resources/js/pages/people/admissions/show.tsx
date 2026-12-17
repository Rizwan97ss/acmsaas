import { Link, useForm } from '@inertiajs/react';
import { Pencil } from 'lucide-react';
import type { FormEvent } from 'react';
import FormField from '@/components/form-field';
import PageHeader from '@/components/page-header';
import AdmissionStatusBadge from '@/components/people/admission-status-badge';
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
import { msg } from '@/lib/i18n';
import { decision, edit, enroll, index } from '@/routes/people/admissions';
import { show as showStudent } from '@/routes/people/students';
import type { AdmissionApplication } from '@/types';

type SectionChoice = {
    id: number;
    name: string;
    capacity: number | null;
    enrolled: number;
};

function Detail({
    label,
    children,
}: {
    label: string;
    children: React.ReactNode;
}) {
    return (
        <div className="space-y-0.5">
            <dt className="text-xs text-muted-foreground">{label}</dt>
            <dd className="text-sm">{children ?? '—'}</dd>
        </div>
    );
}

function DecisionForm({ application }: { application: AdmissionApplication }) {
    const { t } = useTranslation();

    const form = useForm({ decision: '', notes: '' });

    const decide =
        (value: 'approved' | 'rejected') =>
        (event: FormEvent): void => {
            event.preventDefault();
            form.transform((data) => ({ ...data, decision: value }));
            form.post(decision.url(application.id), { preserveScroll: true });
        };

    return (
        <form className="space-y-3" onSubmit={decide('approved')}>
            <FormField
                id="decision-notes"
                label={t('Notes')}
                error={form.errors.notes}
                description={t('Visible to staff; explain a rejection here.')}
            >
                <Textarea
                    id="decision-notes"
                    value={form.data.notes}
                    onChange={(e) => form.setData('notes', e.target.value)}
                    rows={3}
                />
            </FormField>
            <div className="flex gap-2">
                <Button type="submit" disabled={form.processing}>
                    {t('Approve')}
                </Button>
                <Button
                    type="button"
                    variant="outline"
                    disabled={form.processing}
                    onClick={decide('rejected')}
                >
                    {t('Reject')}
                </Button>
            </div>
        </form>
    );
}

function EnrollForm({
    application,
    sections,
}: {
    application: AdmissionApplication;
    sections: SectionChoice[];
}) {
    const { t } = useTranslation();

    const firstOpen = sections.find(
        (section) =>
            section.capacity === null || section.enrolled < section.capacity,
    );
    const form = useForm({
        section_id: firstOpen?.id ?? sections[0]?.id ?? '',
        admission_no: '',
    });
    const statusError = (form.errors as Record<string, string | undefined>)
        .status;

    const submit = (event: FormEvent): void => {
        event.preventDefault();
        form.post(enroll.url(application.id), { preserveScroll: true });
    };

    if (sections.length === 0) {
        return (
            <p className="text-sm text-muted-foreground">
                {t('This class has no sections yet.')}
            </p>
        );
    }

    return (
        <form className="space-y-3" onSubmit={submit}>
            <FormField
                id="enroll-section"
                label={t('Section')}
                error={form.errors.section_id}
                required
            >
                <NativeSelect
                    id="enroll-section"
                    value={form.data.section_id}
                    onChange={(e) =>
                        form.setData('section_id', Number(e.target.value))
                    }
                >
                    {sections.map((section) => {
                        const full =
                            section.capacity !== null &&
                            section.enrolled >= section.capacity;

                        return (
                            <option
                                key={section.id}
                                value={section.id}
                                disabled={full}
                            >
                                {section.capacity !== null
                                    ? full
                                        ? t(
                                              '{section} — {enrolled}/{capacity} enrolled (full)',
                                              {
                                                  section: section.name,
                                                  enrolled: section.enrolled,
                                                  capacity: section.capacity,
                                              },
                                          )
                                        : t(
                                              '{section} — {enrolled}/{capacity} enrolled',
                                              {
                                                  section: section.name,
                                                  enrolled: section.enrolled,
                                                  capacity: section.capacity,
                                              },
                                          )
                                    : full
                                      ? t(
                                            '{section} — {enrolled} enrolled (full)',
                                            {
                                                section: section.name,
                                                enrolled: section.enrolled,
                                            },
                                        )
                                      : t('{section} — {enrolled} enrolled', {
                                            section: section.name,
                                            enrolled: section.enrolled,
                                        })}
                            </option>
                        );
                    })}
                </NativeSelect>
            </FormField>
            <FormField
                id="enroll-admission-no"
                label={t('Admission number')}
                error={form.errors.admission_no}
                description={t('Leave empty to generate one.')}
            >
                <Input
                    id="enroll-admission-no"
                    value={form.data.admission_no}
                    onChange={(e) =>
                        form.setData('admission_no', e.target.value)
                    }
                    className="uppercase"
                />
            </FormField>
            {statusError && (
                <p className="text-sm text-destructive">{statusError}</p>
            )}
            <Button type="submit" disabled={form.processing}>
                {t('Enroll student')}
            </Button>
        </form>
    );
}

export default function ShowAdmission({
    application,
    sections,
}: {
    application: AdmissionApplication;
    sections: SectionChoice[];
}) {
    const { t } = useTranslation();

    const format = useFormat();

    return (
        <div className="flex flex-1 flex-col gap-6 p-4 md:p-6">
            <PageHeader
                title={application.full_name}
                description={`${application.application_no} · ${application.school_class} · ${application.academic_year}`}
                actions={
                    application.can.update && (
                        <Button variant="outline" asChild>
                            <Link href={edit(application.id)}>
                                <Pencil aria-hidden /> {t('Edit')}
                            </Link>
                        </Button>
                    )
                }
            />
            <div className="grid gap-4 lg:grid-cols-3">
                <Card className="lg:col-span-2">
                    <CardHeader className="flex flex-row items-center justify-between">
                        <CardTitle>{t('Application')}</CardTitle>
                        <AdmissionStatusBadge
                            status={application.status}
                            label={application.status_label}
                        />
                    </CardHeader>
                    <CardContent>
                        <dl className="grid gap-4 sm:grid-cols-3">
                            <Detail label={t('Gender')}>
                                {application.gender_label}
                            </Detail>
                            <Detail label={t('Date of birth')}>
                                {format.date(
                                    `${application.date_of_birth}T12:00:00Z`,
                                )}
                            </Detail>
                            <Detail label={t('Previous school')}>
                                {application.previous_school}
                            </Detail>
                            <Detail label={t('Guardian')}>
                                {application.guardian_name} (
                                {application.guardian_relationship_label})
                            </Detail>
                            <Detail label={t('Phone')}>
                                {application.guardian_phone}
                            </Detail>
                            <Detail label={t('Email')}>
                                {application.guardian_email}
                            </Detail>
                            <div className="sm:col-span-3">
                                <Detail label={t('Notes')}>
                                    {application.notes}
                                </Detail>
                            </div>
                            <Detail label={t('Received')}>
                                {format.dateTime(application.created_at)}
                            </Detail>
                            {application.reviewer && (
                                <Detail label={t('Reviewed')}>
                                    {application.reviewer.name},{' '}
                                    {format.dateTime(application.reviewed_at)}
                                </Detail>
                            )}
                            {application.decision_notes && (
                                <Detail label={t('Decision notes')}>
                                    {application.decision_notes}
                                </Detail>
                            )}
                        </dl>
                    </CardContent>
                </Card>

                <Card className="h-fit">
                    <CardHeader>
                        <CardTitle>{t('Next step')}</CardTitle>
                        <CardDescription>
                            {
                                {
                                    pending: t(
                                        'Approve or reject the application.',
                                    ),
                                    approved: t(
                                        'Place the applicant in a section to create the student record.',
                                    ),
                                    rejected: t(
                                        'This application was rejected.',
                                    ),
                                    enrolled: t(
                                        'The applicant is now a student.',
                                    ),
                                }[application.status]
                            }
                        </CardDescription>
                    </CardHeader>
                    <CardContent>
                        {application.can.decide && (
                            <DecisionForm application={application} />
                        )}
                        {application.can.enroll && (
                            <EnrollForm
                                application={application}
                                sections={sections}
                            />
                        )}
                        {application.status === 'enrolled' &&
                            application.student_id && (
                                <Button variant="outline" asChild>
                                    <Link
                                        href={showStudent(
                                            application.student_id,
                                        )}
                                    >
                                        {t('Open student record')}
                                    </Link>
                                </Button>
                            )}
                        {application.status === 'pending' &&
                            !application.can.decide && (
                                <p className="text-sm text-muted-foreground">
                                    {t(
                                        'Awaiting review by someone with approval rights.',
                                    )}
                                </p>
                            )}
                    </CardContent>
                </Card>
            </div>
        </div>
    );
}

ShowAdmission.layout = {
    breadcrumbs: [{ title: msg('Admissions'), href: index() }],
};
