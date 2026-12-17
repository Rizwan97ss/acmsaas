<?php

namespace App\Models\Central;

use App\Enums\TenantStatus;
use Carbon\CarbonImmutable;
use Database\Factories\Central\TenantFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * An institute with its own database. Lives in the central database.
 *
 * The database credentials are encrypted at rest and never serialised.
 *
 * @property string $id
 * @property string $name
 * @property string $slug
 * @property TenantStatus $status
 * @property string|null $database Null until an application is approved and provisioned.
 * @property string|null $db_username
 * @property string|null $db_password
 * @property string $branches_mode
 * @property string|null $contact_name
 * @property string|null $contact_email
 * @property string|null $notes
 * @property CarbonImmutable|null $suspended_at
 * @property int|null $plan_id
 * @property CarbonImmutable|null $approved_at
 * @property int|null $approved_by
 * @property string|null $rejected_reason
 * @property CarbonImmutable|null $trial_ends_at
 * @property string|null $country
 * @property string|null $timezone
 * @property string|null $locale
 * @property string|null $currency
 * @property string $data_region
 * @property string|null $db_host Null means the central database's own host.
 * @property string|null $db_connection_template Reserved; not used yet.
 * @property string|null $signup_ip
 * @property array<string, mixed>|null $signup_meta Not encrypted: never put contact details here.
 * @property CarbonImmutable|null $last_activity_at
 * @property CarbonImmutable|null $deleted_at
 * @property CarbonImmutable|null $created_at
 * @property CarbonImmutable|null $updated_at
 * @property-read Domain|null $primaryDomain
 */
#[Fillable(['name', 'slug', 'status', 'database', 'branches_mode', 'contact_name', 'contact_email', 'notes', 'country', 'timezone', 'locale', 'currency'])]
#[Hidden(['database', 'db_username', 'db_password', 'db_host', 'db_connection_template', 'signup_ip', 'signup_meta'])]
class Tenant extends Model
{
    /** @use HasFactory<TenantFactory> */
    use HasFactory, HasUlids, SoftDeletes;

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
            'approved_at' => 'datetime',
            'trial_ends_at' => 'datetime',
            'last_activity_at' => 'datetime',
            'signup_meta' => 'array',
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

    /**
     * @return BelongsTo<Plan, $this>
     */
    public function plan(): BelongsTo
    {
        return $this->belongsTo(Plan::class);
    }

    public function hasDatabase(): bool
    {
        return $this->database !== null && $this->database !== '';
    }

    public function isActive(): bool
    {
        return $this->status === TenantStatus::Active;
    }

    /**
     * The address of the tenant's app, e.g. https://greenfield.academia-erp.com.
     */
    public function url(): string
    {
        $primary = $this->getRelationValue('primaryDomain');
        $domain = $primary instanceof Domain ? $primary->domain : $this->slug.'.'.config('multitenancy.base_domain');
        $scheme = parse_url((string) config('app.url'), PHP_URL_SCHEME) ?: 'https';

        return "{$scheme}://{$domain}";
    }
}
