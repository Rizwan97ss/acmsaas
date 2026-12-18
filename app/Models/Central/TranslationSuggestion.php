<?php

namespace App\Models\Central;

use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * A better wording someone suggested for a machine-translated language.
 * status: pending → approved or rejected → applied (written to lang/{locale}.json by
 * php artisan lang:apply-suggestions).
 *
 * @property int $id
 * @property string|null $tenant_id
 * @property string $locale
 * @property string|null $key
 * @property string|null $key_hash
 * @property string $shown_text
 * @property string $suggestion
 * @property string|null $page
 * @property string $status
 * @property int|null $reviewed_by
 * @property CarbonImmutable|null $reviewed_at
 * @property CarbonImmutable|null $created_at
 * @property CarbonImmutable|null $updated_at
 */
#[Fillable(['tenant_id', 'locale', 'key', 'key_hash', 'shown_text', 'suggestion', 'page'])]
class TranslationSuggestion extends Model
{
    protected $connection = 'central';

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return ['reviewed_at' => 'immutable_datetime'];
    }

    /**
     * @return BelongsTo<Tenant, $this>
     */
    public function tenant(): BelongsTo
    {
        return $this->belongsTo(Tenant::class);
    }

    /**
     * @return BelongsTo<PlatformAdmin, $this>
     */
    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(PlatformAdmin::class, 'reviewed_by');
    }
}
