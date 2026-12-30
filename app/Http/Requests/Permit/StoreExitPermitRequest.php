<?php

namespace App\Http\Requests\Permit;

use App\Enums\PermitType;
use App\Models\ExitPermit;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreExitPermitRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return $this->user()?->can('create', ExitPermit::class) ?? false;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return [
            'jenis' => ['required', Rule::enum(PermitType::class)],
            'tanggal' => ['required', 'date', 'after_or_equal:today'],
            'rencana_keluar' => ['required', 'date_format:H:i'],
            'rencana_kembali' => ['required', 'date_format:H:i', 'after:rencana_keluar'],
            'tujuan' => ['required', 'string', 'max:255'],
            'alasan' => ['required', 'string', 'max:1000'],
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
            'jenis.required' => 'Jenis izin wajib dipilih.',
            'tanggal.required' => 'Tanggal izin wajib diisi.',
            'tanggal.after_or_equal' => 'Tanggal izin tidak boleh sebelum hari ini.',
            'rencana_keluar.required' => 'Jam rencana keluar wajib diisi.',
            'rencana_keluar.date_format' => 'Format jam rencana keluar harus JJ:MM.',
            'rencana_kembali.required' => 'Jam rencana kembali wajib diisi.',
            'rencana_kembali.date_format' => 'Format jam rencana kembali harus JJ:MM.',
            'rencana_kembali.after' => 'Jam rencana kembali harus setelah jam rencana keluar.',
            'tujuan.required' => 'Tujuan wajib diisi.',
            'tujuan.max' => 'Tujuan maksimal 255 karakter.',
            'alasan.required' => 'Alasan wajib diisi.',
            'alasan.max' => 'Alasan maksimal 1000 karakter.',
        ];
    }
}
