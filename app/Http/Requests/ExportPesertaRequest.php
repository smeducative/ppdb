<?php

namespace App\Http\Requests;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class ExportPesertaRequest extends FormRequest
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
            'jurusan' => ['nullable', 'exists:jurusan,id'],
            'status' => ['nullable', 'in:semua,diterima,sudah_du,belum_du'],
            'tahun' => self::tahunRules(),
        ];
    }

    /**
     * Validation rules for tahun filter accepting YYYY/YYYY or 4-digit integer.
     *
     * @return array<int, string|Closure>
     */
    public static function tahunRules(): array
    {
        return [
            'nullable',
            function (string $attribute, mixed $value, Closure $fail): void {
                if (is_int($value)) {
                    $year = $value;
                } elseif (is_string($value)) {
                    $trimmed = trim($value);

                    if (preg_match('/^\d{4}\/\d{4}$/', $trimmed) === 1) {
                        return;
                    }

                    if (preg_match('/^\d{4}$/', $trimmed) !== 1) {
                        $fail('Format tahun ajaran tidak valid.');

                        return;
                    }

                    $year = (int) $trimmed;
                } else {
                    $fail('Format tahun ajaran tidak valid.');

                    return;
                }

                $maxYear = now()->year + 1;

                if ($year < 1900 || $year > $maxYear) {
                    $fail("Tahun harus antara 1900 dan {$maxYear}.");
                }
            },
        ];
    }
}
