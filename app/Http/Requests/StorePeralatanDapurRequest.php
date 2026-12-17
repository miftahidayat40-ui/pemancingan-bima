<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StorePeralatanDapurRequest extends FormRequest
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
            'name' => [
                'required',
                'string',
                'max:255',
                Rule::unique('peralatan_dapurs', 'name')->where('material', $this->input('material')),
            ],
            'material' => ['required', 'string', 'max:100'],
            'stock' => ['required', 'integer', 'min:0', 'max:100000'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'name.required' => 'Nama peralatan wajib diisi.',
            'name.string' => 'Nama peralatan harus berupa teks.',
            'name.max' => 'Nama peralatan maksimal 255 karakter.',
            'name.unique' => 'Peralatan dengan nama dan material yang sama sudah ada.',
            'material.required' => 'Material wajib diisi.',
            'material.string' => 'Material harus berupa teks.',
            'material.max' => 'Material maksimal 100 karakter.',
            'stock.required' => 'Stok wajib diisi.',
            'stock.integer' => 'Stok harus berupa angka bulat.',
            'stock.min' => 'Stok tidak boleh kurang dari 0.',
            'stock.max' => 'Stok tidak boleh lebih dari 100000.',
        ];
    }
}
