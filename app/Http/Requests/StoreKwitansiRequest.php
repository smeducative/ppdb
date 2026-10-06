<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class StoreKwitansiRequest extends FormRequest
{
    /**
     * Satu-satunya sumber pilihan jenis pembayaran untuk form kwitansi.
     *
     * @var list<string>
     */
    public const PILIHAN_JENIS_PEMBAYARAN = ['Seragam', 'Daftar Ulang'];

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
            'jenis_pembayaran' => ['required', 'in:'.implode(',', self::PILIHAN_JENIS_PEMBAYARAN)],
            'nominal' => ['required'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'jenis_pembayaran.in' => 'Jenis pembayaran harus '.implode(' atau ', self::PILIHAN_JENIS_PEMBAYARAN).'.',
        ];
    }
}
