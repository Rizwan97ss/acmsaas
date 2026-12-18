<?php

use App\Enums\CertificateStatus;
use App\Enums\SettingScope;
use App\Jobs\GenerateCertificatePdf;
use App\Models\Certificate;
use App\Services\Pdf\CertificatePdf;
use App\Services\Pdf\Contracts\PdfRenderer;
use App\Services\Pdf\FakePdfRenderer;
use App\Services\Pdf\ScriptSample;
use App\Services\Settings\SettingsService;
use App\Services\Tenancy\CurrentSchool;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function () {
    Storage::fake('local');
    withTranslations(['ar' => [
        'Bonafide Certificate' => 'شهادة قيد',
        'Presented to' => 'تُمنح إلى',
        'This is to certify that {name} (admission no. {number}) is a student of {school}.' => 'نشهد بأن {name} (رقم القيد {number}) طالب في {school}.',
    ]]);
});

function pdfRenderer(): FakePdfRenderer
{
    $renderer = app(PdfRenderer::class);
    expect($renderer)->toBeInstanceOf(FakePdfRenderer::class);

    return $renderer;
}

/**
 * @return array<string, mixed>
 */
function pdfSchool(): array
{
    $setup = teachingSchool();

    return [
        ...$setup,
        'clerk' => userWithPermissions(['certificates.view', 'certificates.create', 'certificates.edit'], $setup['school']),
        'principal' => userWithPermissions(['certificates.view', 'certificates.approve'], $setup['school']),
    ];
}

test('a certificate is written in the school\'s language and keeps it', function () {
    $setup = pdfSchool();
    app(SettingsService::class)->put(SettingScope::School, $setup['school']->id, ['localization.locale' => 'ar']);

    $this->actingAs($setup['clerk'])->post(route('records.certificates.store'), ['admission_no' => $setup['student']->admission_no, 'type' => 'bonafide'])
        ->assertSessionHasNoErrors();

    $certificate = Certificate::query()->sole();
    expect($certificate->locale)->toBe('ar')
        ->and($certificate->title)->toBe('شهادة قيد');

    // The viewer reads English; the certificate's own text keeps its language and direction.
    app(SettingsService::class)->put(SettingScope::User, $setup['clerk']->id, ['localization.locale' => 'en']);
    $this->actingAs($setup['clerk'])->get(route('records.certificates.print', $certificate))
        ->assertInertia(fn (Assert $page) => $page
            ->where('locale.current', 'en')
            ->where('certificate.locale', 'ar')
            ->where('certificate.direction', 'rtl')
            ->where('certificate.font', 'arabic'));
});

test('issuing a certificate makes its PDF in the certificate\'s language, with its script font', function () {
    $setup = pdfSchool();
    app(SettingsService::class)->put(SettingScope::School, $setup['school']->id, ['localization.locale' => 'ar']);
    $this->actingAs($setup['clerk'])->post(route('records.certificates.store'), ['admission_no' => $setup['student']->admission_no, 'type' => 'bonafide']);
    $certificate = Certificate::query()->sole();

    $this->actingAs($setup['principal'])->post(route('records.certificates.issue', $certificate))->assertSessionHasNoErrors();

    $certificate->refresh();
    $html = (string) pdfRenderer()->lastHtml();

    expect($certificate->pdf_path)->not->toBeNull()
        ->and(Storage::disk('local')->exists((string) $certificate->pdf_path))->toBeTrue()
        ->and($html)->toContain('lang="ar"')->toContain('dir="rtl"')->toContain('تُمنح إلى')->toContain('شهادة قيد');

    if (file_exists(public_path('build/manifest.json'))) {
        expect($html)->toContain('Noto Sans Arabic Variable')->toContain('file://');
    }

    $this->actingAs($setup['principal'])->get(route('records.certificates.pdf', $certificate))
        ->assertOk()
        ->assertDownload("{$certificate->serial_no}.pdf");
});

test('a PDF that is not ready yet is asked for, and drafts have none', function () {
    Queue::fake();
    $setup = pdfSchool();
    $draft = Certificate::factory()->create(['school_id' => $setup['school']->id, 'student_id' => $setup['student']->id]);
    $issued = Certificate::factory()->create(['school_id' => $setup['school']->id, 'student_id' => $setup['student']->id, 'status' => CertificateStatus::Issued, 'issued_on' => now()]);

    $this->actingAs($setup['clerk'])->get(route('records.certificates.pdf', $draft))->assertRedirect();
    Queue::assertNothingPushed();

    $this->actingAs($setup['clerk'])->get(route('records.certificates.pdf', $issued))->assertRedirect();
    Queue::assertPushed(GenerateCertificatePdf::class, fn (GenerateCertificatePdf $job): bool => $job->certificateId === $issued->id);
});

test('revoking a certificate removes its PDF', function () {
    $setup = pdfSchool();
    $certificate = Certificate::factory()->create(['school_id' => $setup['school']->id, 'student_id' => $setup['student']->id, 'status' => CertificateStatus::Issued, 'issued_on' => now()]);
    app()->setLocale('de');
    (new GenerateCertificatePdf($certificate->id))->handle(app(CertificatePdf::class), app(CurrentSchool::class));
    $path = (string) $certificate->fresh()->pdf_path;

    // A queue worker runs many jobs: the job hands it back in the language it found.
    expect(Storage::disk('local')->exists($path))->toBeTrue()
        ->and(app()->getLocale())->toBe('de');

    $this->actingAs($setup['principal'])->post(route('records.certificates.revoke', $certificate), ['reason' => 'Issued in error'])->assertSessionHasNoErrors();

    expect(Storage::disk('local')->exists($path))->toBeFalse()
        ->and($certificate->fresh()->pdf_path)->toBeNull();
});

test('a PDF is only for people who may see the certificate, in their own school', function () {
    $setup = pdfSchool();
    $certificate = Certificate::factory()->create(['school_id' => $setup['school']->id, 'student_id' => $setup['student']->id, 'status' => CertificateStatus::Issued, 'issued_on' => now()]);
    $outsider = userWithPermissions(['certificates.view'], teachingSchool()['school']);

    $this->actingAs(userWithPermissions([], $setup['school']))->get(route('records.certificates.pdf', $certificate))->assertForbidden();
    $this->actingAs($outsider)->get(route('records.certificates.pdf', $certificate))->assertNotFound();
});

test('the script sample has one line in every language the platform knows', function () {
    $html = app(ScriptSample::class)->html();

    foreach (config('locales.supported') as $code => $locale) {
        if (! ($locale['pseudo'] ?? false)) {
            expect($html)->toContain(e($locale['native']), $code);
        }
    }
});
