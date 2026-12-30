<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\UpdateAssessmentSettingRequest;
use App\Models\AssessmentSetting;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class AssessmentSettingController extends Controller
{
    /**
     * Show the assessment settings form.
     */
    public function edit(): View
    {
        $setting = AssessmentSetting::query()->firstOrCreate([], [
            'batas_frekuensi' => 3,
            'batas_durasi_menit' => 360,
            'toleransi_menit' => 15,
            'batas_terlambat' => 1,
        ]);

        return view('admin.assessment-settings.edit', compact('setting'));
    }

    /**
     * Update the assessment settings in storage.
     */
    public function update(UpdateAssessmentSettingRequest $request): RedirectResponse
    {
        $setting = AssessmentSetting::query()->firstOrCreate([]);
        $setting->update($request->validated());

        return redirect()
            ->route('admin.assessment-settings.edit')
            ->with('status', 'Batas penilaian berhasil diperbarui.');
    }
}
