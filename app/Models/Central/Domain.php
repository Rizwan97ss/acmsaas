<?php

namespace App\Models\Central;

use App\Multitenancy\TenantResolver;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;

/**
 * A host name that reaches one tenant (its subdomain or a custom domain).
 *
 * @property int $id
 * @property string $tenant_id
 * @property string $domain
 * @property bool $is_primary
 * @property CarbonImmutable|null $verified_at
 * @property string|null $verification_token
 * @property CarbonImmutable|null $created_at
 * @property CarbonImmutable|null $updated_at
 */
#[Fillable(['tenant_id', 'domain', 'is_primary'])]
#[Hidden(['verification_token'])]
class Domain extends Model
{
    protected $connection = 'central';

    protected static function booted(): void
    {
        // We own every name below the base domain, so those need no proof.
        static::creating(function (Domain $domain): void {
            if ($domain->verified_at === null && Str::endsWith($domain->domain, '.'.config('multitenancy.base_domain'))) {
                $domain->verified_at = CarbonImmutable::now();
            }
        });
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return ['is_primary' => 'boolean', 'verified_at' => 'datetime'];
    }

    /**
     * Host names are stored in one form, lower case without a trailing dot.
     *
     * @return Attribute<string, string>
     */
    protected function domain(): Attribute
    {
        return Attribute::set(fn (string $value): string => app(TenantResolver::class)->normalise($value));
    }

    /**
     * @return BelongsTo<Tenant, $this>
     */
    public function tenant(): BelongsTo
    {
        return $this->belongsTo(Tenant::class);
    }
}
