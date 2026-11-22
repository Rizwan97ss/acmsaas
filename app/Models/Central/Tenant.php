<?php

namespace App\Models\Central;

use App\Enums\TenantStatus;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

/**
 * An institute with its own database. Lives in the central database.
 *
 * The database credentials are encrypted at rest and never serialised.
 *
 * @property string $id
 * @property string $name
 * @property string $slug
 * @property TenantStatus $status
 * @property string $database
 * @property string|null $db_username
 * @property string|null $db_password
 * @property string $branches_mode
 * @property string|null $contact_name
 * @property string|null $contact_email
 * @property string|null $notes
 * @property CarbonImmutable|null $suspended_at
 * @property CarbonImmutable|null $created_at
 * @property CarbonImmutable|null $updated_at
 * @property-read Domain|null $primaryDomain
 */
#[Fillable(['name', 'slug', 'status', 'database', 'branches_mode', 'contact_name', 'contact_email', 'notes'])]
#[Hidden(['database', 'db_username', 'db_password'])]
class Tenant extends Model
{
    use HasUlids;

    protected $connection = 'central';

    /**
     * @var array<string, mixed>
     */
    protected $attributes = [
        'status' => 'provisioning',
        'branches_mode' => 'single',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'status' => TenantStatus::class,
            'db_password' => 'encrypted',
            'suspended_at' => 'datetime',
        ];
    }

    /**
     * @return HasMany<Domain, $this>
     */
    public function domains(): HasMany
    {
        return $this->hasMany(Domain::class)->orderByDesc('is_primary')->orderBy('domain');
    }

    /**
     * @return HasOne<Domain, $this>
     */
    public function primaryDomain(): HasOne
    {
        return $this->hasOne(Domain::class)->where('is_primary', true);
    }

    public function isActive(): bool
    {
        return $this->status === TenantStatus::Active;
    }

    /**
     * The address of the tenant's app, e.g. https://greenfield.acmsaas.test.
     */
    public function url(): string
    {
        $primary = $this->getRelationValue('primaryDomain');
        $domain = $primary instanceof Domain ? $primary->domain : $this->slug.'.'.config('multitenancy.central_domains.0');
        $scheme = parse_url((string) config('app.url'), PHP_URL_SCHEME) ?: 'https';

        return "{$scheme}://{$domain}";
    }
}
