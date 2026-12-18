<?php

namespace App\Services\Localization;

/**
 * The languages in config/locales.php and how they relate. Holds no state.
 *
 * @phpstan-type Locale array{name: string, native: string, direction: 'ltr'|'rtl', script: string, font: string, plural: string, base: string|null, status: string, tier: string, pseudo?: bool}
 */
class Locales
{
    /**
     * @return array<string, Locale>
     */
    public function all(): array
    {
        return config('locales.supported');
    }

    public function source(): string
    {
        return config('locales.source');
    }

    /**
     * Languages people can choose: switched on, and translated.
     *
     * @return array<string, Locale>
     */
    public function available(): array
    {
        return array_filter($this->all(), $this->isAvailable(...), ARRAY_FILTER_USE_KEY);
    }

    public function isAvailable(string $code): bool
    {
        $locale = $this->all()[$code] ?? null;

        if ($locale === null || $locale['status'] === 'disabled' || (($locale['pseudo'] ?? false) && ! config('locales.pseudo'))) {
            return false;
        }

        // A variant only holds what differs, so its base language is enough.
        return $code === $this->source() || is_file(lang_path("{$code}.json"))
            || ($locale['base'] !== null && $this->isAvailable($locale['base']));
    }

    /**
     * Where to look for a text, in order: the language, its base, the school's language
     * (and its base), then the source language.
     *
     * @return non-empty-list<string>
     */
    public function chain(string $code, ?string $schoolDefault = null): array
    {
        $all = $this->all();
        $chain = [$code, $all[$code]['base'] ?? null, $schoolDefault, $all[$schoolDefault ?? '']['base'] ?? null, $this->source()];

        return array_values(array_unique(array_filter($chain))) ?: [$this->source()];
    }

    public function direction(string $code): string
    {
        return $this->all()[$code]['direction'] ?? 'ltr';
    }

    /**
     * The font key of a language's script: a stylesheet in resources/css/fonts.
     */
    public function font(string $code): string
    {
        return $this->all()[$code]['font'] ?? 'latin';
    }

    /**
     * The best available language for what a browser asks for, most wanted first.
     *
     * @param  list<string>  $wanted
     */
    public function negotiate(array $wanted): ?string
    {
        foreach ($wanted as $tag) {
            $code = $this->match($tag);

            if ($code !== null) {
                return $code;
            }
        }

        return null;
    }

    /**
     * Options for a settings form.
     *
     * @return array<string, string>
     */
    public function options(): array
    {
        return array_map(fn (array $locale): string => $locale['native'], $this->available());
    }

    /**
     * What every page needs to know about languages.
     *
     * @return array{current: string, direction: string, font: string, chain: list<string>, available: list<array{code: string, name: string, native: string, direction: string, beta: bool}>}
     */
    public function forPage(string $current, ?string $schoolDefault): array
    {
        $available = $this->available();

        return [
            'current' => $current,
            'direction' => $this->direction($current),
            'font' => $this->font($current),
            'chain' => $this->chain($current, $schoolDefault),
            'available' => array_map(fn (string $code, array $locale): array => [
                'code' => $code,
                'name' => $locale['name'],
                'native' => $locale['native'],
                'direction' => $locale['direction'],
                'beta' => $locale['status'] === 'beta',
            ], array_keys($available), $available),
        ];
    }

    private function match(string $tag): ?string
    {
        $codes = array_change_key_case(array_combine(array_keys($this->all()), array_keys($this->all())));
        $aliases = array_change_key_case(config('locales.aliases'));
        $tag = strtolower(str_replace('_', '-', $tag));

        while ($tag !== '') {
            $code = $codes[$tag] ?? $aliases[$tag] ?? null;

            // Known but not offered: its base will do, a sibling will not (zh-TW is not zh-CN).
            if ($code !== null) {
                $base = $this->all()[$code]['base'];

                return match (true) {
                    $this->isAvailable($code) => $code,
                    $base !== null && $this->isAvailable($base) => $base,
                    default => null,
                };
            }

            $tag = str_contains($tag, '-') ? substr($tag, 0, (int) strrpos($tag, '-')) : '';
        }

        return null;
    }
}
