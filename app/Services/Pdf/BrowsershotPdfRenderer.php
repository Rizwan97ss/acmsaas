<?php

namespace App\Services\Pdf;

use App\Services\Pdf\Contracts\PdfRenderer;
use Spatie\Browsershot\Browsershot;

/**
 * Renders with headless Chromium through Puppeteer. The server needs Node, the
 * `puppeteer` package (services.pdf.node_modules) and a Chromium (services.pdf.chrome).
 */
class BrowsershotPdfRenderer implements PdfRenderer
{
    public function render(string $html, array $options = []): string
    {
        $margin = $options['margin_mm'] ?? 0;
        $browser = Browsershot::html($html)
            ->format($options['format'] ?? 'A4')
            ->landscape($options['landscape'] ?? false)
            ->margins($margin, $margin, $margin, $margin)
            ->showBackground()
            ->waitUntilNetworkIdle()
            ->timeout((int) config('services.pdf.timeout', 60));

        if (config('services.pdf.node_modules')) {
            $browser->setNodeModulePath((string) config('services.pdf.node_modules'));
        }

        if (config('services.pdf.chrome')) {
            $browser->setChromePath((string) config('services.pdf.chrome'));
        }

        if (config('services.pdf.node')) {
            $browser->setNodeBinary((string) config('services.pdf.node'));
        }

        // Chromium's sandbox needs privileges a container often lacks.
        if (config('services.pdf.no_sandbox')) {
            $browser->noSandbox();
        }

        return $browser->pdf();
    }
}
