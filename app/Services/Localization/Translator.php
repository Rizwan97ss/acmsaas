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
 * Laravel's own texts (validation.required) are looked up by their English text too, so one
 * file per language holds everything.
 *
 * The English text is the key. Where one English word needs several translations, add a
 * context after a bar: "Mark|verb". The bar and what follows is never shown.
 */
class Translator extends BaseTranslator
{
    /** validation.required, validation.custom.email.unique, package::file.key */
    public const string GROUP_KEY = '/^([\w-]+::)?[\w-]+(\.[\w*-]+)+$/';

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
            // The institute's own wording first. Resolved per call: it is scoped to the request.
            $line = app(TranslationOverrides::class)->for($candidate)[$key] ?? $this->loaded['*']['*'][$candidate][$key] ?? null;

            if (is_string($line) && $line !== '') {
                return $this->render($line, $replace, $candidate);
            }
        }

        $source = app(Locales::class)->source();
        $line = preg_match(self::GROUP_KEY, $key) === 1 ? parent::get($key, [], $source, false) : $key;

        return match (true) {
            is_array($line) => $this->translateAll($line, $locale, $fallback),
            // Nothing has this key, so the key itself is the English text.
            $line === $key => $this->render(self::sourceText($key), $replace, $source),
            default => $this->get($line, $replace, $locale, $fallback),
        };
    }

    /**
     * @param  array<array-key, mixed>  $lines
     * @return array<array-key, mixed>
     */
    private function translateAll(array $lines, string $locale, bool $fallback): array
    {
        return array_map(fn (mixed $line): mixed => match (true) {
            is_array($line) => $this->translateAll($line, $locale, $fallback),
            is_string($line) && $line !== '' => $this->get($line, [], $locale, $fallback),
            default => $line,
        }, $lines);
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
