<?php

namespace App\Models\Central;

use Carbon\CarbonImmutable;
use Database\Factories\Central\PlanFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * A plan institutes can subscribe to. Prices are in cents; everything here is data.
 *
 * @property int $id
 * @property string $name
 * @property string $slug
 * @property string|null $description
 * @property int $price_per_student_year
 * @property int $minimum_monthly_price
 * @property string $currency
 * @property list<string> $billing_intervals
 * @property int $trial_days
 * @property bool $is_public
 * @property int $sort_order
 * @property CarbonImmutable|null $created_at
 * @property CarbonImmutable|null $updated_at
 */
#[Fillable(['name', 'slug', 'description', 'price_per_student_year', 'minimum_monthly_price', 'currency', 'billing_intervals', 'trial_days', 'is_public', 'sort_order'])]
class Plan extends Model
{
    /** @use HasFactory<PlanFactory> */
    use HasFactory;

    protected $connection = 'central';

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'price_per_student_year' => 'integer',
            'minimum_monthly_price' => 'integer',
            'billing_intervals' => 'array',
            'trial_days' => 'integer',
            'is_public' => 'boolean',
            'sort_order' => 'integer',
        ];
    }

    /**
     * @return HasMany<PlanFeature, $this>
     */
    public function features(): HasMany
    {
        return $this->hasMany(PlanFeature::class);
    }
}
