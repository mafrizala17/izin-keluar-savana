<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

#[Fillable(['batas_frekuensi', 'batas_durasi_menit', 'toleransi_menit', 'batas_terlambat'])]
class AssessmentSetting extends Model
{
    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'batas_frekuensi' => 'integer',
            'batas_durasi_menit' => 'integer',
            'toleransi_menit' => 'integer',
            'batas_terlambat' => 'integer',
        ];
    }
}
