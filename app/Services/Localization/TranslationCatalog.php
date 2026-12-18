<?php

namespace App\Services\Localization;

use Illuminate\Support\Facades\File;

/**
 * The shared translation files as data: every text (lang/en.json), what each language
 * has for it, and how complete each language is. Files only; overrides are separate.
 */
class TranslationCatalog
{
    /** @var array<string, array<string, string>> */
    private array $files = [];

    public function __construct(private Locales $locales) {}

    /**
     * Every key, in the order of lang/en.json.
     *
     * @return list<string>
     */
    public function keys(): array
    {
        return array_keys($this->file($this->locales->source()));
    }

    /**
     * What a language's own file says for each key (nothing borrowed from another).
     *
     * @return array<string, string>
     */
    public function file(string $locale): array
    {
        if (! isset($this->files[$locale])) {
            $path = lang_path("{$locale}.json");
            $decoded = File::exists($path) ? json_decode((string) File::get($path), true) : [];
            $this->files[$locale] = is_array($decoded) ? array_filter($decoded, fn (mixed $text): bool => is_string($text) && $text !== '') : [];
        }

        return $this->files[$locale];
    }

    /**
     * Share of the texts a language's file translates, 0–100. English is always complete.
     */
    public function completion(string $locale): float
    {
        $keys = $this->keys();

        if ($locale === $this->locales->source() || $keys === []) {
            return 100.0;
        }

        $file = $this->file($locale);
        $translated = count(array_filter($keys, fn (string $key): bool => isset($file[$key])));

        return round($translated / count($keys) * 100, 1);
    }

    /**
     * The key of a text as it appears on screen in a language, if one matches exactly.
     *
     * @param  array<string, string>  $overrides
     */
    public function keyOf(string $shown, string $locale, array $overrides = []): ?string
    {
        $shown = trim($shown);
        $texts = [...$this->file($locale), ...$overrides];
        $key = array_search($shown, $texts, true);

        if (is_string($key)) {
            return $key;
        }

        // Untranslated texts are shown in English.
        return in_array($shown, $this->keys(), true) ? $shown : null;
    }
}
