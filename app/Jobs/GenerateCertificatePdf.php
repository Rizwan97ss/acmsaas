<?php

namespace App\Jobs;

use App\Enums\CertificateStatus;
use App\Models\Certificate;
use App\Services\Localization\LocaleResolver;
use App\Services\Pdf\CertificatePdf;
use App\Services\Tenancy\CurrentSchool;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Storage;

/**
 * Makes the PDF of an issued certificate, in the certificate's own language. Runs in the
 * tenant that queued it; sets and then restores the language and school, because a queue
 * worker runs many jobs in one process.
 */
class GenerateCertificatePdf implements ShouldQueue
{
    use Queueable;

    public int $tries = 3;

    public int $timeout = 120;

    public function __construct(public int $certificateId) {}

    public function handle(CertificatePdf $pdf, CurrentSchool $currentSchool): void
    {
        $certificate = Certificate::query()->withoutGlobalScopes()->with(['student' => fn ($query) => $query->withoutGlobalScopes(), 'school'])->find($this->certificateId);

        if ($certificate === null || $certificate->status !== CertificateStatus::Issued) {
            return;
        }

        $previousLocale = app()->getLocale();
        $previousSchool = $currentSchool->get();

        try {
            $currentSchool->set($certificate->school);
            app()->setLocale($certificate->locale ?? app(LocaleResolver::class)->schoolLocale($certificate->school_id));

            $path = "certificates/{$certificate->school_id}/{$certificate->serial_no}.pdf";
            Storage::disk('local')->put($path, $pdf->render($certificate));
            $certificate->forceFill(['pdf_path' => $path])->saveQuietly();
        } finally {
            app()->setLocale($previousLocale);
            $currentSchool->set($previousSchool);
        }
    }
}
