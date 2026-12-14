<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class GuncangLapakRequest extends FormRequest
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
            'nama' => ['required', 'string', 'max:10000'],
            'mode' => ['required', Rule::in(['acak', 'genap', 'ganjil'])],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'nama.required' => 'Daftar nama wajib diisi.',
            'nama.max' => 'Daftar nama terlalu panjang.',
            'mode.required' => 'Mode guncang wajib dipilih.',
            'mode.in' => 'Mode guncang tidak valid.',
        ];
    }
}
