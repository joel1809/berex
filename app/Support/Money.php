<?php

namespace App\Support;

class Money
{
    /**
     * Largest amount the database can store (decimal columns of 12 digits, 2 of them after the point).
     */
    public const MAX = 9999999999.99;

    /**
     * Format an amount with the configured currency, e.g. "12 500 FCFA".
     */
    public static function format(float|int|string|null $amount): string
    {
        $decimals = config('berex.currency_decimals');

        return number_format((float) $amount, $decimals, ',', ' ').' '.config('berex.currency');
    }

    /**
     * Smallest amount of the currency, as the step of an amount input ("1" for FCFA, "0.01" with two decimals).
     */
    public static function step(): string
    {
        $decimals = (int) config('berex.currency_decimals');

        return $decimals === 0 ? '1' : '0.'.str_repeat('0', $decimals - 1).'1';
    }
}
