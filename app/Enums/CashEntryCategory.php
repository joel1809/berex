<?php

namespace App\Enums;

/**
 * Nature of a manual treasury operation. Operating expenses and other income count in the profit;
 * opening balances, owner contributions and withdrawals only move money.
 */
enum CashEntryCategory: string
{
    case Rent = 'loyer';
    case Salaries = 'salaires';
    case Transport = 'transport';
    case Utilities = 'eau_electricite';
    case Telecom = 'telephone_internet';
    case Taxes = 'impots_taxes';
    case Supplies = 'fournitures';
    case Maintenance = 'entretien';
    case BankFees = 'frais_bancaires';
    case OtherExpense = 'autre_depense';
    case OwnerWithdrawal = 'retrait_exploitant';
    case OtherIncome = 'autre_recette';
    case OwnerContribution = 'apport';
    case OpeningBalance = 'solde_initial';

    public function label(): string
    {
        return match ($this) {
            self::Rent => 'Loyer',
            self::Salaries => 'Salaires',
            self::Transport => 'Transport & déplacements',
            self::Utilities => 'Eau & électricité',
            self::Telecom => 'Téléphone & internet',
            self::Taxes => 'Impôts & taxes',
            self::Supplies => 'Fournitures de bureau',
            self::Maintenance => 'Entretien & réparations',
            self::BankFees => 'Frais bancaires',
            self::OtherExpense => 'Autre dépense',
            self::OwnerWithdrawal => 'Retrait de l\'exploitant',
            self::OtherIncome => 'Autre recette',
            self::OwnerContribution => 'Apport de l\'exploitant',
            self::OpeningBalance => 'Solde d\'ouverture',
        };
    }

    public function isIncome(): bool
    {
        return in_array($this, [self::OtherIncome, self::OwnerContribution, self::OpeningBalance], true);
    }

    /**
     * Whether the operation is a charge or a product of the business, as opposed to a mere money movement.
     */
    public function affectsProfit(): bool
    {
        return ! in_array($this, [self::OwnerWithdrawal, self::OwnerContribution, self::OpeningBalance], true);
    }

    /**
     * @return list<self>
     */
    public static function expenses(): array
    {
        return array_values(array_filter(self::cases(), fn (self $category): bool => ! $category->isIncome()));
    }

    /**
     * @return list<self>
     */
    public static function incomes(): array
    {
        return array_values(array_filter(self::cases(), fn (self $category): bool => $category->isIncome()));
    }
}
