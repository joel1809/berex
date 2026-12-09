<?php

namespace App\Enums;

/**
 * Only internal staff use the application; customers have no account.
 */
enum UserRole: string
{
    case Admin = 'admin';
    case Manager = 'gestionnaire';

    public function label(): string
    {
        return match ($this) {
            self::Admin => 'Administrateur',
            self::Manager => 'Gestionnaire de stock',
        };
    }
}
