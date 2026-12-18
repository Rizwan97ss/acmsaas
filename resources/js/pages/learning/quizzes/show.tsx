import { Link, router } from '@inertiajs/react';
import {
    ArrowDown,
    ArrowUp,
    CheckCircle2,
    Pencil,
    Plus,
    Send,
    Trash2,
} from 'lucide-react';
import { useState } from 'react';
import QuestionEditor from '@/components/assessment/question-editor';
import ConfirmDelete from '@/components/confirm-delete';
import RichText from '@/components/locale/rich-text';
import PageHeader from '@/components/page-header';
import { TonePill } from '@/components/status-badge';
import { Button } from '@/components/ui/button';
import { useFormat } from '@/hooks/use-format';
import { useTranslation } from '@/hooks/use-translation';
import { msg } from '@/lib/i18n';
import { cn } from '@/lib/utils';
import {
    destroy as destroyQuestion,
    move as moveQuestion,
    update as updateQuestion,
} from '@/routes/learning/questions';
import { destroy, edit, index, update } from '@/routes/learning/quizzes';
import { show as showAttempt } from '@/routes/learning/quizzes/attempts';
import { store as storeQuestion } from '@/routes/learning/quizzes/questions';
import type { QuestionType, QuizOption } from '@/types/learning';

type Question = {
    id: number;
    type: QuestionType;
    type_label: string;
    prompt: string;
    marks: number;
    explanation: string | null;
    options: QuizOption[];
    answer_key: string[];
};

type Attempt = {
    id: number;
    student: string;
    attempt_no: number;
    status: 'in_progress' | 'submitted' | 'graded';
    status_label: string;
    score: number | null;
    max_score: number;
    submitted_at: string | null;
};

type Props = {
    quiz: Record<string, unknown> & {
        id: number;
        title: string;
        type_label: string;
        status: 'draft' | 'published';
        subject: string;
        audience: string;
        opens_at: string | null;
        closes_at: string | null;
        time_limit_minutes: number | null;
        max_attempts: number;
        max_score: number;
    };
    questions: Question[];
    attempts: Attempt[];
    questionTypes: { value: QuestionType; label: string }[];
};

export default function QuizShow({
    quiz,
    questions,
    attempts,
    questionTypes,
}: Props) {
    const { t } = useTranslation();

    const { dateTime } = useFormat();
    const [editing, setEditing] = useState<number | 'new' | null>(
        questions.length === 0 ? 'new' : null,
    );
    const locked = attempts.length > 0;
    const toMark = attempts.filter(
        (attempt) => attempt.status === 'submitted',
    ).length;

    const publish = (): void => {
        const {
            id: _id,
            subject: _subject,
            audience: _audience,
            type_label: _label,
            max_score: _max,
            ...settings
        } = quiz;
        router.put(
            update.url(quiz.id),
            { ...settings, status: 'published' },
            { preserveScroll: true },
        );
    };

    return (
        <div className="flex flex-1 flex-col gap-6 p-4 md:p-6">
            <PageHeader
                title={quiz.title}
                description={`${quiz.type_label} · ${quiz.subject} · ${quiz.audience}`}
                actions={
                    <>
                        {quiz.status === 'draft' && (
                            <Button
                                onClick={publish}
                                disabled={questions.length === 0}
                            >
                                <Send aria-hidden /> {t('Publish')}
                            </Button>
                        )}
                        <Button asChild variant="outline">
                            <Link href={edit(quiz.id)}>
                                <Pencil aria-hidden /> {t('Settings')}
                            </Link>
                        </Button>
                        <ConfirmDelete
                            action={destroy(quiz.id)}
                            title={t('Delete this quiz?')}
                            description={t(
                                'Questions and every student attempt will be removed.',
                            )}
                        />
                    </>
                }
            />

            <div className="flex flex-wrap gap-2 text-sm">
                <TonePill
                    tone={quiz.status === 'published' ? 'success' : 'warning'}
                >
                    {quiz.status === 'published' ? t('Published') : t('Draft')}
                </TonePill>
                <TonePill tone="info">
                    {t(
                        '{count, plural, one {# question} other {# questions}} · {maxScore, plural, one {# mark} other {# marks}}',
                        {
                            count: questions.length,
                            maxScore: quiz.max_score,
                        },
                    )}
                </TonePill>
                {quiz.time_limit_minutes && (
                    <TonePill tone="neutral">
                        {t('{timeLimitMinutes} min limit', {
                            timeLimitMinutes: quiz.time_limit_minutes,
                        })}
                    </TonePill>
                )}
                <TonePill tone="neutral">
                    {t(
                        '{count, plural, one {One attempt} other {# attempts}}',
                        { count: quiz.max_attempts },
                    )}
                </TonePill>
                {quiz.closes_at && (
                    <TonePill tone="neutral">
                        {t('Closes {date}', { date: dateTime(quiz.closes_at) })}
                    </TonePill>
                )}
                {toMark > 0 && (
                    <TonePill tone="warning">
                        {t('{toMark} to mark', { toMark })}
                    </TonePill>
                )}
            </div>

            <section aria-labelledby="questions-title" className="space-y-3">
                <div className="flex items-center justify-between">
                    <h2 id="questions-title" className="text-lg font-semibold">
                        {t('Questions')}
                    </h2>
                    {!locked && editing === null && (
                        <Button
                            size="sm"
                            variant="outline"
                            onClick={() => setEditing('new')}
                        >
                            <Plus aria-hidden /> {t('Add question')}
                        </Button>
                    )}
                </div>
                {locked && (
                    <p className="rounded-xl bg-muted p-3 text-sm text-muted-foreground">
                        {t(
                            'Students have started this quiz, so questions are locked to keep marking fair.',
                        )}
                    </p>
                )}

                {questions.map((question, position) =>
                    editing === question.id ? (
                        <QuestionEditor
                            key={question.id}
                            question={question}
                            types={questionTypes}
                            action={{
                                method: 'put',
                                url: updateQuestion.url(question.id),
                            }}
                            onDone={() => setEditing(null)}
                        />
                    ) : (
                        <article
                            key={question.id}
                            className="rounded-2xl border bg-card p-5 shadow-sm"
                        >
                            <div className="flex items-start gap-3">
                                <span className="flex size-7 shrink-0 items-center justify-center rounded-lg bg-navy-700 text-xs font-bold text-white">
                                    {position + 1}
                                </span>
                                <div className="min-w-0 flex-1">
                                    <p className="whitespace-pre-line">
                                        {question.prompt}
                                    </p>
                                    <p className="mt-1 text-xs text-muted-foreground">
                                        {t(
                                            '{count, plural, one {{typeLabel} · # mark} other {{typeLabel} · # marks}}',
                                            {
                                                count: question.marks,
                                                typeLabel: question.type_label,
                                            },
                                        )}
                                    </p>
                                    {question.options.length > 0 && (
                                        <ul className="mt-3 grid gap-1.5 sm:grid-cols-2">
                                            {question.options.map((option) => (
                                                <li
                                                    key={option.id}
                                                    className={cn(
                                                        'flex items-center gap-2 rounded-lg border px-3 py-1.5 text-sm',
                                                        question.answer_key.includes(
                                                            option.id,
                                                        ) &&
                                                            'border-emerald-300 bg-emerald-50 dark:border-emerald-500/40 dark:bg-emerald-500/10',
                                                    )}
                                                >
                                                    {question.answer_key.includes(
                                                        option.id,
                                                    ) && (
                                                        <CheckCircle2
                                                            className="size-4 text-emerald-600"
                                                            aria-label={t(
                                                                'Correct',
                                                            )}
                                                        />
                                                    )}
                                                    {option.text}
                                                </li>
                                            ))}
                                        </ul>
                                    )}
                                    {question.type === 'true_false' && (
                                        <p className="mt-2 text-sm">
                                            <RichText
                                                text={
                                                    question.answer_key[0] ===
                                                    'true'
                                                        ? t(
                                                              'Answer: <strong>True</strong>',
                                                          )
                                                        : t(
                                                              'Answer: <strong>False</strong>',
                                                          )
                                                }
                                                tags={{
                                                    strong: (words) => (
                                                        <strong>{words}</strong>
                                                    ),
                                                }}
                                            />
                                        </p>
                                    )}
                                    {question.type === 'short_answer' && (
                                        <p className="mt-2 text-sm text-muted-foreground">
                                            {question.answer_key.length > 0
                                                ? t('Accepted: {answers}', {
                                                      answers:
                                                          question.answer_key.join(
                                                              ', ',
                                                          ),
                                                  })
                                                : t('Marked by hand')}
                                        </p>
                                    )}
                                </div>
                                {!locked && (
                                    <div className="flex shrink-0 gap-1">
                                        <Button
                                            size="icon"
                                            variant="ghost"
                                            className="size-8"
                                            aria-label={t('Move up')}
                                            onClick={() =>
                                                router.post(
                                                    moveQuestion.url(
                                                        question.id,
                                                    ),
                                                    { direction: 'up' },
                                                    { preserveScroll: true },
                                                )
                                            }
                                        >
                                            <ArrowUp aria-hidden />
                                        </Button>
                                        <Button
                                            size="icon"
                                            variant="ghost"
                                            className="size-8"
                                            aria-label={t('Move down')}
                                            onClick={() =>
                                                router.post(
                                                    moveQuestion.url(
                                                        question.id,
                                                    ),
                                                    { direction: 'down' },
                                                    { preserveScroll: true },
                                                )
                                            }
                                        >
                                            <ArrowDown aria-hidden />
                                        </Button>
                                        <Button
                                            size="icon"
                                            variant="ghost"
                                            className="size-8"
                                            aria-label={t('Edit question')}
                                            onClick={() =>
                                                setEditing(question.id)
                                            }
                                        >
                                            <Pencil aria-hidden />
                                        </Button>
                                        <Button
                                            size="icon"
                                            variant="ghost"
                                            className="size-8 text-destructive"
                                            aria-label={t('Delete question')}
                                            onClick={() =>
                                                router.delete(
                                                    destroyQuestion.url(
                                                        question.id,
                                                    ),
                                                    { preserveScroll: true },
                                                )
                                            }
                                        >
                                            <Trash2 aria-hidden />
                                        </Button>
                                    </div>
                                )}
                            </div>
                        </article>
                    ),
                )}

                {editing === 'new' && !locked && (
                    <QuestionEditor
                        question={null}
                        types={questionTypes}
                        action={{
                            method: 'post',
                            url: storeQuestion.url(quiz.id),
                        }}
                        onDone={() => setEditing(null)}
                    />
                )}
            </section>

            <section aria-labelledby="results-title" className="space-y-3">
                <h2 id="results-title" className="text-lg font-semibold">
                    {t('Results')}
                </h2>
                {attempts.length === 0 ? (
                    <p className="rounded-xl border border-dashed p-6 text-center text-sm text-muted-foreground">
                        {t('No attempts yet.')}
                    </p>
                ) : (
                    <div className="overflow-x-auto rounded-2xl border bg-card shadow-sm">
                        <table className="w-full text-sm">
                            <caption className="sr-only">
                                {t('Student attempts')}
                            </caption>
                            <thead className="bg-muted text-start text-xs text-muted-foreground uppercase">
                                <tr>
                                    <th scope="col" className="px-4 py-2">
                                        {t('Student')}
                                    </th>
                                    <th scope="col" className="px-4 py-2">
                                        {t('Attempt')}
                                    </th>
                                    <th scope="col" className="px-4 py-2">
                                        {t('Handed in')}
                                    </th>
                                    <th scope="col" className="px-4 py-2">
                                        {t('Score')}
                                    </th>
                                    <th scope="col" className="px-4 py-2">
                                        {t('Status')}
                                    </th>
                                </tr>
                            </thead>
                            <tbody className="divide-y">
                                {attempts.map((attempt) => (
                                    <tr key={attempt.id}>
                                        <td className="px-4 py-2 font-medium">
                                            {attempt.status ===
                                            'in_progress' ? (
                                                attempt.student
                                            ) : (
                                                <Link
                                                    href={showAttempt({
                                                        quiz: quiz.id,
                                                        attempt: attempt.id,
                                                    })}
                                                    className="hover:text-primary hover:underline"
                                                >
                                                    {attempt.student}
                                                </Link>
                                            )}
                                        </td>
                                        <td className="px-4 py-2 tabular-nums">
                                            {attempt.attempt_no}
                                        </td>
                                        <td className="px-4 py-2 text-muted-foreground">
                                            {dateTime(
                                                attempt.submitted_at,
                                                t('Not yet'),
                                            )}
                                        </td>
                                        <td className="px-4 py-2 tabular-nums">
                                            {attempt.score !== null
                                                ? `${attempt.score} / ${attempt.max_score}`
                                                : '—'}
                                        </td>
                                        <td className="px-4 py-2">
                                            <TonePill
                                                tone={
                                                    attempt.status === 'graded'
                                                        ? 'success'
                                                        : attempt.status ===
                                                            'submitted'
                                                          ? 'warning'
                                                          : 'neutral'
                                                }
                                            >
                                                {attempt.status_label}
                                            </TonePill>
                                        </td>
                                    </tr>
                                ))}
                            </tbody>
                        </table>
                    </div>
                )}
            </section>
        </div>
    );
}

QuizShow.layout = {
    breadcrumbs: [{ title: msg('Quizzes & tests'), href: index() }],
};
