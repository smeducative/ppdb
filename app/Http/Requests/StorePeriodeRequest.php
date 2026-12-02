<?php

namespace App\Http\Requests;

use App\Models\TahunAjaranPeriode;
use Carbon\Carbon;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class StorePeriodeRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $periodeId = $this->route('periode')?->id;

        return [
            'nama' => [
                'required',
                'string',
                'regex:/^\d{4}\/\d{4}$/',
                Rule::unique('tahun_ajaran_periodes', 'nama')->ignore($periodeId),
            ],
            'tanggal_mulai' => ['required', 'date'],
            'tanggal_selesai' => ['required', 'date', 'after_or_equal:tanggal_mulai'],
            'is_active' => ['nullable', 'boolean'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'nama.regex' => 'Format tahun ajaran harus YYYY/YYYY, contoh 2027/2028.',
            'nama.unique' => 'Tahun ajaran tersebut sudah terdaftar.',
            'tanggal_selesai.after_or_equal' => 'Tanggal selesai tidak boleh lebih awal dari tanggal mulai.',
        ];
    }

    /**
     * @return array<int, callable(Validator): void>
     */
    public function after(): array
    {
        return [
            function (Validator $validator): void {
                if ($validator->errors()->hasAny(['tanggal_mulai', 'tanggal_selesai'])) {
                    return;
                }

                try {
                    $start = Carbon::parse((string) $this->input('tanggal_mulai'));
                    $end = Carbon::parse((string) $this->input('tanggal_selesai'));
                } catch (\Throwable) {
                    return;
                }

                $ignoreId = $this->route('periode')?->id;

                if (TahunAjaranPeriode::hasOverlap($start, $end, $ignoreId)) {
                    $validator->errors()->add(
                        'tanggal_mulai',
                        'Rentang tanggal periode bertabrakan dengan periode lain. Sesuaikan batas periode yang sudah berjalan terlebih dahulu.'
                    );
                }
            },
        ];
    }
}
