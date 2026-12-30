<?php

namespace App\Enums;

enum ApprovalStage: string
{
    case Kadiv = 'kadiv';
    case Hrd = 'hrd';

    /**
     * Get the Indonesian display label for the approval stage.
     */
    public function label(): string
    {
        return match ($this) {
            self::Kadiv => 'Kepala Divisi',
            self::Hrd => 'HRD',
        };
    }
}
