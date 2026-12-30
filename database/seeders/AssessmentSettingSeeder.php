<?php

namespace Database\Seeders;

use App\Models\AssessmentSetting;
use Illuminate\Database\Seeder;

class AssessmentSettingSeeder extends Seeder
{
    /**
     * Seed the default assessment thresholds.
     */
    public function run(): void
    {
        if (AssessmentSetting::query()->exists()) {
            return;
        }

        AssessmentSetting::query()->create([
            'batas_frekuensi' => 3,
            'batas_durasi_menit' => 360,
            'toleransi_menit' => 15,
            'batas_terlambat' => 1,
        ]);
    }
}
