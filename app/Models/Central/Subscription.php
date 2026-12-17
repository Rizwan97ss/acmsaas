<?php

namespace App\Models\Central;

use Carbon\CarbonImmutable;
use Database\Factories\Central\SubscriptionFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * What a tenant pays for. Prices (cents) are copied from the plan when agreed.
 *
 * @property int $id
 * @property string $tenant_id
 * @property int $plan_id
 * @property string $status
 * @property string $billing_interval
 * @property int $quantity
 * @property int $unit_price
 * @property int $minimum_price
 * @property string $currency
 * @property CarbonImmutable|null $current_period_start
 * @property CarbonImmutable|null $current_period_end
 * @property CarbonImmutable|null $trial_ends_at
 * @property CarbonImmutable|null $cancel_at
 * @property CarbonImmutable|null $cancelled_at
 * @property string|null $gateway
 * @property string|null $gateway_customer_id
 * @property string|null $gateway_subscription_id
 * @property CarbonImmutable|null $created_at
 * @property CarbonImmutable|null $updated_at
 */
#[Fillable(['tenant_id', 'plan_id', 'status', 'billing_interval', 'quantity', 'unit_price', 'minimum_price', 'currency', 'current_period_start', 'current_period_end', 'trial_ends_at', 'cancel_at', 'cancelled_at', 'gateway', 'gateway_customer_id', 'gateway_subscription_id'])]
class Subscription extends Model
{
    /** @use HasFactory<SubscriptionFactory> */
    use HasFactory;

    protected $connection = 'central';

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'quantity' => 'integer',
            'unit_price' => 'integer',
            'minimum_price' => 'integer',
            'current_period_start' => 'datetime',
            'current_period_end' => 'datetime',
            'trial_ends_at' => 'datetime',
            'cancel_at' => 'datetime',
            'cancelled_at' => 'datetime',
        ];
    }

    /**
     * @return BelongsTo<Tenant, $this>
     */
    public function tenant(): BelongsTo
    {
        return $this->belongsTo(Tenant::class);
    }

    /**
     * @return BelongsTo<Plan, $this>
     */
    public function plan(): BelongsTo
    {
        return $this->belongsTo(Plan::class);
    }

    /**
     * @return HasMany<BillingInvoice, $this>
     */
    public function invoices(): HasMany
    {
        return $this->hasMany(BillingInvoice::class);
    }
}
