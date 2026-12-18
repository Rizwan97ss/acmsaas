<?php

namespace App\Services\Pdf;

use App\Services\Pdf\Contracts\PdfRenderer;

/**
 * For tests: keeps what it was asked to render and returns a tiny stand-in PDF.
 */
class FakePdfRenderer implements PdfRenderer
{
    /** @var list<array{html: string, options: array<string, mixed>}> */
    public array $rendered = [];

    public function render(string $html, array $options = []): string
    {
        $this->rendered[] = ['html' => $html, 'options' => $options];

        return "%PDF-1.4\n% fake\n%%EOF\n";
    }

    public function lastHtml(): ?string
    {
        return $this->rendered === [] ? null : $this->rendered[array_key_last($this->rendered)]['html'];
    }
}
