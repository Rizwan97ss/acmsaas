<?php

namespace App\Services\Records;

use App\Enums\CertificateStatus;
use App\Enums\CertificateType;
use App\Enums\WebhookEvent;
use App\Jobs\GenerateCertificatePdf;
use App\Models\Certificate;
use App\Models\Student;
use App\Models\User;
use App\Services\Audit\AuditLogger;
use App\Services\Localization\LocaleResolver;
use App\Services\People\ReferenceNumberGenerator;
use App\Services\Tenancy\CurrentSchool;
use App\Services\Webhooks\WebhookDispatcher;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class CertificateService
{
    public function __construct(
        private ReferenceNumberGenerator $numbers,
        private CurrentSchool $currentSchool,
        private AuditLogger $audit,
        private WebhookDispatcher $webhooks,
    ) {}

    /**
     * A draft pre-filled from the type's template; the text stays editable until issued.
     */
    public function draft(Student $student, CertificateType $type, User $actor): Certificate
    {
        [$title, $body] = $this->template($student, $type);

        return $this->numbers->withNext('certificate', $student->school_id, fn (string $serial): Certificate => Certificate::query()->create([
            'school_id' => $student->school_id,
            'student_id' => $student->id,
            'type' => $type,
            'serial_no' => $serial,
            'title' => $title,
            'body' => $body,
            // The language the text is written in, for its direction, font and PDF.
            'locale' => app(LocaleResolver::class)->schoolLocale($student->school_id),
            'verification_code' => Str::random(32),
            'created_by' => $actor->id,
        ]));
    }

    public function issue(Certificate $certificate, User $actor): void
    {
        if ($certificate->status !== CertificateStatus::Draft) {
            throw ValidationException::withMessages(['certificate' => __('Only drafts can be issued.')]);
        }

        $certificate->forceFill(['status' => CertificateStatus::Issued, 'issued_on' => now()->toDateString(), 'issued_by' => $actor->id])->save();
        $this->audit->log('certificate.issued', $certificate);
        GenerateCertificatePdf::dispatch($certificate->id)->afterCommit();
        $this->webhooks->dispatch($certificate->school_id, WebhookEvent::CertificateIssued, [
            'certificate_id' => $certificate->id,
            'serial_no' => $certificate->serial_no,
            'type' => $certificate->type->value,
            'student_id' => $certificate->student_id,
            'issued_on' => $certificate->issued_on?->toDateString(),
        ]);
    }

    public function revoke(Certificate $certificate, string $reason): void
    {
        if ($certificate->status !== CertificateStatus::Issued) {
            throw ValidationException::withMessages(['certificate' => __('Only issued certificates can be revoked.')]);
        }

        if ($certificate->pdf_path !== null) {
            Storage::disk('local')->delete($certificate->pdf_path);
        }

        $certificate->forceFill(['status' => CertificateStatus::Revoked, 'revoked_at' => now(), 'revoke_reason' => $reason, 'pdf_path' => null])->save();
        $this->audit->log('certificate.revoked', $certificate, [], ['reason' => $reason]);
    }

    /**
     * @return array{0: string, 1: string}
     */
    private function template(Student $student, CertificateType $type): array
    {
        $enrollment = $student->currentEnrollment()->with(['section.schoolClass', 'academicYear'])->first();
        $name = $student->full_name;
        $school = (string) ($this->currentSchool->get()->name ?? config('app.name'));
        $class = $enrollment !== null ? (trim("{$enrollment->section?->schoolClass?->name} {$enrollment->section?->name}") ?: null) : null;
        $year = $enrollment?->academicYear?->name;
        $locale = app(LocaleResolver::class)->schoolLocale($student->school_id);
        // Whole sentences: other languages order and inflect these parts differently.
        $details = [
            'name' => $name,
            'number' => $student->admission_no,
            'school' => $school,
            'class' => (string) $class,
            'year' => (string) $year,
            'date' => $student->admission_date->settings(['locale' => $locale])->translatedFormat('d M Y'),
        ];
        $studying = match (true) {
            $class !== null && $year !== null => __('This is to certify that {name} (admission no. {number}) is a bona fide student of {school}, studying in class {class} during the academic year {year}.', $details, $locale),
            $class !== null => __('This is to certify that {name} (admission no. {number}) is a bona fide student of {school}, studying in class {class}.', $details, $locale),
            default => __('This is to certify that {name} (admission no. {number}) is a student of {school}.', $details, $locale),
        };

        return match ($type) {
            CertificateType::Bonafide => [__('Bonafide Certificate', [], $locale), $studying],
            CertificateType::Character => [
                __('Character Certificate', [], $locale),
                $studying.' '.__('To the best of our knowledge, {name} bears a good moral character and conduct.', $details, $locale),
            ],
            CertificateType::Transfer => [
                __('Transfer Certificate', [], $locale),
                ($class !== null
                    ? __('This is to certify that {name} (admission no. {number}) was a student of {school} in class {class}, admitted on {date}.', $details, $locale)
                    : __('This is to certify that {name} (admission no. {number}) was a student of {school}, admitted on {date}.', $details, $locale))
                    .' '.__('All dues have been cleared and the school has no objection to the student joining another institution.', [], $locale),
            ],
            CertificateType::Achievement => [
                __('Certificate of Achievement', [], $locale),
                $class !== null
                    ? __('Awarded to {name} of class {class} in recognition of outstanding achievement in [describe the achievement].', $details, $locale)
                    : __('Awarded to {name} in recognition of outstanding achievement in [describe the achievement].', $details, $locale),
            ],
        };
    }
}
