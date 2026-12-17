<?php

namespace App\Concerns;

use App\Services\Settings\SettingsService;
use Illuminate\Database\Eloquent\Model;

/**
 * Money records keep the currency they were made in (ISO 4217). Unless one is given, it is
 * the school's `localization.currency` setting.
 *
 * @mixin Model
 */
trait HasCurrency
{
    public static function bootHasCurrency(): void
    {
        static::creating(function (Model $model): void {
            $schoolId = $model->getAttribute('school_id');

            $model->setAttribute('currency', strtoupper((string) (
                $model->getAttribute('currency') ?: app(SettingsService::class)->get('localization.currency', $schoolId === null ? null : (int) $schoolId)
            )));
        });
    }
}
