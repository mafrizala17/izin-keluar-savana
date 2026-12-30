<?php

namespace App\Http\Requests\Permit;

use Illuminate\Foundation\Http\FormRequest;

class RequestReturnPermitRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, array<int, string>>
     */
    public function rules(): array
    {
        return [
            'aktual_keluar' => ['nullable', 'date_format:H:i'],
            'aktual_kembali' => ['nullable', 'date_format:H:i', 'after:aktual_keluar'],
            'keterangan' => ['nullable', 'string', 'max:500'],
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
            'aktual_keluar.date_format' => 'Format waktu keluar aktual harus JJ:MM.',
            'aktual_kembali.date_format' => 'Format waktu kembali aktual harus JJ:MM.',
            'aktual_kembali.after' => 'Waktu kembali aktual harus setelah waktu keluar aktual.',
            'keterangan.max' => 'Keterangan maksimal 500 karakter.',
        ];
    }
}
