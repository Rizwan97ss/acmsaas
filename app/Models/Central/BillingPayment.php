<?php

namespace App\Models\Central;

use Carbon\CarbonImmutable;
use Database\Factories\Central\BillingPaymentFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Money received from a tenant, in cents: through a gateway, or recorded by an admin.
 *
 * @property int $id
 * @property string|null $tenant_id
 * @property int $billing_invoice_id
 * @property int $amount
 * @property string $currency
 * @property string $method
 * @property string $status
 * @property string|null $reference
 * @property string|null $notes
 * @property int|null $recorded_by
 * @property string|null $gateway
 * @property string|null $gateway_payment_id
 * @property CarbonImmutable|null $paid_at
 * @property CarbonImmutable|null $created_at
 * @property CarbonImmutable|null $updated_at
 */
#[Fillable(['tenant_id', 'billing_invoice_id', 'amount', 'currency', 'method', 'status', 'reference', 'notes', 'recorded_by', 'gateway', 'gateway_payment_id', 'paid_at'])]
class BillingPayment extends Model
{
    /** @use HasFactory<BillingPaymentFactory> */
    use HasFactory;

    protected $connection = 'central';

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'amount' => 'integer',
            'paid_at' => 'datetime',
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
     * @return BelongsTo<BillingInvoice, $this>
     */
    public function invoice(): BelongsTo
    {
        return $this->belongsTo(BillingInvoice::class, 'billing_invoice_id');
    }
}
