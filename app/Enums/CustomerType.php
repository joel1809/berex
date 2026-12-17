<?php

namespace App\Enums;

enum CustomerType: string
{
    case Clinic = 'clinique';
    case Doctor = 'medecin';
    case Individual = 'particulier';

    public function label(): string
    {
        return match ($this) {
            self::Clinic => 'Centre de santé',
            self::Doctor => 'Médecin',
            self::Individual => 'Particulier',
        };
    }

    public function pluralLabel(): string
    {
        return match ($this) {
            self::Clinic => 'Centres de santé',
            self::Doctor => 'Médecins',
            self::Individual => 'Particuliers',
        };
    }

    public function icon(): string
    {
        return match ($this) {
            self::Clinic => 'bi-hospital',
            self::Doctor => 'bi-heart-pulse',
            self::Individual => 'bi-person',
        };
    }

    public function badgeClass(): string
    {
        return match ($this) {
            self::Clinic => 'status-info',
            self::Doctor => 'status-success',
            self::Individual => 'status-violet',
        };
    }
}
