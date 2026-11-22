<?php

namespace App\Http\Controllers;

use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Serves the current tenant's public files (e.g. school logos). Each tenant's public
 * disk is its own folder, so one tenant's host can never return another's files.
 */
class TenantFileController extends Controller
{
    public function __invoke(string $path): StreamedResponse
    {
        $path = str_replace('\\', '/', $path);

        abort_if($path === '' || Str::startsWith($path, '/') || Str::contains($path, ['..', "\0"]), 404);

        $disk = Storage::disk('public');
        abort_unless($disk->exists($path), 404);

        return $disk->response($path, null, [
            'Cache-Control' => 'public, max-age=3600',
            'X-Content-Type-Options' => 'nosniff',
            'Content-Security-Policy' => "default-src 'none'; img-src 'self'; style-src 'unsafe-inline'; sandbox",
        ]);
    }
}
