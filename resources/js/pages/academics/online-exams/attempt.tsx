import { Link, useForm } from '@inertiajs/react';
import { ArrowLeft, CheckCircle2, MinusCircle, XCircle } from 'lucide-react';
import type { FormEvent } from 'react';
import { answerText, keyText } from '@/components/assessment/answer-text';
import FormField from '@/components/form-field';
import RichText from '@/components/locale/rich-text';
import PageHeader from '@/components/page-header';
import { TonePill } from '@/components/status-badge';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Spinner } from '@/components/ui/spinner';
import { Textarea } from '@/components/ui/textarea';
import { useFormat } from '@/hooks/use-format';
import { useTranslation } from '@/hooks/use-translation';
import { msg } from '@/lib/i18n';
import { cn } from '@/lib/utils';
import { index, show } from '@/routes/academics/online-exams';
import { grade } from '@/routes/academics/online-exams/attempts';
import type { Answer, AttemptStatus, OnlineExam } from '@/types/exams';
import { attemptTone, mark } from '@/types/exams';
import type { QuestionType, QuizOption } from '@/types/learning';

type Item = {
    number: number;
    question: {
        id: number;
        type: QuestionType;
        type_label: string;
        prompt: string;
        marks: number;
        min_marks: number;
        max_marks: number;
        options: QuizOption[];
        answer_key: string[];
        hand_marked: boolean;
    };
    answer: {
        id: number;
        value: Answer | null;
        is_correct: boolean | null;
        marks_awarded: number | null;
        feedback: string | null;
    } | null;
};

type Props = {
    exam: OnlineExam;
    attempt: {
        id: number;
        student: string;
        admission_no: string;
        attempt_no: number;
        status: AttemptStatus;
        status_label: string;
        score: number | null;
        max_score: number;
        percentage: number | null;
        grade: string | null;
        passed: boolean | null;
        feedback: string | null;
        started_at: string;
        submitted_at: string | null;
        submitted_by: string | null;
    };
    items: Item[];
    can: { grade: boolean };
};

type Entry = { marks: number | ''; feedback: string };

export default function OnlineExamAttempt({
    exam,
    attempt,
    items,
    can,
}: Props) {
    const { t } = useTranslation();

    const { dateTime } = useFormat();
    const form = useForm<{ marks: Record<number, Entry>; feedback: string }>({
        marks: Object.fromEntries(
            items.flatMap((item) =>
                item.answer
                    ? [
                          [
                              item.answer.id,
                              {
                                  marks: item.answer.marks_awarded ?? '',
                                  feedback: item.answer.feedback ?? '',
                              },
                          ],
                      ]
                    : [],
            ),
        ),
        feedback: attempt.feedback ?? '',
    });

    const setEntry = (answerId: number, changes: Partial<Entry>): void =>
        form.setData('marks', {
            ...form.data.marks,
            [answerId]: { ...form.data.marks[answerId], ...changes },
        });

    const total = Math.max(
        0,
        Object.values(form.data.marks).reduce(
            (sum, entry) =>
                sum + (entry.marks === '' ? 0 : Number(entry.marks)),
            0,
        ),
    );
    const unmarked = Object.values(form.data.marks).filter(
        (entry) => entry.marks === '',
    ).length;

    const submit = (event: FormEvent): void => {
        event.preventDefault();
        form.put(grade.url({ online_exam: exam.id, attempt: attempt.id }), {
            preserveScroll: true,
        });
    };

    return (
        <div className="flex flex-1 flex-col gap-6 p-4 md:p-6">
            <PageHeader
                title={
                    can.grade
                        ? t('Marking: {student}', { student: attempt.student })
                        : t('Answers: {student}', { student: attempt.student })
                }
                description={t('{exam} · {admissionNo} · attempt {attemptNo}', {
                    exam: exam.title,
                    admissionNo: attempt.admission_no,
                    attemptNo: attempt.attempt_no,
                })}
                actions={
                    <Button asChild variant="outline">
                        <Link href={show(exam.id)}>
                            <ArrowLeft aria-hidden /> {t('Back to exam')}
                        </Link>
                    </Button>
                }
            />
            <div className="flex flex-wrap gap-2 text-sm">
                <TonePill tone={attemptTone[attempt.status]}>
                    {attempt.status_label}
                </TonePill>
                <TonePill tone="neutral">
                    {t('Started {date}', {
                        date: dateTime(attempt.started_at),
                    })}
                </TonePill>
                <TonePill tone="neutral">
                    {attempt.submitted_by === 'timeout'
                        ? t('Handed in {date} (time ran out)', {
                              date: dateTime(
                                  attempt.submitted_at,
                                  t('not yet'),
                              ),
                          })
                        : t('Handed in {date}', {
                              date: dateTime(
                                  attempt.submitted_at,
                                  t('not yet'),
                              ),
                          })}
                </TonePill>
                {attempt.grade && (
                    <TonePill tone={attempt.passed ? 'success' : 'danger'}>
                        {attempt.passed
                            ? t('{percentage}% · {grade} · Pass', {
                                  percentage: mark(attempt.percentage),
                                  grade: attempt.grade,
                              })
                            : t('{percentage}% · {grade} · Fail', {
                                  percentage: mark(attempt.percentage),
                                  grade: attempt.grade,
                              })}
                    </TonePill>
                )}
                {!can.grade && exam.results_status !== 'pending' && (
                    <TonePill tone="info">
                        {t('Results approved: marks locked')}
                    </TonePill>
                )}
            </div>

            <form onSubmit={submit} className="grid max-w-4xl gap-4">
                {items.map((item) => {
                    const answer = item.answer;
                    const entry = answer ? form.data.marks[answer.id] : null;
                    const waiting =
                        answer !== null &&
                        answer.value !== null &&
                        answer.marks_awarded === null;
                    const key = keyText(
                        t,
                        item.question.type,
                        item.question.options,
                        item.question.answer_key,
                    );

                    return (
                        <article
                            key={item.question.id}
                            className={cn(
                                'rounded-2xl border bg-card p-5 shadow-sm',
                                waiting &&
                                    'border-gold-400 ring-1 ring-gold-300',
                            )}
                        >
                            <div className="flex items-start gap-3">
                                <span className="flex size-7 shrink-0 items-center justify-center rounded-lg bg-navy-700 text-xs font-bold text-white">
                                    {item.number}
                                </span>
                                <div className="min-w-0 flex-1 space-y-2">
                                    <p className="font-medium break-words whitespace-pre-line">
                                        {item.question.prompt}
                                    </p>
                                    <p className="text-xs text-muted-foreground">
                                        {item.question.min_marks < 0
                                            ? t(
                                                  '{count, plural, one {{typeLabel} · {marks} mark · −{minMarks} if wrong} other {{typeLabel} · {marks} marks · −{minMarks} if wrong}}',
                                                  {
                                                      count: item.question
                                                          .marks,
                                                      typeLabel:
                                                          item.question
                                                              .type_label,
                                                      marks: mark(
                                                          item.question.marks,
                                                      ),
                                                      minMarks: mark(
                                                          -item.question
                                                              .min_marks,
                                                      ),
                                                  },
                                              )
                                            : t(
                                                  '{count, plural, one {{typeLabel} · {marks} mark} other {{typeLabel} · {marks} marks}}',
                                                  {
                                                      count: item.question
                                                          .marks,
                                                      typeLabel:
                                                          item.question
                                                              .type_label,
                                                      marks: mark(
                                                          item.question.marks,
                                                      ),
                                                  },
                                              )}
                                    </p>
                                    <div className="rounded-xl bg-muted/60 p-3 text-sm break-words whitespace-pre-line">
                                        {answerText(
                                            t,
                                            item.question.type,
                                            item.question.options,
                                            answer?.value,
                                        )}
                                    </div>
                                    {key && (
                                        <p className="text-sm text-emerald-700 dark:text-emerald-300">
                                            {t('Correct answer: {key}', {
                                                key,
                                            })}
                                        </p>
                                    )}
                                    {answer?.is_correct === true && (
                                        <p className="flex items-center gap-1 text-sm text-emerald-700 dark:text-emerald-300">
                                            <CheckCircle2
                                                className="size-4"
                                                aria-hidden
                                            />
                                            {t('Correct')}
                                        </p>
                                    )}
                                    {answer?.is_correct === false &&
                                        answer.value !== null && (
                                            <p className="flex items-center gap-1 text-sm text-rose-700 dark:text-rose-300">
                                                <XCircle
                                                    className="size-4"
                                                    aria-hidden
                                                />
                                                {t('Incorrect')}
                                            </p>
                                        )}
                                    {answer?.value === null && (
                                        <p className="flex items-center gap-1 text-sm text-muted-foreground">
                                            <MinusCircle
                                                className="size-4"
                                                aria-hidden
                                            />
                                            {t('Not answered')}
                                        </p>
                                    )}
                                    {answer && entry && (
                                        <div className="grid gap-3 pt-1 sm:grid-cols-[9rem_1fr]">
                                            <FormField
                                                id={`marks-${answer.id}`}
                                                label={t(
                                                    'Marks ({minMarks} to {maxMarks})',
                                                    {
                                                        minMarks: mark(
                                                            item.question
                                                                .min_marks,
                                                        ),
                                                        maxMarks: mark(
                                                            item.question
                                                                .max_marks,
                                                        ),
                                                    },
                                                )}
                                            >
                                                <Input
                                                    id={`marks-${answer.id}`}
                                                    type="number"
                                                    step={0.25}
                                                    min={
                                                        item.question.min_marks
                                                    }
                                                    max={
                                                        item.question.max_marks
                                                    }
                                                    disabled={!can.grade}
                                                    value={entry.marks}
                                                    onChange={(event) =>
                                                        setEntry(answer.id, {
                                                            marks:
                                                                event.target
                                                                    .value ===
                                                                ''
                                                                    ? ''
                                                                    : Number(
                                                                          event
                                                                              .target
                                                                              .value,
                                                                      ),
                                                        })
                                                    }
                                                />
                                            </FormField>
                                            <FormField
                                                id={`feedback-${answer.id}`}
                                                label={t(
                                                    'Feedback for the student',
                                                )}
                                            >
                                                <Input
                                                    id={`feedback-${answer.id}`}
                                                    disabled={!can.grade}
                                                    value={entry.feedback}
                                                    onChange={(event) =>
                                                        setEntry(answer.id, {
                                                            feedback:
                                                                event.target
                                                                    .value,
                                                        })
                                                    }
                                                />
                                            </FormField>
                                        </div>
                                    )}
                                </div>
                            </div>
                        </article>
                    );
                })}

                <div className="sticky bottom-4 grid gap-3 rounded-2xl border bg-card/95 p-5 shadow-lg backdrop-blur">
                    <FormField id="overall" label={t('Overall feedback')}>
                        <Textarea
                            id="overall"
                            rows={2}
                            disabled={!can.grade}
                            value={form.data.feedback}
                            onChange={(event) =>
                                form.setData('feedback', event.target.value)
                            }
                        />
                    </FormField>
                    <div className="flex flex-wrap items-center justify-between gap-3">
                        <p className="text-sm">
                            <RichText
                                text={t(
                                    'Total <strong>{score} / {maxScore}</strong>',
                                    {
                                        score: mark(total),
                                        maxScore: mark(attempt.max_score),
                                    },
                                )}
                                tags={{
                                    strong: (words) => (
                                        <strong className="tabular-nums">
                                            {words}
                                        </strong>
                                    ),
                                }}
                            />
                            {unmarked > 0 && (
                                <span className="ml-2 text-muted-foreground">
                                    {'· '}
                                    {t('{unmarked} still to mark', {
                                        unmarked,
                                    })}
                                </span>
                            )}
                        </p>
                        {can.grade && (
                            <Button type="submit" disabled={form.processing}>
                                {form.processing && <Spinner />}{' '}
                                {t('Save marks')}
                            </Button>
                        )}
                    </div>
                    {(form.errors as Partial<Record<string, string>>)
                        .attempt && (
                        <p className="text-sm text-destructive">
                            {
                                (form.errors as Partial<Record<string, string>>)
                                    .attempt
                            }
                        </p>
                    )}
                </div>
            </form>
        </div>
    );
}

OnlineExamAttempt.layout = {
    breadcrumbs: [{ title: msg('Online exams'), href: index() }],
};
