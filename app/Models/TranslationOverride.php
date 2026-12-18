<?php

namespace App\Models;

use App\Concerns\Auditable;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

/**
 * The institute's own wording for one text in one language. Read through
 * App\Services\Localization\TranslationOverrides, which caches them.
 *
 * @property int $id
 * @property string $locale
 * @property string $key
 * @property string $key_hash
 * @property string $text
 * @property int|null $updated_by
 * @property CarbonImmutable|null $created_at
 * @property CarbonImmutable|null $updated_at
 */
#[Fillable(['locale', 'key', 'key_hash', 'text', 'updated_by'])]
class TranslationOverride extends Model
{
    use Auditable;

    public static function hashOf(string $key): string
    {
        return hash('sha256', $key);
    }
}
