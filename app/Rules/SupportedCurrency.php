<?php

namespace App\Rules;

use App\Services\Finance\Money;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use ResourceBundle;

/**
 * An ISO 4217 currency the app can keep accounts in: one with no or two decimals.
 */
class SupportedCurrency implements ValidationRule
{
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        $code = strtoupper((string) $value);

        if (in_array($code, Money::UNSUPPORTED, true)) {
            $fail(__('Currencies with three decimals, such as {currency}, are not supported yet.', ['currency' => $code]));

            return;
        }

        if (ResourceBundle::create('en', 'ICUDATA-curr')?->get('Currencies')?->get($code) === null) {
            $fail(__('Enter a three-letter currency code, such as USD or PKR.'));
        }
    }
}
