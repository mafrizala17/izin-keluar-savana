<?php

namespace App\Http\Requests\Permit;

use Illuminate\Foundation\Http\FormRequest;

class ApprovePermitRequest extends FormRequest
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
            'catatan' => ['nullable', 'string', 'max:500'],
            'signature_data' => ['required', 'string', 'starts_with:data:image/png;base64,'],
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
            'catatan.max' => 'Catatan maksimal 500 karakter.',
            'signature_data.required' => 'Tanda tangan digital wajib diisi sebelum menyetujui.',
            'signature_data.starts_with' => 'Format tanda tangan digital tidak valid.',
        ];
    }
}
