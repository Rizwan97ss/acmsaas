<?php

use App\Models\AdmissionApplication;
use App\Models\Employee;
use App\Models\Enrollment;
use App\Models\Exam;
use App\Models\ExamPaper;
use App\Models\ExpenseCategory;
use App\Models\FeeItem;
use App\Models\GradeScale;
use App\Models\Hostel;
use App\Models\HostelAllocation;
use App\Models\HostelRoom;
use App\Models\Invoice;
use App\Models\LeaveType;
use App\Models\Mark;
use App\Models\Payment;
use App\Models\Student;
use App\Services\Rbac\PermissionRegistry;

/*
 * A record of one school must never point at a record of another: every form that takes an
 * id accepts the school's own and refuses the other school's as if it did not exist.
 */

/**
 * teachingSchool() plus one of everything a form can point at, and an administrator.
 *
 * @return array<string, mixed>
 */
function schoolWithRecords(): array
{
    $setup = teachingSchool();
    $schoolId = $setup['school']->id;
    $scale = GradeScale::factory()->create(['school_id' => $schoolId]);
    $exam = Exam::factory()->create(['school_id' => $schoolId, 'academic_year_id' => $setup['year']->id, 'grade_scale_id' => $scale->id]);
    $hostel = Hostel::query()->create(['school_id' => $schoolId, 'name' => 'North', 'type' => 'boys', 'is_active' => true]);

    return [
        ...$setup,
        'class' => $setup['section']->schoolClass()->withoutGlobalScopes()->firstOrFail(),
        'scale' => $scale,
        'exam' => $exam,
        'term' => $setup['year']->terms()->create(['school_id' => $schoolId, 'name' => 'Term 1', 'position' => 1, 'starts_on' => $setup['year']->starts_on, 'ends_on' => $setup['year']->ends_on]),
        'paper' => ExamPaper::factory()->create(['school_id' => $schoolId, 'exam_id' => $exam->id, 'school_class_id' => $setup['section']->school_class_id, 'subject_id' => $setup['subject']->id]),
        'fee' => FeeItem::query()->create(['school_id' => $schoolId, 'academic_year_id' => $setup['year']->id, 'name' => 'Tuition', 'amount' => 20000, 'frequency' => 'monthly']),
        'invoice' => Invoice::factory()->create(['school_id' => $schoolId, 'academic_year_id' => $setup['year']->id, 'student_id' => $setup['student']->id]),
        'category' => ExpenseCategory::query()->create(['school_id' => $schoolId, 'name' => 'Utilities']),
        'leaveType' => LeaveType::query()->create(['school_id' => $schoolId, 'name' => 'Annual', 'days_per_year' => 20, 'is_paid' => true, 'is_active' => true]),
        'room' => HostelRoom::query()->create(['school_id' => $schoolId, 'hostel_id' => $hostel->id, 'name' => '101', 'capacity' => 2, 'monthly_fee' => 0]),
        'application' => AdmissionApplication::factory()->create(['school_id' => $schoolId, 'academic_year_id' => $setup['year']->id, 'school_class_id' => $setup['section']->school_class_id, 'status' => 'approved']),
        'everything' => userWithPermissions(app(PermissionRegistry::class)->all(), $setup['school']),
    ];
}

dataset('references', [
    // label => [route, route parameters (keys of the setup), input name, record]
    'enrollment: section' => ['people.students.enrollments.store', ['student'], 'section_id', 'section'],
    'enrollment: year' => ['people.students.enrollments.store', ['student'], 'academic_year_id', 'year'],
    'new student: section' => ['people.students.store', [], 'enrollment.section_id', 'section'],
    'new student: year' => ['people.students.store', [], 'enrollment.academic_year_id', 'year'],
    'guardian link' => ['people.students.guardians.store', ['student'], 'guardian_id', 'guardian'],
    'admission: class' => ['people.admissions.store', [], 'school_class_id', 'class'],
    'admission: year' => ['people.admissions.store', [], 'academic_year_id', 'year'],
    'admitted: section' => ['people.admissions.enroll', ['application'], 'section_id', 'section'],
    'timetable: year' => ['academics.timetable.entries.store', [], 'academic_year_id', 'year'],
    'timetable: section' => ['academics.timetable.entries.store', [], 'section_id', 'section'],
    'timetable: period' => ['academics.timetable.entries.store', [], 'period_id', 'period'],
    'timetable: subject' => ['academics.timetable.entries.store', [], 'subject_id', 'subject'],
    'timetable: teacher' => ['academics.timetable.entries.store', [], 'teacher_id', 'teacher'],
    'attendance: section' => ['academics.attendance.store', [], 'section_id', 'section'],
    'assignment: section' => ['academics.assignments.store', [], 'section_id', 'section'],
    'assignment: subject' => ['academics.assignments.store', [], 'subject_id', 'subject'],
    'assignment: student' => ['academics.assignments.store', [], 'student_ids.0', 'student'],
    'exam: year' => ['academics.exams.store', [], 'academic_year_id', 'year'],
    'exam: grade scale' => ['academics.exams.store', [], 'grade_scale_id', 'scale'],
    'exam paper: class' => ['academics.exams.papers.store', ['exam'], 'school_class_id', 'class'],
    'question bank: subject' => ['academics.question-bank.store', [], 'subject_id', 'subject'],
    'question bank: class' => ['academics.question-bank.store', [], 'school_class_id', 'class'],
    'online exam: class' => ['academics.online-exams.store', [], 'school_class_id', 'class'],
    'online exam: section' => ['academics.online-exams.store', [], 'section_id', 'section'],
    'course: class' => ['learning.courses.store', [], 'school_class_id', 'class'],
    'course: subject' => ['learning.courses.store', [], 'subject_id', 'subject'],
    'live class: section' => ['learning.live-classes.store', [], 'section_id', 'section'],
    'fee: year' => ['finance.fee-items.store', [], 'academic_year_id', 'year'],
    'fee: class' => ['finance.fee-items.store', [], 'school_class_id', 'class'],
    'invoice: fee' => ['finance.invoices.store', [], 'fee_item_ids.0', 'fee'],
    'invoice: class' => ['finance.invoices.store', [], 'class_ids.0', 'class'],
    'expense: category' => ['finance.expenses.store', [], 'expense_category_id', 'category'],
    'announcement: class' => ['communication.announcements.store', [], 'school_class_id', 'class'],
    'event: class' => ['communication.events.store', [], 'school_class_id', 'class'],
    'document: class' => ['records.documents.store', [], 'school_class_id', 'class'],
]);

test('a form refuses another school\'s record', function (string $route, array $parameters, string $field, string $record) {
    [$own, $other] = [schoolWithRecords(), schoolWithRecords()];
    $url = route($route, array_map(fn (string $key) => $own[$key], $parameters));
    // Everything else is left out; only this field's error matters.
    $errorFor = function (array $setup) use ($own, $url, $field, $record): bool {
        $input = [];
        data_set($input, $field, $setup[$record]->id);
        $response = $this->actingAs($own['everything'])->postJson($url, $input);
        expect($response->status())->toBeIn([302, 422]);

        return $response->status() === 422 && array_key_exists($field, $response->json('errors'));
    };

    // The other school's first: some forms succeed with the own record and then close.
    expect($errorFor($other))->toBeTrue()
        ->and($errorFor($own))->toBeFalse();
})->with('references');

test('an exam takes only its own school\'s term', function () {
    [$own, $other] = [schoolWithRecords(), schoolWithRecords()];
    $errors = fn (array $setup): array => $this->actingAs($own['everything'])
        ->postJson(route('academics.exams.store'), ['academic_year_id' => $setup['year']->id, 'term_id' => $setup['term']->id])
        ->assertUnprocessable()->json('errors');

    expect($errors($own))->not->toHaveKey('term_id')
        ->and($errors($other))->toHaveKey('term_id');
});

test('leave can only be requested from the school\'s own leave types', function () {
    [$own, $other] = [schoolWithRecords(), schoolWithRecords()];
    $person = Employee::factory()->create(['school_id' => $own['school']->id, 'user_id' => $own['everything']->id]);
    $errors = fn (array $setup): array => $this->actingAs($person->user)
        ->postJson(route('hr.leave.store'), ['leave_type_id' => $setup['leaveType']->id])
        ->assertUnprocessable()->json('errors');

    expect($errors($own))->not->toHaveKey('leave_type_id')
        ->and($errors($other))->toHaveKey('leave_type_id');
});

test('names and numbers only have to be unique within the school', function () {
    [$own, $other] = [schoolWithRecords(), schoolWithRecords()];
    $other['student']->update(['admission_no' => 'SAME-1']);
    GradeScale::factory()->create(['school_id' => $other['school']->id, 'name' => 'Shared name']);
    $post = fn (string $route, array $input): array => $this->actingAs($own['everything'])->postJson(route($route), $input)->assertUnprocessable()->json('errors');

    expect($post('people.students.store', ['admission_no' => 'SAME-1']))->not->toHaveKey('admission_no')
        ->and($post('academics.grade-scales.store', ['name' => 'Shared name']))->not->toHaveKey('name')
        ->and($post('people.students.store', ['admission_no' => $own['student']->admission_no]))->toHaveKey('admission_no');
});

test('marks are only taken for the school\'s own papers and students', function () {
    [$own, $other] = [schoolWithRecords(), schoolWithRecords()];
    $entry = fn (int $studentId): array => ['entries' => [['student_id' => $studentId, 'marks_obtained' => 50, 'is_absent' => false, 'remarks' => null]]];

    $this->actingAs($own['everything'])
        ->putJson(route('academics.exams.marks.update', [$other['exam'], $other['paper'], $other['section']]), $entry($other['student']->id))
        ->assertNotFound();
    $this->actingAs($own['everything'])
        ->putJson(route('academics.exams.marks.update', [$own['exam'], $own['paper'], $own['section']]), $entry($other['student']->id))
        ->assertUnprocessable();

    expect(Mark::query()->withoutGlobalScopes()->count())->toBe(0);
});

test('a payment cannot be recorded on another school\'s invoice', function () {
    [$own, $other] = [schoolWithRecords(), schoolWithRecords()];

    $this->actingAs($own['everything'])
        ->postJson(route('finance.payments.store', $other['invoice']), ['amount' => '1.00', 'method' => 'cash', 'paid_on' => now()->toDateString()])
        ->assertNotFound();

    expect(Payment::query()->withoutGlobalScopes()->count())->toBe(0);
});

test('a hostel bed cannot be given to another school\'s student, nor in its hostel', function () {
    [$own, $other] = [schoolWithRecords(), schoolWithRecords()];
    $other['student']->update(['admission_no' => 'ELSEWHERE-1']);

    $this->actingAs($own['everything'])
        ->postJson(route('operations.hostel-rooms.allocate', $own['room']), ['admission_no' => 'ELSEWHERE-1'])
        ->assertJsonValidationErrorFor('admission_no');
    $this->actingAs($own['everything'])
        ->postJson(route('operations.hostel-rooms.allocate', $other['room']), ['admission_no' => $own['student']->admission_no])
        ->assertNotFound();

    expect(HostelAllocation::query()->withoutGlobalScopes()->count())->toBe(0);
});

test('a student of another school cannot be enrolled', function () {
    [$own, $other] = [schoolWithRecords(), schoolWithRecords()];
    $stranger = Student::factory()->create(['school_id' => $other['school']->id]);

    $this->actingAs($own['everything'])
        ->postJson(route('people.students.enrollments.store', $stranger), ['section_id' => $own['section']->id, 'academic_year_id' => $own['year']->id])
        ->assertNotFound();

    expect(Enrollment::query()->withoutGlobalScopes()->where('student_id', $stranger->id)->exists())->toBeFalse();
});
