<?php

namespace App\Services\Localization;

use Illuminate\Translation\Translator as BaseTranslator;
use MessageFormatter;
use Stringable;

/**
 * Laravel's translator with two additions for lang/{locale}.json, the files shared with
 * the frontend:
 *
 * - Texts follow the whole fallback chain (Laravel only looks in the one JSON file).
 * - Texts may be ICU messages: "{count, plural, one {# book} other {# books}}".
 *
 * The English text is the key. Where one English word needs several translations, add a
 * context after a bar: "Mark|verb". The bar and what follows is never shown.
 */
class Translator extends BaseTranslator
{
    private const string PLACEHOLDER = '/\{\s*[A-Za-z_]\w*\s*[,}]/';

    /**
     * @param  string  $key
     * @param  array<string, mixed>  $replace
     * @param  string|null  $locale
     * @param  bool  $fallback
     * @return string|array<array-key, mixed>
     */
    public function get($key, array $replace = [], $locale = null, $fallback = true)
    {
        $locale = $locale ?: $this->locale;
        $chain = $fallback ? app(Locales::class)->chain($locale, app(LocaleContext::class)->schoolDefault) : [$locale];

        foreach ($chain as $candidate) {
            $this->load('*', '*', $candidate);
            $line = $this->loaded['*']['*'][$candidate][$key] ?? null;

            if (is_string($line) && $line !== '') {
                return $this->render($line, $replace, $candidate);
            }
        }

        $line = parent::get($key, $replace, $locale, $fallback);

        // Nothing has this key, so the key itself is the English text.
        return is_string($line) && $line === $this->makeReplacements($key, $replace)
            ? $this->render(self::sourceText($key), $replace, app(Locales::class)->source())
            : $line;
    }

    /**
     * The English text of a key: without its context.
     */
    public static function sourceText(string $key): string
    {
        return (string) preg_replace('/(?<=\S)\|[a-z][a-z ]*$/', '', $key);
    }

    /**
     * @param  array<string, mixed>  $values
     */
    private function render(string $line, array $values, string $locale): string
    {
        if (preg_match(self::PLACEHOLDER, $line) !== 1) {
            return $this->makeReplacements($line, $values);
        }

        // As strings, so that plain numbers (an invoice id) are not given separators.
        $arguments = array_map(
            fn (mixed $value): string => is_scalar($value) || $value instanceof Stringable ? (string) $value : '',
            $values,
        );
        $formatted = MessageFormatter::formatMessage(app(Locales::class)->all()[$locale]['plural'] ?? $locale, $line, $arguments);

        // A broken translation must not break the page.
        return $formatted === false ? $line : $formatted;
    }
}
