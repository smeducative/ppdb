<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class UpdatePpdbSettingRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'batas_akhir_ppdb' => ['required'],
            'no_surat' => ['required'],
            'hasil_seleksi' => ['required'],
            'tahun_ajaran' => ['required', 'string'],
            'periode_pendaftaran_mulai' => ['nullable', 'string', 'date_format:d-m-Y'],
        ];
    }
}
