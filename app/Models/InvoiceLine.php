<?php

namespace App\Models;

use App\Concerns\BelongsToSchool;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property int $id
 * @property int $school_id
 * @property int $invoice_id
 * @property int|null $fee_item_id
 * @property string $description
 * @property int $amount
 * @property int $discount
 */
#[Fillable(['school_id', 'invoice_id', 'fee_item_id', 'description', 'amount', 'discount'])]
class InvoiceLine extends Model
{
    use BelongsToSchool;

    public $timestamps = false;

    protected static function booted(): void
    {
        // A line always belongs to the school of its parent, whatever school is active.
        static::creating(function (InvoiceLine $line): void {
            $line->school_id = (int) Invoice::query()->withoutGlobalScopes()->whereKey($line->invoice_id)->value('school_id');
        });
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'amount' => 'integer',
            'discount' => 'integer',
        ];
    }

    /**
     * @return BelongsTo<Invoice, $this>
     */
    public function invoice(): BelongsTo
    {
        return $this->belongsTo(Invoice::class);
    }
}
