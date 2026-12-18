<?php

namespace App\Console\Commands\Localization;

use App\Services\Pdf\Contracts\PdfRenderer;
use App\Services\Pdf\ScriptSample;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Storage;
use Throwable;

/**
 * Checks the PDF setup on a server: Chromium found, every script's font embedded.
 * Open the file and look: every line must show letters, not boxes.
 */
#[Signature('pdf:sample {--html : Write the HTML instead of the PDF}')]
#[Description('Make a PDF with one line in every supported script, to check PDF fonts')]
class RenderPdfSample extends Command
{
    public function handle(ScriptSample $sample, PdfRenderer $renderer): int
    {
        $html = $sample->html();

        if ($this->option('html')) {
            Storage::disk('local')->put('pdf-sample.html', $html);
            $this->components->info('Written to '.Storage::disk('local')->path('pdf-sample.html'));

            return self::SUCCESS;
        }

        try {
            Storage::disk('local')->put('pdf-sample.pdf', $renderer->render($html));
        } catch (Throwable $exception) {
            $this->components->error('The PDF could not be made: '.$exception->getMessage());

            return self::FAILURE;
        }

        $this->components->info('Written to '.Storage::disk('local')->path('pdf-sample.pdf'));

        return self::SUCCESS;
    }
}
