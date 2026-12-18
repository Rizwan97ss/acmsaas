<?php

namespace App\Concerns;

use App\Services\Localization\NameOrder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;

/**
 * `full_name` accessor for models with first_name / last_name columns, in the order the
 * school writes names (setting localization.name_order).
 *
 * @mixin Model
 */
trait HasFullName
{
    /**
     * @return Attribute<string, never>
     */
    protected function fullName(): Attribute
    {
        return Attribute::get(fn (): string => app(NameOrder::class)->join((string) $this->first_name, (string) $this->last_name, isset($this->school_id) ? (int) $this->school_id : null));
    }
}
