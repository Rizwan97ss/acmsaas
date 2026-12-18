<?php

namespace App\Services\Pdf;

use App\Services\Localization\Locales;
use NumberFormatter;

/**
 * A page with one line in every language the platform knows, each in its own script:
 * the fixture that shows every script font is embedded and shaped (Arabic joined,
 * Devanagari conjuncts, Thai marks, CJK).
 */
class ScriptSample
{
    public function __construct(private PdfFonts $fonts, private Locales $locales) {}

    public function html(): string
    {
        $languages = array_filter($this->locales->all(), fn (array $locale): bool => ! ($locale['pseudo'] ?? false));
        $fonts = array_values(array_unique(array_column($languages, 'font')));

        return view('pdf.scripts', [
            'locale' => 'en',
            'direction' => 'ltr',
            'title' => 'Every script',
            'fonts' => $this->fonts->css($fonts),
            'families' => $this->fonts->families($fonts) ?: 'sans-serif',
            'lines' => array_map(fn (string $code, array $locale): array => [
                'code' => $code,
                'direction' => $locale['direction'],
                // The language's name in itself, then digits and a date in its own style.
                'text' => $locale['native'].' — '.$this->sampleNumber($code),
            ], array_keys($languages), $languages),
        ])->render();
    }

    private function sampleNumber(string $code): string
    {
        return (string) (new NumberFormatter($code, NumberFormatter::DECIMAL))->format(1234567.89);
    }
}
