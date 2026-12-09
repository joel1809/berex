<?php

namespace App\Enums;

enum OrderStatus: string
{
    case Pending = 'en_attente';
    case Validated = 'validee';
    case Delivered = 'livree';
    case Cancelled = 'annulee';

    public function label(): string
    {
        return match ($this) {
            self::Pending => 'En attente',
            self::Validated => 'Validée',
            self::Delivered => 'Livrée',
            self::Cancelled => 'Annulée',
        };
    }

    public function badgeClass(): string
    {
        return match ($this) {
            self::Pending => 'status-warning',
            self::Validated => 'status-info',
            self::Delivered => 'status-success',
            self::Cancelled => 'status-danger',
        };
    }

    public function canBeCancelled(): bool
    {
        return in_array($this, [self::Pending, self::Validated], true);
    }
}
