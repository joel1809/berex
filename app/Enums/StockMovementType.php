<?php

namespace App\Enums;

enum StockMovementType: string
{
    case Entry = 'entree';
    case OrderExit = 'sortie';
    case OrderReturn = 'retour';
    case Adjustment = 'ajustement';
    case Expired = 'perime';

    public function label(): string
    {
        return match ($this) {
            self::Entry => 'Entrée (réception)',
            self::OrderExit => 'Sortie (commande)',
            self::OrderReturn => 'Retour (annulation)',
            self::Adjustment => 'Ajustement inventaire',
            self::Expired => 'Retrait périmé / avarié',
        };
    }

    public function badgeClass(): string
    {
        return match ($this) {
            self::Entry => 'status-success',
            self::OrderExit => 'status-info',
            self::OrderReturn => 'status-violet',
            self::Adjustment => 'status-warning',
            self::Expired => 'status-danger',
        };
    }
}
