<?php

namespace App\Console\Commands\Localization;

use App\Services\Localization\Contracts\MachineTranslator;
use App\Services\Localization\Locales;
use App\Services\Localization\MessageSyntax;
use App\Services\Localization\TranslationCatalog;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\File;
use MessageFormatter;

#[Signature('lang:translate
    {locale* : Languages to fill, e.g. es fr ar}
    {--limit= : Translate at most this many texts per language}
    {--budget= : Most characters to send in this run (default services.translation.budget)}
    {--dry-run : Count what would be sent, send nothing}')]
#[Description('Fill the missing texts of languages by machine translation, once, into lang/*.json')]
class TranslateMissing extends Command
{
    private const int BATCH = 40;

    public function handle(Locales $locales, TranslationCatalog $catalog): int
    {
        $budget = (int) ($this->option('budget') ?? config('services.translation.budget'));
        $limit = $this->option('limit') !== null ? (int) $this->option('limit') : null;
        $source = $catalog->file($locales->source());
        $sent = 0;

        foreach ((array) $this->argument('locale') as $code) {
            $code = (string) $code;
            $locale = $locales->all()[$code] ?? null;

            if ($locale === null || ($locale['pseudo'] ?? false) || $code === $locales->source()) {
                $this->error("{$code}: not a language to translate into");

                return self::FAILURE;
            }

            $texts = $catalog->file($code);
            $missing = array_slice(array_diff_key($source, $texts), 0, $limit, true);
            $characters = array_sum(array_map(mb_strlen(...), $missing));

            if ($this->option('dry-run')) {
                $this->line(sprintf('%s: %d texts, %d characters', $code, count($missing), $characters));

                continue;
            }

            $done = 0;

            foreach (array_chunk($missing, self::BATCH, true) as $batch) {
                $size = array_sum(array_map(mb_strlen(...), $batch));

                if ($sent + $size > $budget) {
                    $this->warn("Budget of {$budget} characters reached; run again to continue.");
                    $this->save($code, $texts);

                    return self::SUCCESS;
                }

                foreach ($this->translate($batch, $code) as $key => $text) {
                    $texts[$key] = $text;
                    $done++;
                }

                $sent += $size;
            }

            $this->save($code, $texts);
            $this->info(sprintf('%s: %d texts translated', $code, $done));
        }

        return self::SUCCESS;
    }

    /**
     * Sends only the words of each message: its ICU syntax and placeholders stay as they are.
     * A translation that breaks the message or drops a placeholder is left out.
     *
     * @param  array<string, string>  $messages
     * @return array<string, string>
     */
    private function translate(array $messages, string $code): array
    {
        $segments = [];

        foreach ($messages as $message) {
            MessageSyntax::mapText($message, function (string $text) use (&$segments): string {
                $segments[] = $text;

                return $text;
            });
        }

        $wanted = array_values(array_filter($segments, fn (string $text): bool => preg_match('/\pL/u', $text) === 1));
        $translated = $wanted === [] ? [] : app(MachineTranslator::class)->translate(array_map($this->protect(...), $wanted), $code);
        $byText = [];

        foreach ($wanted as $index => $text) {
            $byText[$text] = $this->restore($translated[$index] ?? $text);
        }

        $result = [];

        foreach ($messages as $key => $message) {
            $text = MessageSyntax::mapText($message, fn (string $text): string => $byText[$text] ?? $text);

            if (MessageSyntax::arguments($text) === MessageSyntax::arguments($message) && MessageFormatter::formatMessage($code, $text, []) !== false) {
                $result[$key] = $text;
            }
        }

        return $result;
    }

    /**
     * Escape the text for the XML the service reads, and mark :placeholders and HTML
     * entities such as &laquo; to keep.
     */
    private function protect(string $text): string
    {
        $escaped = htmlspecialchars($text, ENT_NOQUOTES | ENT_XML1);

        return (string) preg_replace(['/(?<![\w:]):[A-Za-z]\w*/', '/&amp;[A-Za-z]+;/'], '<x>$0</x>', $escaped);
    }

    private function restore(string $text): string
    {
        return htmlspecialchars_decode((string) preg_replace('/<x>([^<]*)<\/x>/', '$1', $text), ENT_NOQUOTES | ENT_XML1);
    }

    /**
     * @param  array<string, string>  $texts
     */
    private function save(string $code, array $texts): void
    {
        // In the order of lang/en.json, so the files compare line by line.
        $order = array_flip(app(TranslationCatalog::class)->keys());
        uksort($texts, fn (string $a, string $b): int => ($order[$a] ?? PHP_INT_MAX) <=> ($order[$b] ?? PHP_INT_MAX));

        File::put(lang_path("{$code}.json"), json_encode((object) $texts, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR)."\n");
    }
}
