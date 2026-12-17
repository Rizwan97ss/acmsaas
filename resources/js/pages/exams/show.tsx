import { Link, router } from '@inertiajs/react';
import {
    AlertTriangle,
    ArrowLeft,
    CheckCircle2,
    MinusCircle,
    PlayCircle,
    Trophy,
    XCircle,
} from 'lucide-react';
import { useState } from 'react';
import { answerText, keyText } from '@/components/assessment/answer-text';
import RichText from '@/components/locale/rich-text';
import PageHeader from '@/components/page-header';
import { TonePill } from '@/components/status-badge';
import { Button } from '@/components/ui/button';
import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogFooter,
    DialogHeader,
    DialogTitle,
} from '@/components/ui/dialog';
import { Spinner } from '@/components/ui/spinner';
import { useFormat } from '@/hooks/use-format';
import { useTranslation } from '@/hooks/use-translation';
import { msg } from '@/lib/i18n';
import { cn } from '@/lib/utils';
import { index, start } from '@/routes/exams/my';
import type { Answer, ExamState } from '@/types/exams';
import { mark, stateTone } from '@/types/exams';
import type { QuestionType, QuizOption } from '@/types/learning';

type Props = {
    exam: {
        id: number;
        title: string;
        subject: string;
        instructions: string | null;
        starts_at: string;
        ends_at: string;
        duration_minutes: number;
        total_marks: number;
        passing_marks: number;
        questions_count: number;
        max_attempts: number;
        attempts_used: number;
        state: ExamState;
        state_label: string;
        can_start: boolean;
        handed_in: boolean;
        results_published: boolean;
        negative_marking: boolean;
    };
    student: { id: number; name: string };
    isExaminee: boolean;
    result: {
        score: number;
        max_score: number;
        percentage: number;
        grade: string | null;
        passed: boolean;
        feedback: string | null;
        rank: number | null;
        ranked_out_of: number | null;
        submitted_at: string | null;
        questions: {
            number: number;
            type: QuestionType;
            prompt: string;
            marks: number;
            options: QuizOption[];
            answer_key: string[];
            explanation: string | null;
            answer: Answer | null;
            is_correct: boolean | null;
            marks_awarded: number | null;
            feedback: string | null;
        }[];
    } | null;
};

export default function MyExam({ exam, student, isExaminee, result }: Props) {
    const { t } = useTranslation();

    const { dateTime } = useFormat();
    const [confirming, setConfirming] = useState(false);
    const [starting, setStarting] = useState(false);
    const attemptsLeft = exam.max_attempts - exam.attempts_used;

    const begin = (): void => {
        router.post(
            start.url(exam.id),
            {},
            {
                onStart: () => setStarting(true),
                onFinish: () => setStarting(false),
            },
        );
    };

    return (
        <div className="flex flex-1 flex-col gap-6 p-4 md:p-6">
            <PageHeader
                title={exam.title}
                description={
                    isExaminee
                        ? exam.subject
                        : `${exam.subject} · ${student.name}`
                }
                actions={
                    <Button asChild variant="outline">
                        <Link
                            href={index(
                                isExaminee
                                    ? undefined
                                    : {
                                          query: {
                                              student: String(student.id),
                                          },
                                      },
                            )}
                        >
                            <ArrowLeft aria-hidden /> {t('All exams')}
                        </Link>
                    </Button>
                }
            />

            <div className="grid gap-6 lg:grid-cols-[1fr_20rem]">
                <div className="space-y-6">
                    {result ? (
                        <section
                            className={cn(
                                'overflow-hidden rounded-2xl border shadow-sm',
                                result.passed
                                    ? 'border-emerald-300 dark:border-emerald-500/40'
                                    : 'border-rose-300 dark:border-rose-500/40',
                            )}
                        >
                            <div
                                className={cn(
                                    'flex flex-wrap items-center gap-6 p-6 text-white',
                                    result.passed
                                        ? 'bg-gradient-to-br from-emerald-600 to-teal-700'
                                        : 'bg-gradient-to-br from-rose-600 to-crimson-700',
                                )}
                            >
                                <Trophy
                                    className="size-10 opacity-80"
                                    aria-hidden
                                />
                                <div>
                                    <p className="text-sm opacity-90">
                                        {result.passed
                                            ? t('Passed')
                                            : t('Not passed')}
                                    </p>
                                    <p className="text-3xl font-bold tabular-nums">
                                        {mark(result.score)} /{' '}
                                        {mark(result.max_score)}
                                    </p>
                                </div>
                                <dl className="ml-auto flex gap-6 text-sm">
                                    <div>
                                        <dt className="opacity-80">
                                            {t('Percentage')}
                                        </dt>
                                        <dd className="text-xl font-semibold tabular-nums">
                                            {mark(result.percentage)}%
                                        </dd>
                                    </div>
                                    {result.grade && (
                                        <div>
                                            <dt className="opacity-80">
                                                {t('Grade')}
                                            </dt>
                                            <dd className="text-xl font-semibold">
                                                {result.grade}
                                            </dd>
                                        </div>
                                    )}
                                    {result.rank !== null && (
                                        <div>
                                            <dt className="opacity-80">
                                                {t('Rank')}
                                            </dt>
                                            <dd className="text-xl font-semibold">
                                                <RichText
                                                    text={t(
                                                        '{rank, selectordinal, one {#st} two {#nd} few {#rd} other {#th}} <small>of {total}</small>',
                                                        {
                                                            rank: result.rank,
                                                            total:
                                                                result.ranked_out_of ??
                                                                '—',
                                                        },
                                                    )}
                                                    tags={{
                                                        small: (words) => (
                                                            <span className="text-sm font-normal opacity-80">
                                                                {words}
                                                            </span>
                                                        ),
                                                    }}
                                                />
                                            </dd>
                                        </div>
                                    )}
                                </dl>
                            </div>
                            {result.feedback && (
                                <div className="bg-card p-5">
                                    <p className="text-sm font-semibold">
                                        {t('Teacher’s feedback')}
                                    </p>
                                    <p className="mt-1 text-sm whitespace-pre-line">
                                        {result.feedback}
                                    </p>
                                </div>
                            )}
                        </section>
                    ) : (
                        <section className="rounded-2xl border bg-card p-6 shadow-sm">
                            {exam.instructions ? (
                                <>
                                    <h2 className="font-semibold">
                                        {t('Instructions')}
                                    </h2>
                                    <p className="mt-2 text-sm whitespace-pre-line">
                                        {exam.instructions}
                                    </p>
                                </>
                            ) : (
                                <p className="text-sm text-muted-foreground">
                                    {t('No special instructions.')}
                                </p>
                            )}
                            <ul className="mt-4 list-disc space-y-1 pl-5 text-sm text-muted-foreground">
                                <li>
                                    {t(
                                        '{durationMinutes, plural, one {You have # minute from when you start, and the exam closes at {date}.} other {You have # minutes from when you start, and the exam closes at {date}.}}',
                                        {
                                            durationMinutes:
                                                exam.duration_minutes,
                                            date: dateTime(exam.ends_at),
                                        },
                                    )}
                                </li>
                                <li>
                                    {t(
                                        'Your answers save automatically as you work. If time runs out, the answers saved so far are handed in for you.',
                                    )}
                                </li>
                                {exam.negative_marking && (
                                    <li className="font-medium text-amber-700 dark:text-amber-300">
                                        {t(
                                            'Negative marking: wrong objective answers lose marks; leaving a question blank does not.',
                                        )}
                                    </li>
                                )}
                            </ul>

                            {isExaminee && exam.can_start && (
                                <Button
                                    size="lg"
                                    className="mt-6"
                                    onClick={() => setConfirming(true)}
                                >
                                    <PlayCircle aria-hidden /> {t('Start exam')}
                                </Button>
                            )}
                            {exam.state === 'scheduled' && (
                                <p className="mt-6 rounded-xl bg-sky-50 p-3 text-sm text-sky-900 dark:bg-sky-500/10 dark:text-sky-200">
                                    {t('This exam opens at {date}.', {
                                        date: dateTime(exam.starts_at),
                                    })}
                                </p>
                            )}
                            {exam.handed_in && !exam.results_published && (
                                <p className="mt-6 flex items-center gap-2 rounded-xl bg-emerald-50 p-3 text-sm text-emerald-900 dark:bg-emerald-500/10 dark:text-emerald-200">
                                    <CheckCircle2
                                        className="size-4"
                                        aria-hidden
                                    />
                                    {t(
                                        'Handed in. Results appear here when your teacher publishes them.',
                                    )}
                                </p>
                            )}
                            {isExaminee &&
                                !exam.can_start &&
                                !exam.handed_in &&
                                (exam.state === 'completed' ||
                                    exam.state === 'results_published') && (
                                    <p className="mt-6 rounded-xl bg-muted p-3 text-sm text-muted-foreground">
                                        {t('This exam has closed.')}
                                    </p>
                                )}
                        </section>
                    )}

                    {result && (
                        <section className="space-y-3">
                            <h2 className="text-lg font-semibold">
                                {t('Your answers')}
                            </h2>
                            {result.questions.map((question) => {
                                const key = keyText(
                                    t,
                                    question.type,
                                    question.options,
                                    question.answer_key,
                                );

                                return (
                                    <article
                                        key={question.number}
                                        className="rounded-2xl border bg-card p-5 shadow-sm"
                                    >
                                        <div className="flex items-start gap-3">
                                            <span className="flex size-7 shrink-0 items-center justify-center rounded-lg bg-navy-700 text-xs font-bold text-white">
                                                {question.number}
                                            </span>
                                            <div className="min-w-0 flex-1 space-y-2">
                                                <div className="flex flex-wrap items-start justify-between gap-2">
                                                    <p className="font-medium break-words whitespace-pre-line">
                                                        {question.prompt}
                                                    </p>
                                                    <span className="shrink-0 text-sm font-semibold tabular-nums">
                                                        {mark(
                                                            question.marks_awarded,
                                                        )}{' '}
                                                        / {mark(question.marks)}
                                                    </span>
                                                </div>
                                                <div className="rounded-xl bg-muted/60 p-3 text-sm break-words whitespace-pre-line">
                                                    <span className="text-xs text-muted-foreground">
                                                        {t('Your answer:')}{' '}
                                                    </span>
                                                    {answerText(
                                                        t,
                                                        question.type,
                                                        question.options,
                                                        question.answer,
                                                        'Not answered',
                                                    )}
                                                </div>
                                                {question.answer === null ? (
                                                    <p className="flex items-center gap-1 text-sm text-muted-foreground">
                                                        <MinusCircle
                                                            className="size-4"
                                                            aria-hidden
                                                        />
                                                        {t('Not answered')}
                                                    </p>
                                                ) : question.is_correct ===
                                                  true ? (
                                                    <p className="flex items-center gap-1 text-sm text-emerald-700 dark:text-emerald-300">
                                                        <CheckCircle2
                                                            className="size-4"
                                                            aria-hidden
                                                        />
                                                        {t('Correct')}
                                                    </p>
                                                ) : question.is_correct ===
                                                  false ? (
                                                    <p className="flex items-center gap-1 text-sm text-rose-700 dark:text-rose-300">
                                                        <XCircle
                                                            className="size-4"
                                                            aria-hidden
                                                        />
                                                        {t('Not correct')}
                                                    </p>
                                                ) : null}
                                                {key &&
                                                    question.is_correct !==
                                                        true && (
                                                        <p className="text-sm text-emerald-700 dark:text-emerald-300">
                                                            {t(
                                                                'Correct answer: {key}',
                                                                { key },
                                                            )}
                                                        </p>
                                                    )}
                                                {question.explanation && (
                                                    <p className="text-sm text-muted-foreground">
                                                        {question.explanation}
                                                    </p>
                                                )}
                                                {question.feedback && (
                                                    <p className="rounded-lg border-l-4 border-gold-400 bg-gold-50 px-3 py-2 text-sm dark:bg-gold-500/10">
                                                        {question.feedback}
                                                    </p>
                                                )}
                                            </div>
                                        </div>
                                    </article>
                                );
                            })}
                        </section>
                    )}
                </div>

                <aside className="h-fit rounded-2xl border bg-card p-5 shadow-sm">
                    <TonePill tone={stateTone[exam.state]}>
                        {exam.state_label}
                    </TonePill>
                    <dl className="mt-4 space-y-3 text-sm">
                        {[
                            [t('Opens'), dateTime(exam.starts_at)],
                            [t('Closes'), dateTime(exam.ends_at)],
                            [
                                t('Duration'),
                                t(
                                    '{count, plural, one {# minute} other {# minutes}}',
                                    { count: exam.duration_minutes },
                                ),
                            ],
                            [t('Questions'), String(exam.questions_count)],
                            [
                                t('Marks'),
                                t('{totalMarks} (pass {passingMarks})', {
                                    totalMarks: mark(exam.total_marks),
                                    passingMarks: mark(exam.passing_marks),
                                }),
                            ],
                            [
                                t('Attempts'),
                                t('{used} of {allowed} used', {
                                    used: exam.attempts_used,
                                    allowed: exam.max_attempts,
                                }),
                            ],
                        ].map(([label, value]) => (
                            <div
                                key={label}
                                className="flex justify-between gap-3"
                            >
                                <dt className="text-muted-foreground">
                                    {label}
                                </dt>
                                <dd className="text-right font-medium">
                                    {value}
                                </dd>
                            </div>
                        ))}
                    </dl>
                </aside>
            </div>

            <Dialog open={confirming} onOpenChange={setConfirming}>
                <DialogContent>
                    <DialogHeader>
                        <DialogTitle>{t('Start the exam now?')}</DialogTitle>
                        <DialogDescription>
                            {t(
                                '{count, plural, one {The {durationMinutes}-minute timer starts as soon as you begin and keeps running even if you close the page. This is your only attempt.} other {The {durationMinutes}-minute timer starts as soon as you begin and keeps running even if you close the page. You have # attempts left.}}',
                                {
                                    count: attemptsLeft,
                                    durationMinutes: exam.duration_minutes,
                                },
                            )}
                        </DialogDescription>
                    </DialogHeader>
                    {exam.negative_marking && (
                        <p className="flex items-start gap-2 rounded-xl bg-amber-50 p-3 text-sm text-amber-900 dark:bg-amber-500/10 dark:text-amber-200">
                            <AlertTriangle
                                className="mt-0.5 size-4 shrink-0"
                                aria-hidden
                            />
                            {t(
                                'Wrong objective answers lose marks. If unsure, you may leave a question blank.',
                            )}
                        </p>
                    )}
                    <DialogFooter>
                        <Button
                            variant="ghost"
                            onClick={() => setConfirming(false)}
                        >
                            {t('Not yet')}
                        </Button>
                        <Button onClick={begin} disabled={starting}>
                            {starting && <Spinner />} {t('Start now')}
                        </Button>
                    </DialogFooter>
                </DialogContent>
            </Dialog>
        </div>
    );
}

MyExam.layout = {
    breadcrumbs: [{ title: msg('Exams'), href: index() }],
};
