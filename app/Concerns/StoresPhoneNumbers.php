<?php

namespace App\Concerns;

use App\Services\Localization\PhoneNumbers;
use Illuminate\Database\Eloquent\Model;

/**
 * Saves phone numbers in E.164 form (+923001234567) when they can be read as numbers,
 * a local number as one of the school's country. Works with encrypted attributes.
 *
 * @mixin Model
 */
trait StoresPhoneNumbers
{
    /**
     * The attributes that hold phone numbers.
     *
     * @return list<string>
     */
    protected function phoneAttributes(): array
    {
        return ['phone'];
    }

    public static function bootStoresPhoneNumbers(): void
    {
        static::saving(function (self $model): void {
            foreach ($model->phoneAttributes() as $attribute) {
                if ($model->isDirty($attribute)) {
                    $value = $model->getAttribute($attribute);
                    $model->setAttribute($attribute, app(PhoneNumbers::class)->normalize(is_string($value) ? $value : null));
                }
            }
        });
    }
}
