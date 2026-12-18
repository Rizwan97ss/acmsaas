<?php

namespace App\Console\Commands\Localization;

use App\Models\Central\TranslationSuggestion;
use App\Services\Localization\MessageSyntax;
use App\Services\Localization\TranslationCatalog;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\File;

#[Signature('lang:apply-suggestions {--dry-run : List what would be written}')]
#[Description('Write approved wording suggestions into lang/*.json, to commit with the code')]
class ApplySuggestions extends Command
{
    public function handle(TranslationCatalog $catalog): int
    {
        $keys = array_flip($catalog->keys());
        $suggestions = TranslationSuggestion::query()->where('status', 'approved')->whereNotNull('key')->oldest('reviewed_at')->get();
        $files = [];
        $applied = [];

        foreach ($suggestions as $suggestion) {
            $key = (string) $suggestion->key;

            // The text may have left the code since, or lost a placeholder in review.
            if (! isset($keys[$key]) || MessageSyntax::arguments($suggestion->suggestion) !== MessageSyntax::arguments($key)) {
                $this->warn("Skipped #{$suggestion->id} ({$suggestion->locale}): \"{$key}\"");

                continue;
            }

            $files[$suggestion->locale] ??= $catalog->file($suggestion->locale);
            $files[$suggestion->locale][$key] = $suggestion->suggestion;
            $applied[] = $suggestion->id;
            $this->line("{$suggestion->locale}: \"{$key}\" → \"{$suggestion->suggestion}\"");
        }

        if ($this->option('dry-run') || $applied === []) {
            $this->info(count($applied).' suggestions to write.');

            return self::SUCCESS;
        }

        foreach ($files as $locale => $texts) {
            uksort($texts, fn (string $a, string $b): int => ($keys[$a] ?? PHP_INT_MAX) <=> ($keys[$b] ?? PHP_INT_MAX));
            File::put(lang_path("{$locale}.json"), json_encode((object) $texts, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR)."\n");
        }

        TranslationSuggestion::query()->whereKey($applied)->update(['status' => 'applied']);
        $this->info(count($applied).' suggestions written. Commit lang/ to ship them.');

        return self::SUCCESS;
    }
}
