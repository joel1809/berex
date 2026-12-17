<?php

namespace App\Enums;

enum BeneficiaryType: string
{
    case Supplier = 'fournisseur';
    case Employee = 'salarie';
    case Family = 'famille';
    case Other = 'autre';

    public function label(): string
    {
        return match ($this) {
            self::Supplier => 'Fournisseur',
            self::Employee => 'Salarié',
            self::Family => 'Famille',
            self::Other => 'Autre',
        };
    }

    public function badgeClass(): string
    {
        return match ($this) {
            self::Supplier => 'status-info',
            self::Employee => 'status-success',
            self::Family => 'status-violet',
            self::Other => 'status-muted',
        };
    }

    /**
     * @return array<string, string>
     */
    public static function options(): array
    {
        return collect(self::cases())->mapWithKeys(fn (self $type): array => [$type->value => $type->label()])->all();
    }
}
