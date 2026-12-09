<?php

namespace App\Enums;

/**
 * Where the company's money sits. Every receipt and every expense goes through one of them.
 */
enum TreasuryAccount: string
{
    case Cash = 'caisse';
    case Bank = 'banque';
    case MobileMoney = 'mobile_money';

    public function label(): string
    {
        return match ($this) {
            self::Cash => 'Caisse',
            self::Bank => 'Banque',
            self::MobileMoney => 'Mobile Money',
        };
    }

    public function icon(): string
    {
        return match ($this) {
            self::Cash => 'bi-cash-stack',
            self::Bank => 'bi-bank',
            self::MobileMoney => 'bi-phone',
        };
    }

    /**
     * @return array<string, string>
     */
    public static function options(): array
    {
        return collect(self::cases())->mapWithKeys(fn (self $account): array => [$account->value => $account->label()])->all();
    }
}
