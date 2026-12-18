<?php

namespace App\Services\Pdf;

use App\Enums\CertificateType;
use App\Models\Certificate;
use App\Services\Localization\Formatter;
use App\Services\Localization\Locales;
use App\Services\Localization\PhoneNumbers;
use App\Services\Pdf\Contracts\PdfRenderer;
use App\Services\Records\QrCodeRenderer;
use Illuminate\Support\Facades\Storage;

/**
 * A certificate as a PDF, entirely in the current language (the job sets the certificate's).
 */
class CertificatePdf
{
    public function __construct(
        private PdfRenderer $renderer,
        private PdfFonts $fonts,
        private Locales $locales,
        private Formatter $formatter,
        private QrCodeRenderer $qr,
    ) {}

    public function render(Certificate $certificate): string
    {
        return $this->renderer->render($this->html($certificate), ['format' => 'A4', 'landscape' => true]);
    }

    public function html(Certificate $certificate): string
    {
        $locale = app()->getLocale();
        // The document's script, and Latin for serial numbers and Latin names.
        $fonts = array_values(array_unique([$this->locales->font($locale), 'latin']));
        $school = $certificate->school;
        $verifyUrl = route('certificates.verify', $certificate->verification_code);
        $phone = $school?->phone ? app(PhoneNumbers::class)->toE164($school->phone) ?? $school->phone : null;

        return view('pdf.certificate', [
            'locale' => $locale,
            'direction' => $this->locales->direction($locale),
            'title' => "{$certificate->title} {$certificate->serial_no}",
            'fonts' => $this->fonts->css($fonts),
            'families' => $this->fonts->families($fonts) ?: 'sans-serif',
            'certificate' => $certificate,
            'student' => (string) $certificate->student?->full_name,
            'eyebrow' => match ($certificate->type) {
                CertificateType::Bonafide => __('Bonafide Certificate'),
                CertificateType::Character => __('Character Certificate'),
                CertificateType::Transfer => __('Transfer Certificate'),
                CertificateType::Achievement => __('Award of Excellence'),
            },
            'issued' => $this->formatter->date($certificate->issued_on?->toDateString(), $certificate->school_id),
            'qr' => $this->qr->svg($verifyUrl, 200),
            'school' => [
                'name' => $school->name ?? config('app.name'),
                'logo' => $this->logo($school?->logo_path),
                'address' => $school?->address,
                'phone' => $phone,
            ],
        ])->render();
    }

    /**
     * The logo as a data URI: Chromium has no session to fetch it with.
     */
    private function logo(?string $path): ?string
    {
        if ($path === null || ! Storage::disk('public')->exists($path)) {
            return null;
        }

        $mime = Storage::disk('public')->mimeType($path) ?: 'image/png';

        return "data:{$mime};base64,".base64_encode((string) Storage::disk('public')->get($path));
    }
}
