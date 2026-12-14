<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class LaporanHarianRequest extends FormRequest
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
        $aturanSampai = ['nullable', 'date_format:Y-m-d'];

        if (filled($this->input('dari'))) {
            $aturanSampai[] = 'after_or_equal:dari';
        }

        return [
            'dari' => ['nullable', 'date_format:Y-m-d'],
            'sampai' => $aturanSampai,
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'dari.date_format' => 'Tanggal awal tidak valid.',
            'sampai.date_format' => 'Tanggal akhir tidak valid.',
            'sampai.after_or_equal' => 'Tanggal akhir tidak boleh sebelum tanggal awal.',
        ];
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'dari' => filled($this->input('dari')) ? $this->input('dari') : null,
            'sampai' => filled($this->input('sampai')) ? $this->input('sampai') : null,
        ]);
    }
}
