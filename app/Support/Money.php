<?php

namespace App\Support;

class Money
{
    /**
     * Format an amount with the configured currency, e.g. "12 500 FCFA".
     */
    public static function format(float|int|string|null $amount): string
    {
        $decimals = config('berex.currency_decimals');

        return number_format((float) $amount, $decimals, ',', ' ').' '.config('berex.currency');
    }
}
