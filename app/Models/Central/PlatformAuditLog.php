<?php

namespace App\Models\Central;

use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;

/**
 * A record of what a platform admin did (tenant created, suspended, deleted...).
 *
 * @property int $id
 * @property int|null $platform_admin_id
 * @property string $event
 * @property string|null $tenant_id
 * @property array<string, mixed>|null $properties
 * @property string|null $ip_address
 * @property string|null $user_agent
 * @property string|null $target_type
 * @property string|null $target_id
 * @property CarbonImmutable|null $created_at
 */
#[Fillable(['platform_admin_id', 'event', 'tenant_id', 'properties', 'ip_address', 'user_agent', 'target_type', 'target_id'])]
class PlatformAuditLog extends Model
{
    public const UPDATED_AT = null;

    protected $connection = 'central';

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return ['properties' => 'array'];
    }

    /**
     * @return BelongsTo<PlatformAdmin, $this>
     */
    public function admin(): BelongsTo
    {
        return $this->belongsTo(PlatformAdmin::class, 'platform_admin_id');
    }

    /**
     * @param  array<string, mixed>  $properties
     * @param  Model|null  $target  What was acted on; the tenant unless given.
     */
    public static function record(string $event, ?Tenant $tenant = null, array $properties = [], ?Model $target = null): self
    {
        $target ??= $tenant;
        $admin = auth('platform')->user();

        return self::query()->create([
            'platform_admin_id' => $admin instanceof PlatformAdmin ? $admin->id : null,
            'event' => $event,
            'tenant_id' => $tenant?->id,
            'properties' => $properties === [] ? null : $properties,
            'ip_address' => request()->ip(),
            'user_agent' => Str::limit((string) request()->userAgent(), 500, '') ?: null,
            'target_type' => $target === null ? null : Str::snake(class_basename($target)),
            'target_id' => $target === null ? null : (string) $target->getKey(),
        ]);
    }
}
