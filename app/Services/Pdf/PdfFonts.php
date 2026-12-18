<?php

namespace App\Services\Pdf;

use Illuminate\Support\Facades\File;

/**
 * The script fonts the browser uses (resources/css/fonts, built by Vite), for a PDF:
 * the same @font-face rules with file:// URLs, so Chromium embeds the fonts without a
 * web server. Chinese, Japanese and Korean stay split by unicode-range, so only the
 * characters in the document are embedded.
 */
class PdfFonts
{
    /**
     * @param  list<string>  $keys  Font keys from config/locales.php.
     */
    public function css(array $keys): string
    {
        $manifest = public_path('build/manifest.json');

        if (! File::exists($manifest)) {
            return '';
        }

        /** @var array<string, array{file?: string}> $entries */
        $entries = (array) json_decode((string) File::get($manifest), true);
        $css = '';

        foreach (array_unique($keys) as $key) {
            $file = $entries["resources/css/fonts/{$key}.css"]['file'] ?? null;

            if ($file === null || ! File::exists(public_path("build/{$file}"))) {
                continue;
            }

            // Every script's font for this document, not only the one <html data-font> names.
            $rules = (string) preg_replace('/(:root)?\[data-font=[^\]]*\]\{[^}]*\}/', '', (string) File::get(public_path("build/{$file}")));
            $css .= str_replace('url(/build/', 'url(file://'.public_path('build').'/', $rules)."\n";
        }

        return $css;
    }

    /**
     * The font families of the given keys, for a font-family list.
     *
     * @param  list<string>  $keys
     */
    public function families(array $keys): string
    {
        $families = [];

        foreach (array_unique($keys) as $key) {
            $path = resource_path("css/fonts/{$key}.css");

            if (File::exists($path) && preg_match("/--font-script:\s*'([^']+)'/", (string) File::get($path), $match) === 1) {
                $families[] = "'{$match[1]}'";
            }
        }

        return implode(', ', array_unique($families));
    }
}
