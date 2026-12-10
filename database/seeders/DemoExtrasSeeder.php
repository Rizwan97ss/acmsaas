<?php

namespace Database\Seeders;

use App\Enums\AssignmentType;
use App\Enums\GoverningBody;
use App\Enums\PublishStatus;
use App\Enums\SettingScope;
use App\Models\AcademicYear;
use App\Models\Announcement;
use App\Models\Assignment;
use App\Models\AssignmentFile;
use App\Models\Course;
use App\Models\Enrollment;
use App\Models\Lesson;
use App\Models\LessonBookmark;
use App\Models\LessonProgress;
use App\Models\OnlineExam;
use App\Models\OnlineExamQuestion;
use App\Models\OrganizationMember;
use App\Models\School;
use App\Models\SchoolClass;
use App\Models\Student;
use App\Models\TimetableEntry;
use App\Models\User;
use App\Models\WebhookDelivery;
use App\Models\WebhookEndpoint;
use App\Notifications\AnnouncementPublished;
use App\Notifications\LearningUpdate;
use App\Services\Academics\AssignmentService;
use App\Services\Academics\Exams\OnlineExamService;
use App\Services\Learning\LearningFiles;
use App\Services\Settings\SettingsService;
use App\Services\Tenancy\CurrentSchool;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Seeder;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Str;

/**
 * Fills the features the main demo seeders leave empty: governing bodies, saved
 * settings, items aimed at chosen students (assignment, course, make-up exam) with
 * their files, lesson bookmarks, in-app notifications and webhook delivery history.
 *
 * Runs after DemoActivitySeeder (it needs imported, enrolled students). Each part
 * checks for its own demo rows first, so running it again adds nothing.
 */
class DemoExtrasSeeder extends Seeder
{
    private School $school;

    private AcademicYear $year;

    private User $admin;

    public function run(CurrentSchool $currentSchool): void
    {
        $school = School::query()->where('code', 'GHS')->first();
        $year = $school === null ? null : AcademicYear::query()->where('school_id', $school->id)->where('is_current', true)->first();

        if ($school === null || $year === null || Enrollment::query()->where('academic_year_id', $year->id)->doesntExist()) {
            $this->command?->warn('No enrolled students yet. Import the students file and run DemoActivitySeeder first.');

            return;
        }

        $this->school = $school;
        $this->year = $year;
        $currentSchool->set($school);
        $this->admin = User::query()->where('email', 'school.admin@example.com')->firstOrFail();
        mt_srand(11);

        $this->step('Governing bodies', fn () => $this->organization());
        $this->step('School and personal settings', fn () => $this->settings());
        $this->step('Remedial assignment for chosen students', fn () => $this->targetedAssignment());
        $this->step('Support course for chosen students', fn () => $this->targetedCourse());
        $this->step('Make-up online exam', fn () => $this->makeUpExam());
        $this->step('Lesson bookmarks', fn () => $this->bookmarks());
        $this->step('In-app notifications', fn () => $this->notifications());
        $this->step('Webhook delivery history', fn () => $this->webhookDeliveries());
    }

    private function step(string $label, callable $callback): void
    {
        $this->command?->getOutput()->write("  {$label} … ");
        $this->command?->getOutput()->writeln((string) $callback());
    }

    private function organization(): string
    {
        if (OrganizationMember::query()->exists()) {
            return 'already there';
        }

        $members = [
            ['Dr. Saima Qureshi', 'Chair, Board of Trustees', GoverningBody::Trustees, 'Founding trustee and former professor of education.'],
            ['Mr. Haroon Siddiqui', 'Treasurer', GoverningBody::Trustees, 'Chartered accountant overseeing the school budget and audit.'],
            ['Mrs. Nadia Farooq', 'Trustee', GoverningBody::Trustees, 'Parent representative and pediatrician.'],
            ['Mr. Imran Sheikh', 'Executive Director', GoverningBody::Executive, 'Runs day-to-day operations across both campuses.'],
            ['Ms. Ayesha Malik', 'Director of Academics', GoverningBody::Executive, 'Leads curriculum, assessment and teacher development.'],
            ['Prof. Tariq Hussain', 'Academic Adviser', GoverningBody::Advisory, 'Advises on STEM programmes and university admissions.'],
        ];

        foreach ($members as $order => [$name, $position, $body, $bio]) {
            OrganizationMember::query()->create([
                'school_id' => $this->school->id,
                'name' => $name,
                'position' => $position,
                'body' => $body,
                'email' => Str::slug($name, '.').'@greenfield.test',
                'phone' => '+92 300 '.mt_rand(1000000, 9999999),
                'bio' => $bio,
                'term_starts_on' => '2024-01-01',
                'term_ends_on' => $body === GoverningBody::Executive ? null : '2027-12-31',
                'sort_order' => $order + 1,
                'is_active' => true,
            ]);
        }

        return count($members).' members';
    }

    private function settings(): string
    {
        $settings = app(SettingsService::class);

        $settings->put(SettingScope::School, $this->school->id, [
            'branding.primary_color' => '#1E3A8A',
            'academic.pass_percentage' => 40,
            'academic.attendance_alert_threshold' => 75,
            'library.loan_days' => 14,
        ]);

        $north = School::query()->where('code', 'GHS-N')->first();

        if ($north !== null) {
            $settings->put(SettingScope::School, $north->id, ['branding.primary_color' => '#047857']);
        }

        $teacher = User::query()->where('email', 'teacher@example.com')->first();

        if ($teacher !== null) {
            $settings->put(SettingScope::User, $teacher->id, ['localization.time_format' => 'h:i A']);
        }

        return 'school, branch and personal preferences saved';
    }

    private function targetedAssignment(): string
    {
        if (Assignment::query()->where('title', 'Remedial worksheet: fractions')->exists()) {
            return 'already there';
        }

        $lesson = TimetableEntry::query()->where('academic_year_id', $this->year->id)
            ->whereHas('subject', fn ($query) => $query->where('code', 'MATH'))
            ->whereNotNull('teacher_id')->orderBy('section_id')->first();

        if ($lesson === null) {
            return 'skipped (no maths lessons on the timetable)';
        }

        $students = $this->studentsIn($lesson->section_id)->take(4);
        $assignment = Assignment::query()->create([
            'school_id' => $this->school->id,
            'academic_year_id' => $this->year->id,
            'section_id' => $lesson->section_id,
            'subject_id' => $lesson->subject_id,
            'created_by' => $lesson->teacher_id,
            'type' => AssignmentType::Homework,
            'title' => 'Remedial worksheet: fractions',
            'description' => 'Extra practice for the students we discussed in class. Work through the attached sheet and upload a photo or PDF of your answers.',
            'due_on' => CarbonImmutable::today()->addDays(5)->toDateString(),
            'max_marks' => 10,
        ]);
        $assignment->students()->sync($students->modelKeys());

        $this->attachFile($assignment, null, 'fractions-worksheet.pdf', "Remedial worksheet: fractions\n1) 1/2 + 1/4\n2) 3/5 - 1/10\n3) Simplify 6/8", (int) $lesson->teacher_id);

        $first = $students->first();

        if ($first instanceof Student) {
            $submission = app(AssignmentService::class)->submit($first, $assignment, 'My answers are in the attached file.');
            $this->attachFile($assignment, $submission->id, 'my-answers.pdf', "Answers\n1) 3/4\n2) 1/2\n3) 3/4", (int) ($first->user_id ?? $lesson->teacher_id));
        }

        return "1 assignment for {$students->count()} students, 2 files";
    }

    private function targetedCourse(): string
    {
        if (Course::query()->where('title', 'like', 'Extra support:%')->exists()) {
            return 'already there';
        }

        $class = SchoolClass::query()->with('sections')->where('name', 'Class 5')->first()
            ?? SchoolClass::query()->with('sections')->orderBy('level')->firstOrFail();
        $section = $class->sections->first();
        $subjectId = TimetableEntry::query()->where('section_id', $section?->id)->value('subject_id')
            ?? Course::query()->value('subject_id');
        $teacherId = TimetableEntry::query()->where('section_id', $section?->id)->where('subject_id', $subjectId)->value('teacher_id') ?? $this->admin->id;
        $students = $this->studentsIn((int) $section?->id)->take(5);

        $course = Course::query()->create([
            'school_id' => $this->school->id,
            'academic_year_id' => $this->year->id,
            'school_class_id' => $class->id,
            'subject_id' => $subjectId,
            'title' => "Extra support: catching up ({$class->name})",
            'description' => 'Short catch-up lessons for students who missed classes this term. Only the students chosen by the teacher can see this course.',
            'status' => PublishStatus::Published,
            'created_by' => $teacherId,
        ]);
        $course->students()->sync($students->modelKeys());

        $chapter = $course->chapters()->create(['school_id' => $this->school->id, 'title' => 'Getting back on track', 'position' => 1]);

        foreach (['What we covered while you were away', 'Practice set with worked answers'] as $position => $title) {
            Lesson::query()->create([
                'school_id' => $this->school->id,
                'course_id' => $course->id,
                'course_chapter_id' => $chapter->id,
                'title' => $title,
                'summary' => 'A quick catch-up: '.Str::lower($title).'.',
                'body' => "Read the notes and try each example yourself before checking the answer.\n\nAsk your teacher in class if anything is unclear.",
                'estimated_minutes' => 20,
                'status' => PublishStatus::Published,
                'notified_at' => now(),
                'position' => $position + 1,
                'created_by' => $teacherId,
            ]);
        }

        return "1 course with 2 lessons for {$students->count()} students";
    }

    private function makeUpExam(): string
    {
        if (OnlineExam::query()->where('title', 'Make-up test: English vocabulary')->exists()) {
            return 'already there';
        }

        $source = OnlineExam::query()->with('questions')->where('title', 'English vocabulary quiz')->first();

        if ($source === null) {
            return 'skipped (run DemoOnlineExamSeeder first)';
        }

        $sat = $source->attempts()->pluck('student_id');
        $students = Enrollment::query()->where('academic_year_id', $this->year->id)
            ->whereHas('section', fn ($query) => $query->where('school_class_id', $source->school_class_id))
            ->whereNotIn('student_id', $sat)->orderBy('student_id')->limit(3)->pluck('student_id');

        $exam = OnlineExam::query()->create([
            ...$source->only(['school_id', 'academic_year_id', 'school_class_id', 'subject_id', 'duration_minutes', 'total_marks', 'passing_marks', 'max_attempts', 'shuffle_options', 'created_by']),
            'title' => 'Make-up test: English vocabulary',
            'instructions' => 'For students who were absent on the day of the quiz. Only the students listed by the teacher can sit it.',
            'starts_at' => CarbonImmutable::now()->addDays(3)->setTime(9, 0),
            'ends_at' => CarbonImmutable::now()->addDays(3)->setTime(12, 0),
        ]);

        foreach ($source->questions as $question) {
            OnlineExamQuestion::query()->create([
                ...$question->only(['school_id', 'bank_question_id', 'type', 'prompt', 'options', 'answer_key', 'marks', 'negative_marks', 'explanation', 'position']),
                'online_exam_id' => $exam->id,
            ]);
        }

        $exam->students()->sync($students->all());
        app(OnlineExamService::class)->publish($exam);
        $exam->forceFill(['notified_at' => now()])->saveQuietly();

        return "1 exam for {$students->count()} students";
    }

    private function bookmarks(): string
    {
        if (LessonBookmark::query()->exists()) {
            return 'already there';
        }

        $count = 0;

        foreach (LessonProgress::query()->whereNotNull('completed_at')->get()->groupBy('student_id') as $studentId => $progress) {
            foreach ($progress->shuffle()->take(mt_rand(1, 2)) as $row) {
                LessonBookmark::query()->create(['school_id' => $this->school->id, 'lesson_id' => $row->lesson_id, 'student_id' => $studentId]);
                $count++;
            }
        }

        return "{$count} bookmarks";
    }

    private function notifications(): string
    {
        $already = User::query()->whereHas('notifications')->exists();

        if ($already) {
            return 'already there';
        }

        $count = 0;
        $learners = User::query()->whereIn('id', Student::query()->whereNotNull('user_id')->select('user_id'))->get();
        $course = Course::query()->where('status', PublishStatus::Published)->first();
        $assignment = Assignment::query()->latest('id')->first();

        foreach ($learners as $index => $learner) {
            if ($course !== null) {
                Notification::sendNow($learner, new LearningUpdate('lesson', 'New lesson published', "A new lesson was added to {$course->title}.", route('learn.courses.show', $course, false)));
                $count++;
            }

            if ($assignment !== null && $index % 2 === 0) {
                Notification::sendNow($learner, new LearningUpdate('assignment', 'Assignment due soon', "{$assignment->title} is due on {$assignment->due_on->toFormattedDateString()}.", route('academics.assignments.show', $assignment, false)));
                $count++;
            }
        }

        $announcement = Announcement::query()->latest('id')->first();

        if ($announcement !== null) {
            $staff = User::query()->whereIn('email', ['admin@example.com', 'school.admin@example.com', 'principal@example.com', 'teacher@example.com', 'accountant@example.com', 'hr@example.com', 'librarian@example.com', 'reception@example.com'])->get();
            Notification::sendNow($staff, new AnnouncementPublished($announcement));
            $count += $staff->count();
        }

        // Some are already read, as they would be in real use.
        User::query()->whereHas('notifications')->get()->each(fn (User $user) => $user->notifications()->oldest()->limit(1)->get()->each->markAsRead());

        return "{$count} notifications";
    }

    private function webhookDeliveries(): string
    {
        $endpoint = WebhookEndpoint::query()->first();

        if ($endpoint === null || WebhookDelivery::query()->exists()) {
            return $endpoint === null ? 'skipped (no endpoint)' : 'already there';
        }

        $history = [
            ['student.created', 'succeeded', 200, null, 1, 9],
            ['payment.recorded', 'succeeded', 200, null, 1, 6],
            ['payment.recorded', 'succeeded', 202, null, 2, 4],
            ['payment.recorded', 'failed', 500, 'The endpoint answered with HTTP 500.', 5, 2],
            ['student.created', 'failed', null, 'Connection timed out after 10 seconds.', 5, 1],
        ];

        foreach ($history as [$event, $status, $code, $error, $attempts, $daysAgo]) {
            $at = CarbonImmutable::now()->subDays($daysAgo);
            $delivery = WebhookDelivery::query()->create([
                'uuid' => (string) Str::uuid(),
                'school_id' => $this->school->id,
                'webhook_endpoint_id' => $endpoint->id,
                'event' => $event,
                'payload' => ['event' => $event, 'sent_at' => $at->toIso8601String(), 'data' => ['demo' => true]],
            ]);
            $delivery->forceFill([
                'status' => $status,
                'attempts' => $attempts,
                'response_status' => $code,
                'error' => $error,
                'delivered_at' => $status === 'succeeded' ? $at : null,
                'created_at' => $at,
                'updated_at' => $at,
            ])->save();
        }

        return count($history).' deliveries';
    }

    /**
     * @return Collection<int, Student>
     */
    private function studentsIn(int $sectionId): Collection
    {
        return Student::query()
            ->whereIn('id', Enrollment::query()->where('academic_year_id', $this->year->id)->where('section_id', $sectionId)->select('student_id'))
            ->orderBy('id')->get();
    }

    /**
     * Saves a small demo document the same way a real upload is stored.
     */
    private function attachFile(Assignment $assignment, ?int $submissionId, string $name, string $text, int $uploadedBy): void
    {
        $temp = tempnam(sys_get_temp_dir(), 'demo');
        file_put_contents((string) $temp, $this->pdf($text));
        $upload = new UploadedFile((string) $temp, $name, 'application/pdf', null, true);
        $folder = $submissionId === null ? "assignments/{$assignment->id}" : "assignments/{$assignment->id}/submissions";
        $stored = app(LearningFiles::class)->store($upload, $this->school->id, $folder, 'files');
        @unlink((string) $temp);

        AssignmentFile::query()->create([
            ...collect($stored)->except('kind')->all(),
            'school_id' => $this->school->id,
            'assignment_id' => $assignment->id,
            'assignment_submission_id' => $submissionId,
            'uploaded_by' => $uploadedBy,
        ]);
    }

    /**
     * A minimal one-page PDF showing the given lines.
     */
    private function pdf(string $text): string
    {
        $lines = collect(explode("\n", $text))->map(fn (string $line, int $i): string => 'BT /F1 14 Tf 72 '.(720 - $i * 22).' Td ('.addcslashes($line, '()\\').') Tj ET')->implode("\n");
        $objects = [
            '<< /Type /Catalog /Pages 2 0 R >>',
            '<< /Type /Pages /Kids [3 0 R] /Count 1 >>',
            '<< /Type /Page /Parent 2 0 R /MediaBox [0 0 612 792] /Contents 4 0 R /Resources << /Font << /F1 5 0 R >> >> >>',
            '<< /Length '.strlen($lines)." >>\nstream\n{$lines}\nendstream",
            '<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica >>',
        ];
        $pdf = "%PDF-1.4\n";
        $offsets = [];

        foreach ($objects as $i => $object) {
            $offsets[] = strlen($pdf);
            $pdf .= ($i + 1)." 0 obj\n{$object}\nendobj\n";
        }

        $xref = strlen($pdf);
        $pdf .= 'xref
0 '.(count($objects) + 1)."\n0000000000 65535 f \n";

        foreach ($offsets as $offset) {
            $pdf .= sprintf("%010d 00000 n \n", $offset);
        }

        return $pdf.'trailer << /Size '.(count($objects) + 1)." /Root 1 0 R >>\nstartxref\n{$xref}\n%%EOF";
    }
}
