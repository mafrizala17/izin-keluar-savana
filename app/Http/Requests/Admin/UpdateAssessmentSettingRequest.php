<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;

class UpdateAssessmentSettingRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return $this->user()?->can('master.manage') ?? false;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, array<int, string>>
     */
    public function rules(): array
    {
        return [
            'batas_frekuensi' => ['required', 'integer', 'min:1', 'max:100'],
            'batas_durasi_menit' => ['required', 'integer', 'min:1', 'max:10000'],
            'toleransi_menit' => ['required', 'integer', 'min:0', 'max:240'],
            'batas_terlambat' => ['required', 'integer', 'min:0', 'max:100'],
        ];
    }

    /**
     * Get custom validation error messages in Indonesian.
     *
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'batas_frekuensi.required' => 'Batas frekuensi wajib diisi.',
            'batas_frekuensi.min' => 'Batas frekuensi minimal 1.',
            'batas_durasi_menit.required' => 'Batas total durasi wajib diisi.',
            'batas_durasi_menit.min' => 'Batas total durasi minimal 1 menit.',
            'toleransi_menit.required' => 'Toleransi keterlambatan wajib diisi.',
            'toleransi_menit.min' => 'Toleransi keterlambatan minimal 0 menit.',
            'batas_terlambat.required' => 'Batas keterlambatan wajib diisi.',
            'batas_terlambat.min' => 'Batas keterlambatan minimal 0.',
        ];
    }
}
