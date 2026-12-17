<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Records are never deleted along with a school, student, employee, year or class: the
 * database refuses instead. Schools are archived (soft-deleted).
 *
 * Still cascading from schools, because they are configuration or disposable: roles, terms,
 * periods, grade_scales, leave_types, webhook_endpoints, webhook_deliveries,
 * lesson_bookmarks, organization_members.
 */
return new class extends Migration
{
    /** Tables whose school_id was cascade. */
    private const array SCHOOL_RECORDS = [
        'academic_years', 'accounts', 'admission_applications', 'announcements', 'assignment_files', 'assignment_submissions',
        'assignments', 'attendance_records', 'bank_questions', 'certificates', 'conversations', 'course_chapters', 'courses',
        'documents', 'employees', 'enrollments', 'events', 'exam_papers', 'exams', 'expense_categories', 'expenses',
        'fee_concessions', 'fee_items', 'guardians', 'hostel_allocations', 'hostel_rooms', 'hostels', 'inventory_items',
        'inventory_movements', 'invoice_batches', 'invoices', 'journal_entries', 'leave_requests', 'lesson_materials',
        'lesson_progress', 'lessons', 'library_books', 'library_loans', 'live_classes', 'marks', 'online_exam_answers',
        'online_exam_attempts', 'online_exam_questions', 'online_exams', 'payments', 'payroll_runs', 'payslips', 'quiz_answers',
        'quiz_attempts', 'quiz_questions', 'quizzes', 'salary_profiles', 'school_classes', 'sections', 'students', 'subjects',
        'timetable_entries', 'transport_assignments', 'transport_routes',
    ];

    /** Other parents whose deletion took records along: table => [column => parent table]. */
    private const array OTHER_RECORDS = [
        'attendance_records' => ['student_id' => 'students', 'academic_year_id' => 'academic_years', 'section_id' => 'sections'],
        'enrollments' => ['student_id' => 'students', 'academic_year_id' => 'academic_years'],
        'marks' => ['student_id' => 'students', 'exam_paper_id' => 'exam_papers'],
        'exams' => ['academic_year_id' => 'academic_years'],
        'exam_papers' => ['school_class_id' => 'school_classes'],
        'fee_items' => ['academic_year_id' => 'academic_years', 'school_class_id' => 'school_classes'],
        'fee_concessions' => ['student_id' => 'students'],
        'invoice_batches' => ['academic_year_id' => 'academic_years'],
        'assignment_submissions' => ['student_id' => 'students'],
        'online_exam_attempts' => ['student_id' => 'students'],
        'quiz_attempts' => ['student_id' => 'students'],
        'hostel_allocations' => ['student_id' => 'students'],
        'transport_assignments' => ['student_id' => 'students'],
        'leave_requests' => ['employee_id' => 'employees'],
        'salary_profiles' => ['employee_id' => 'employees'],
    ];

    public function up(): void
    {
        $this->rebuild('restrict', 'restrict');
    }

    public function down(): void
    {
        $this->rebuild('cascade', 'set null');
    }

    private function rebuild(string $records, string $auditLogs): void
    {
        foreach (self::SCHOOL_RECORDS as $name) {
            $columns = ['school_id' => 'schools', ...(self::OTHER_RECORDS[$name] ?? [])];

            Schema::table($name, function (Blueprint $table) use ($columns, $records) {
                foreach ($columns as $column => $parent) {
                    $table->dropForeign([$column]);
                    $table->foreign($column)->references('id')->on($parent)->onDelete($records);
                }
            });
        }

        Schema::table('audit_logs', function (Blueprint $table) use ($auditLogs) {
            $table->dropForeign(['school_id']);
            $table->foreign('school_id')->references('id')->on('schools')->onDelete($auditLogs);
        });
    }
};
