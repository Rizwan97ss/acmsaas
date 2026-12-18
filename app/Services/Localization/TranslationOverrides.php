<?php

namespace App\Services\Localization;

use App\Models\TranslationOverride;
use App\Multitenancy\TenantManager;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Schema;

/**
 * The institute's own wordings, laid over the shared translation files for PHP and React.
 *
 * Octane: scoped, so what one request read is gone before the next; across requests they
 * are kept in the cache, which has a prefix per tenant. Nothing outside a tenant (the
 * platform console) has overrides.
 */
class TranslationOverrides
{
    /** @var array<string, array<string, string>> locale => key => text, for this request */
    private array $loaded = [];

    public function __construct(private TenantManager $tenants) {}

    /**
     * @return array<string, string> key => text
     */
    public function for(string $locale): array
    {
        if ($this->tenants->current() === null) {
            return [];
        }

        return $this->loaded[$locale] ??= Cache::remember(self::cacheKey($locale), 3600, fn (): array => Schema::hasTable('translation_overrides')
            ? TranslationOverride::query()->where('locale', $locale)->pluck('text', 'key')->all()
            : []);
    }

    /**
     * For the page: the overrides of each language in a fallback chain.
     *
     * @param  list<string>  $chain
     * @return array<string, array<string, string>>
     */
    public function forChain(array $chain): array
    {
        return array_filter(array_combine($chain, array_map($this->for(...), $chain)));
    }

    public function forget(string $locale): void
    {
        unset($this->loaded[$locale]);
        Cache::forget(self::cacheKey($locale));
    }

    private static function cacheKey(string $locale): string
    {
        return "translation-overrides:{$locale}";
    }
}
