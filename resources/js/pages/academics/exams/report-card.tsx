import { Head, usePage } from '@inertiajs/react';
import { Printer } from 'lucide-react';
import AppLogoIcon from '@/components/app-logo-icon';
import { TonePill } from '@/components/status-badge';
import { Button } from '@/components/ui/button';
import { useFormat } from '@/hooks/use-format';
import { useTranslation } from '@/hooks/use-translation';
import type { ExamResultRow, ResultPaper } from '@/types';

type Props = {
    exam: {
        id: number;
        name: string;
        academic_year: string;
        term: string | null;
        published: boolean;
    };
    student: {
        id: number;
        name: string;
        admission_no: string;
        date_of_birth: string;
    };
    result:
        | (ExamResultRow & {
              section: string;
              class_size: number;
              papers: ResultPaper[];
          })
        | null;
    attendance: {
        present: number;
        absent: number;
        late: number;
        excused: number;
        total: number;
        percentage: number | null;
    };
    bands: { grade: string; min_percentage: number; remark: string | null }[];
};

/**
 * A printable report card. Print styles hide the app chrome so only the card prints.
 */
export default function ReportCard({
    exam,
    student,
    result,
    attendance,
    bands,
}: Props) {
    const { t } = useTranslation();

    const { branding, tenant } = usePage().props;
    const format = useFormat();

    return (
        <div className="flex flex-1 flex-col items-center gap-4 p-4 md:p-6 print:p-0">
            <Head
                title={t('Report card · {student}', { student: student.name })}
            />
            <div className="flex w-full max-w-3xl justify-end print:hidden">
                <Button
                    onClick={() => window.print()}
                    className="bg-gradient-to-r from-navy-600 to-royal-600 text-white"
                >
                    <Printer aria-hidden /> {t('Print')}
                </Button>
            </div>

            <article className="w-full max-w-3xl overflow-hidden rounded-3xl border bg-card shadow-xl print:rounded-none print:border-0 print:shadow-none">
                <header className="flex items-center gap-4 bg-gradient-to-r from-navy-700 via-royal-700 to-crimson-600 px-6 py-5 text-white print:bg-none print:text-black">
                    <span className="flex size-12 items-center justify-center rounded-xl bg-white/15 ring-1 ring-white/30">
                        {branding?.logoUrl ? (
                            <img
                                src={branding.logoUrl}
                                alt=""
                                className="size-full rounded-xl object-cover"
                            />
                        ) : (
                            <AppLogoIcon className="size-7 fill-current" />
                        )}
                    </span>
                    <div>
                        <p className="text-lg font-bold">
                            {tenant?.current?.name ?? branding?.name}
                        </p>
                        <p className="text-sm text-white/85 print:text-black">
                            {exam.term
                                ? t(
                                      'Report card · {exam} · {academicYear} · {term}',
                                      {
                                          exam: exam.name,
                                          academicYear: exam.academic_year,
                                          term: exam.term,
                                      },
                                  )
                                : t('Report card · {exam} · {academicYear}', {
                                      exam: exam.name,
                                      academicYear: exam.academic_year,
                                  })}
                        </p>
                    </div>
                </header>

                <div className="space-y-6 p-6">
                    {!exam.published && (
                        <p className="rounded-xl bg-amber-100 px-4 py-2 text-sm text-amber-900 dark:bg-amber-500/15 dark:text-amber-200 print:hidden">
                            {t(
                                'Draft — results are not yet published to students and parents.',
                            )}
                        </p>
                    )}

                    <dl className="grid gap-4 text-sm sm:grid-cols-4">
                        <div>
                            <dt className="text-xs text-muted-foreground">
                                {t('Student')}
                            </dt>
                            <dd className="font-semibold">{student.name}</dd>
                        </div>
                        <div>
                            <dt className="text-xs text-muted-foreground">
                                {t('Admission no.')}
                            </dt>
                            <dd className="font-mono">
                                {student.admission_no}
                            </dd>
                        </div>
                        <div>
                            <dt className="text-xs text-muted-foreground">
                                {t('Class')}
                            </dt>
                            <dd>{result?.section ?? '—'}</dd>
                        </div>
                        <div>
                            <dt className="text-xs text-muted-foreground">
                                {t('Date of birth')}
                            </dt>
                            <dd>
                                {format.date(
                                    `${student.date_of_birth}T12:00:00Z`,
                                )}
                            </dd>
                        </div>
                    </dl>

                    {result === null ? (
                        <p className="text-sm text-muted-foreground">
                            {t(
                                'The student was not enrolled in this academic year.',
                            )}
                        </p>
                    ) : (
                        <>
                            <table className="w-full text-sm">
                                <caption className="sr-only">
                                    {t('Subject results')}
                                </caption>
                                <thead className="border-b text-left text-xs text-muted-foreground uppercase">
                                    <tr>
                                        <th
                                            scope="col"
                                            className="py-2 font-medium"
                                        >
                                            {t('Subject')}
                                        </th>
                                        <th
                                            scope="col"
                                            className="py-2 text-right font-medium"
                                        >
                                            {t('Marks')}
                                        </th>
                                        <th
                                            scope="col"
                                            className="py-2 text-right font-medium"
                                        >
                                            {t('Out of')}
                                        </th>
                                        <th
                                            scope="col"
                                            className="py-2 text-center font-medium"
                                        >
                                            {t('Grade')}
                                        </th>
                                        <th
                                            scope="col"
                                            className="py-2 font-medium"
                                        >
                                            {t('Result')}
                                        </th>
                                    </tr>
                                </thead>
                                <tbody className="divide-y">
                                    {result.papers.map((paper) => {
                                        const subject =
                                            result.subjects[paper.id];

                                        return (
                                            <tr key={paper.id}>
                                                <td className="py-2">
                                                    {paper.subject}
                                                </td>
                                                <td className="py-2 text-right tabular-nums">
                                                    {subject?.is_absent
                                                        ? t('Absent')
                                                        : (subject?.marks ??
                                                          '—')}
                                                </td>
                                                <td className="py-2 text-right text-muted-foreground tabular-nums">
                                                    {paper.max_marks}
                                                </td>
                                                <td className="py-2 text-center font-semibold">
                                                    {subject?.grade ?? '—'}
                                                </td>
                                                <td className="py-2">
                                                    {subject ? (
                                                        subject.passed ? (
                                                            <TonePill tone="success">
                                                                {t('Pass')}
                                                            </TonePill>
                                                        ) : (
                                                            <TonePill tone="danger">
                                                                {t('Fail')}
                                                            </TonePill>
                                                        )
                                                    ) : (
                                                        '—'
                                                    )}
                                                </td>
                                            </tr>
                                        );
                                    })}
                                </tbody>
                            </table>

                            <div className="grid gap-3 sm:grid-cols-4">
                                {[
                                    {
                                        label: t('Total'),
                                        value: `${result.total} / ${result.max_total}`,
                                        tone: 'from-navy-500 to-royal-600',
                                    },
                                    {
                                        label: t('Percentage'),
                                        value:
                                            result.percentage !== null
                                                ? `${result.percentage}%`
                                                : '—',
                                        tone: 'from-sky-500 to-cyan-600',
                                    },
                                    {
                                        label: t('Grade'),
                                        value: result.grade ?? '—',
                                        tone: 'from-emerald-500 to-teal-600',
                                    },
                                    {
                                        label: t('Rank'),
                                        value:
                                            result.rank !== null
                                                ? `${result.rank} of ${result.class_size}`
                                                : '—',
                                        tone: 'from-orange-500 to-gold-600',
                                    },
                                ].map((tile) => (
                                    <div
                                        key={tile.label}
                                        className={`rounded-2xl bg-gradient-to-br p-4 text-white ${tile.tone} print:bg-none print:text-black print:ring-1 print:ring-black/20`}
                                    >
                                        <p className="text-xs text-white/85 print:text-black">
                                            {tile.label}
                                        </p>
                                        <p className="text-xl font-bold">
                                            {tile.value}
                                        </p>
                                    </div>
                                ))}
                            </div>

                            <p className="text-sm">
                                <span className="font-semibold">
                                    {t('Overall:')}{' '}
                                </span>
                                {result.passed === null
                                    ? result.remark
                                        ? t('Incomplete · {remark}', {
                                              remark: result.remark,
                                          })
                                        : t('Incomplete')
                                    : result.passed
                                      ? result.remark
                                          ? t('Passed · {remark}', {
                                                remark: result.remark,
                                            })
                                          : t('Passed')
                                      : result.remark
                                        ? t('Not passed · {remark}', {
                                              remark: result.remark,
                                          })
                                        : t('Not passed')}
                            </p>
                        </>
                    )}

                    <section className="rounded-2xl bg-muted/60 p-4 text-sm">
                        <h2 className="mb-2 font-semibold">
                            {t('Attendance this year')}
                        </h2>
                        <p>
                            {attendance.percentage !== null
                                ? t(
                                      '{percentage}% · present {present}, late {late}, absent {absent}, excused {excused}',
                                      {
                                          percentage: attendance.percentage,
                                          present: attendance.present,
                                          late: attendance.late,
                                          absent: attendance.absent,
                                          excused: attendance.excused,
                                      },
                                  )
                                : t(
                                      'No records · present {present}, late {late}, absent {absent}, excused {excused}',
                                      {
                                          present: attendance.present,
                                          late: attendance.late,
                                          absent: attendance.absent,
                                          excused: attendance.excused,
                                      },
                                  )}
                        </p>
                    </section>

                    <footer className="text-xs text-muted-foreground">
                        {t('Grading: {scale}', {
                            scale: bands
                                .map(
                                    (band) =>
                                        `${band.grade} ≥ ${band.min_percentage}%`,
                                )
                                .join(' · '),
                        })}
                    </footer>
                </div>
            </article>
        </div>
    );
}
