<?php

namespace App\Http\Requests;

use App\KolamJackpot;
use Illuminate\Foundation\Http\FormRequest;

class UpdateJackpotRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'nominal.lele' => ['required', 'numeric', 'min:0', 'max:999999999999.99'],
            'nominal.galatama' => ['required', 'numeric', 'min:0', 'max:999999999999.99'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'required' => ':attribute wajib diisi.',
            'numeric' => ':attribute harus berupa angka.',
            'min' => ':attribute tidak boleh negatif.',
            'max' => ':attribute terlalu besar.',
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'nominal.lele' => 'Nominal jackpot Kolam Lele',
            'nominal.galatama' => 'Nominal jackpot Kolam Galatama',
        ];
    }

    /**
     * Pastikan hanya kolam yang dikenal yang bisa disimpan.
     *
     * @return array<string, mixed>
     */
    protected function prepareForValidation(): void
    {
        $nominal = $this->input('nominal');

        if (! is_array($nominal)) {
            return;
        }

        $this->merge([
            'nominal' => collect(KolamJackpot::cases())
                ->mapWithKeys(fn (KolamJackpot $kolam): array => [
                    $kolam->value => $nominal[$kolam->value] ?? null,
                ])
                ->all(),
        ]);
    }
}
