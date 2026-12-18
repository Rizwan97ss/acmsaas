<?php

namespace App\Services\Localization;

use App\Services\Localization\Contracts\MachineTranslator;
use Illuminate\Support\Facades\Http;
use RuntimeException;

/**
 * DeepL's API (services.translation.deepl). Placeholders travel as <x>…</x> tags that
 * DeepL leaves alone. Other services with a similar API can follow this one.
 */
class DeepLTranslator implements MachineTranslator
{
    public function translate(array $texts, string $to): array
    {
        $key = config('services.translation.deepl.key');

        if (! is_string($key) || $key === '') {
            throw new RuntimeException('Set DEEPL_API_KEY to translate with DeepL.');
        }

        $response = Http::withHeaders(['Authorization' => "DeepL-Auth-Key {$key}"])
            ->timeout(60)
            ->post(rtrim((string) config('services.translation.deepl.url'), '/').'/v2/translate', [
                'text' => $texts,
                'source_lang' => 'EN',
                'target_lang' => $this->target($to),
                'tag_handling' => 'xml',
                'ignore_tags' => ['x'],
                'preserve_formatting' => true,
            ]);

        if (! $response->successful()) {
            throw new RuntimeException("DeepL refused {$to}: HTTP {$response->status()}");
        }

        return array_values(array_map(fn (array $translation): string => (string) $translation['text'], (array) $response->json('translations')));
    }

    /**
     * Our code as DeepL names it: pt-BR → PT-BR, zh-Hans → ZH-HANS, ar → AR.
     */
    private function target(string $locale): string
    {
        return in_array($locale, ['pt-BR', 'pt-PT', 'en-GB', 'en-US', 'zh-Hans', 'zh-Hant'], true)
            ? strtoupper($locale)
            : strtoupper(explode('-', $locale)[0]);
    }
}
