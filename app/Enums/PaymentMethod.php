<?php

namespace App\Enums;

enum PaymentMethod: string
{
    case Cash = 'especes';
    case MobileMoney = 'mobile_money';
    case BankTransfer = 'virement';
    case Cheque = 'cheque';
    case Card = 'carte';

    public function label(): string
    {
        return match ($this) {
            self::Cash => 'Espèces',
            self::MobileMoney => 'Mobile Money',
            self::BankTransfer => 'Virement bancaire',
            self::Cheque => 'Chèque',
            self::Card => 'Carte bancaire',
        };
    }

    /**
     * Treasury account the money lands in.
     */
    public function account(): TreasuryAccount
    {
        return match ($this) {
            self::Cash => TreasuryAccount::Cash,
            self::MobileMoney => TreasuryAccount::MobileMoney,
            self::BankTransfer, self::Cheque, self::Card => TreasuryAccount::Bank,
        };
    }
}
