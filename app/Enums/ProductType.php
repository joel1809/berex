<?php

namespace App\Enums;

/**
 * Brand product or compatible alternative, tracked separately in sales and stock.
 */
enum ProductType: string
{
    case Sony = 'sony';
    case Compatible = 'compatible';

    public function label(): string
    {
        return match ($this) {
            self::Sony => 'Sony',
            self::Compatible => 'Compatible',
        };
    }

    public function badgeClass(): string
    {
        return match ($this) {
            self::Sony => 'status-info',
            self::Compatible => 'status-violet',
        };
    }
}
