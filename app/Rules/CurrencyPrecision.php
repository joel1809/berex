<?php

namespace App\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

/**
 * An amount cannot be finer than the smallest unit of the currency (no centimes in FCFA),
 * otherwise a balance would be left that no payment could ever settle.
 */
class CurrencyPrecision implements ValidationRule
{
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (! is_numeric($value)) {
            return;
        }

        $decimals = (int) config('berex.currency_decimals');
        $scaled = (float) $value * 10 ** $decimals;

        if (abs($scaled - round($scaled)) > 1e-6) {
            $fail($decimals === 0
                ? 'Le champ :attribute doit être un montant sans centimes.'
                : "Le champ :attribute ne peut pas avoir plus de {$decimals} décimale(s).");
        }
    }
}
