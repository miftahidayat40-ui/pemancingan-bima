<?php

namespace App\Http\Requests;

use App\GalatamaSesi;
use App\GalatamaUmpan;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreGalatamaTangkapanRequest extends FormRequest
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
            'sesi' => ['required', Rule::enum(GalatamaSesi::class)],
            'nama_peserta' => ['required', 'string', 'max:100'],
            'berat' => ['required', 'numeric', 'min:0.01', 'max:999999.99'],
            'umpan' => ['required', Rule::enum(GalatamaUmpan::class)],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'sesi.required' => 'Sesi wajib dipilih.',
            'sesi.enum' => 'Sesi tidak valid.',
            'nama_peserta.required' => 'Nama peserta wajib diisi.',
            'nama_peserta.max' => 'Nama peserta terlalu panjang.',
            'berat.required' => 'Berat ikan wajib diisi.',
            'berat.numeric' => 'Berat harus berupa angka.',
            'berat.min' => 'Berat minimal 0,01 kg.',
            'berat.max' => 'Berat terlalu besar.',
            'umpan.required' => 'Umpan wajib diisi.',
            'umpan.enum' => 'Umpan galatama wajib menggunakan Kiki Riri.',
        ];
    }
}
