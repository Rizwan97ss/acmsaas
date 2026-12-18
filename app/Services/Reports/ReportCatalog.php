<?php

namespace App\Services\Reports;

use App\Models\AttendanceRecord;
use App\Models\Enrollment;
use App\Models\Expense;
use App\Models\Invoice;
use App\Models\Payment;
use App\Models\User;
use App\Services\Finance\Money;
use Carbon\CarbonImmutable;
use Generator;
use InvalidArgumentException;

/**
 * The CSV exports available on the Reports page. Each one needs `reports.export` plus
 * view access to its module. Encrypted personal fields (national ID, address, medical
 * notes) and salaries are deliberately not exportable.
 */
class ReportCatalog
{
    /**
     * @return array<string, array{label: string, description: string, permission: string, dated: bool}>
     */
    public static function reports(): array
    {
        return [
            'students' => ['label' => __('Student roll'), 'description' => __('Current-year enrolments with class and section.'), 'permission' => 'students.view', 'dated' => false],
            'attendance' => ['label' => __('Attendance register'), 'description' => __('Every attendance mark in the date range.'), 'permission' => 'attendance.view', 'dated' => true],
            'invoices' => ['label' => __('Invoices'), 'description' => __('Invoices issued in the date range with balances.'), 'permission' => 'invoices.view', 'dated' => true],
            'payments' => ['label' => __('Payments'), 'description' => __('Receipts in the date range, including reversals.'), 'permission' => 'payments.view', 'dated' => true],
            'expenses' => ['label' => __('Expenses'), 'description' => __('Expenses in the date range with approval status.'), 'permission' => 'expenses.view', 'dated' => true],
        ];
    }

    /**
     * @return list<array{key: string, label: string, description: string, dated: bool}>
     */
    public function availableTo(User $user): array
    {
        if (! $user->can('reports.export')) {
            return [];
        }

        return array_values(collect(self::reports())
            ->filter(fn (array $report): bool => $user->can($report['permission']))
            ->map(fn (array $report, string $key): array => ['key' => $key, 'label' => $report['label'], 'description' => $report['description'], 'dated' => $report['dated']])
            ->all());
    }

    /**
     * @return array{0: list<string>, 1: Generator<int, list<mixed>>}
     */
    public function build(string $report, CarbonImmutable $from, CarbonImmutable $to): array
    {
        return match ($report) {
            'students' => [[__('Admission no'), __('First name'), __('Last name'), __('Gender'), __('Status'), __('Class'), __('Section'), __('Roll no'), __('Admission date')], $this->students()],
            'attendance' => [[__('Date'), __('Admission no'), __('Student'), __('Class'), __('Section'), __('Status'), __('Remarks')], $this->attendance($from, $to)],
            'invoices' => [[__('Number'), __('Admission no'), __('Student'), __('Title'), __('Issued|date'), __('Due|date'), __('Total'), __('Paid|amount'), __('Balance'), __('Status')], $this->invoices($from, $to)],
            'payments' => [[__('Receipt'), __('Date'), __('Admission no'), __('Student'), __('Invoice'), __('Amount'), __('Method'), __('Reference'), __('Reversed')], $this->payments($from, $to)],
            'expenses' => [[__('Number'), __('Date'), __('Category'), __('Payee'), __('Description'), __('Amount'), __('Method'), __('Status')], $this->expenses($from, $to)],
            default => throw new InvalidArgumentException("Unknown report [{$report}]."),
        };
    }

    /**
     * @return Generator<int, list<mixed>>
     */
    private function students(): Generator
    {
        $enrollments = Enrollment::query()
            ->whereHas('academicYear', fn ($query) => $query->where('is_current', true))
            ->with(['student:id,admission_no,first_name,last_name,gender,status,admission_date', 'section:id,name,school_class_id', 'section.schoolClass:id,name'])
            ->orderBy('section_id')
            ->lazyById(500);

        foreach ($enrollments as $enrollment) {
            $student = $enrollment->student;

            yield [$student?->admission_no, $student?->first_name, $student?->last_name, $student?->gender, $student?->status, $enrollment->section?->schoolClass?->name, $enrollment->section?->name, $enrollment->roll_number, $student?->admission_date];
        }
    }

    /**
     * @return Generator<int, list<mixed>>
     */
    private function attendance(CarbonImmutable $from, CarbonImmutable $to): Generator
    {
        $records = AttendanceRecord::query()
            ->whereDate('date', '>=', $from->toDateString())
            ->whereDate('date', '<=', $to->toDateString())
            ->with(['student:id,admission_no,first_name,last_name', 'section:id,name,school_class_id', 'section.schoolClass:id,name'])
            ->lazyById(1000);

        foreach ($records as $record) {
            yield [$record->date, $record->student?->admission_no, (string) $record->student?->full_name, $record->section?->schoolClass?->name, $record->section?->name, $record->status, $record->remarks];
        }
    }

    /**
     * @return Generator<int, list<mixed>>
     */
    private function invoices(CarbonImmutable $from, CarbonImmutable $to): Generator
    {
        $invoices = Invoice::query()
            ->whereDate('issued_on', '>=', $from->toDateString())
            ->whereDate('issued_on', '<=', $to->toDateString())
            ->with('student:id,admission_no,first_name,last_name')
            ->lazyById(500);

        foreach ($invoices as $invoice) {
            yield [$invoice->number, $invoice->student?->admission_no, (string) $invoice->student?->full_name, $invoice->title, $invoice->issued_on, $invoice->due_on, $this->money($invoice->total, $invoice->currency), $this->money($invoice->paid, $invoice->currency), $this->money($invoice->balance(), $invoice->currency), $invoice->status];
        }
    }

    /**
     * @return Generator<int, list<mixed>>
     */
    private function payments(CarbonImmutable $from, CarbonImmutable $to): Generator
    {
        $payments = Payment::query()
            ->whereDate('paid_on', '>=', $from->toDateString())
            ->whereDate('paid_on', '<=', $to->toDateString())
            ->with(['student:id,admission_no,first_name,last_name', 'invoice:id,number'])
            ->lazyById(500);

        foreach ($payments as $payment) {
            yield [$payment->receipt_no, $payment->paid_on, $payment->student?->admission_no, (string) $payment->student?->full_name, $payment->invoice?->number, $this->money($payment->amount, $payment->currency), $payment->method, $payment->reference, $payment->reversed_at !== null];
        }
    }

    /**
     * @return Generator<int, list<mixed>>
     */
    private function expenses(CarbonImmutable $from, CarbonImmutable $to): Generator
    {
        $expenses = Expense::query()
            ->whereDate('spent_on', '>=', $from->toDateString())
            ->whereDate('spent_on', '<=', $to->toDateString())
            ->with('category:id,name')
            ->lazyById(500);

        foreach ($expenses as $expense) {
            yield [$expense->number, $expense->spent_on, $expense->category?->name, $expense->payee, $expense->description, $this->money($expense->amount, $expense->currency), $expense->method, $expense->status];
        }
    }

    private function money(int $minor, ?string $currency): string
    {
        return Money::toMajorString($minor, $currency);
    }
}
