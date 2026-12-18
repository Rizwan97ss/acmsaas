<?php

namespace App\Services\Pdf\Contracts;

/**
 * Turns a complete HTML document into a PDF. Drivers: Browsershot (headless Chromium,
 * the default) and a fake for tests; a Gotenberg driver can be added behind the same
 * interface. Slow: call it from a queued job, never during a request.
 */
interface PdfRenderer
{
    /**
     * @param  string  $html  A whole document; fonts and images as file:// URLs or data URIs.
     * @param  array{format?: string, landscape?: bool, margin_mm?: int}  $options
     * @return string The PDF's bytes.
     */
    public function render(string $html, array $options = []): string;
}
