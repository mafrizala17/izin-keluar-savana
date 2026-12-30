<?php

namespace App\Enums;

enum PermitType: string
{
    case Tugas = 'tugas';
    case Pribadi = 'pribadi';

    /**
     * Get the Indonesian display label for the permit type.
     */
    public function label(): string
    {
        return match ($this) {
            self::Tugas => 'Izin Tugas Keluar',
            self::Pribadi => 'Izin Keluar Pribadi',
        };
    }
}
