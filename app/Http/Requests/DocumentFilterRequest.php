<?php

namespace App\Http\Requests;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class DocumentFilterRequest extends FormRequest
{
    /**
     * Aturan validasi filter tahun/periode tahun ajaran yang digunakan ulang oleh form request filter.
     *
     * @return list<string|Closure>
     */
    public static function tahunRules(): array
    {
        $maxYear = now()->year + 1;

        return [
            'nullable',
            function (string $attribute, mixed $value, Closure $fail) use ($maxYear): void {
                if (is_string($value) && preg_match('/^\d{4}\/\d{4}$/', $value) === 1) {
                    return;
                }

                if (is_int($value) || (is_string($value) && preg_match('/^-?\d+$/', $value) === 1)) {
                    $year = (int) $value;

                    if ($year >= 1900 && $year <= $maxYear) {
                        return;
                    }
                }

                $fail("The {$attribute} field must be a valid year (1900-{$maxYear}) or academic period (YYYY/YYYY).");
            },
        ];
    }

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
            'tahun' => self::tahunRules(),
            'search' => ['nullable', 'string'],
            'jenis_pembayaran' => ['nullable', 'string'],
            'status' => ['nullable', 'string', 'in:active,deleted'],
            'per_page' => ['nullable', 'integer'],
        ];
    }
}
