<?php

namespace App\Enums;

enum CustomerType: string
{
    case Clinic = 'clinique';
    case Individual = 'particulier';

    public function label(): string
    {
        return match ($this) {
            self::Clinic => 'Clinique',
            self::Individual => 'Particulier',
        };
    }

    public function icon(): string
    {
        return match ($this) {
            self::Clinic => 'bi-hospital',
            self::Individual => 'bi-person',
        };
    }

    public function badgeClass(): string
    {
        return match ($this) {
            self::Clinic => 'status-info',
            self::Individual => 'status-violet',
        };
    }
}
