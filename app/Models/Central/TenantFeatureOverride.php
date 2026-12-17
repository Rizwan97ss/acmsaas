<?php

namespace App\Models\Central;

use Carbon\CarbonImmutable;
use Database\Factories\Central\TenantFeatureOverrideFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * A module or limit granted to one tenant, on top of its plan. Null columns follow the plan.
 *
 * @property int $id
 * @property string $tenant_id
 * @property string $feature
 * @property bool|null $is_enabled
 * @property int|null $limit_value
 * @property string|null $reason
 * @property int|null $created_by
 * @property CarbonImmutable|null $expires_at
 * @property CarbonImmutable|null $created_at
 * @property CarbonImmutable|null $updated_at
 */
#[Fillable(['tenant_id', 'feature', 'is_enabled', 'limit_value', 'reason', 'created_by', 'expires_at'])]
class TenantFeatureOverride extends Model
{
    /** @use HasFactory<TenantFeatureOverrideFactory> */
    use HasFactory;

    protected $connection = 'central';

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'is_enabled' => 'boolean',
            'limit_value' => 'integer',
            'expires_at' => 'datetime',
        ];
    }

    /**
     * @return BelongsTo<Tenant, $this>
     */
    public function tenant(): BelongsTo
    {
        return $this->belongsTo(Tenant::class);
    }
}
