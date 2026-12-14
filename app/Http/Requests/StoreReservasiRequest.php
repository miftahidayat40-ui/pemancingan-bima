<?php

namespace App\Http\Requests;

use App\Models\Reservasi;
use App\ReservasiStatus;
use Closure;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreReservasiRequest extends FormRequest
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
            'nama' => ['required', 'string', 'max:255'],
            'whatsapp' => ['required', 'string', 'max:20', 'regex:/^[\d\s+()-]+$/'],
            'kolam' => ['required', Rule::in(array_column(config('pemancingan.kolam'), 'nama'))],
            'tanggal' => [
                'required',
                'date',
                'after_or_equal:today',
                function (string $attribute, mixed $value, Closure $fail): void {
                    $kolam = $this->input('kolam');

                    if (! is_string($kolam) || $kolam === '') {
                        return;
                    }

                    $sudahDiterima = Reservasi::query()
                        ->where('kolam', $kolam)
                        ->where('status', ReservasiStatus::Diterima)
                        ->whereDate('tanggal', $value)
                        ->exists();

                    if ($sudahDiterima) {
                        $fail('Tanggal ini sudah dibooking dan diterima untuk kolam yang dipilih. Silakan pilih tanggal lain.');
                    }
                },
            ],
            'jumlah' => ['required', 'integer', 'min:1', 'max:50'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'nama.required' => 'Nama wajib diisi.',
            'nama.max' => 'Nama terlalu panjang.',
            'whatsapp.required' => 'Nomor WhatsApp wajib diisi.',
            'whatsapp.max' => 'Nomor WhatsApp terlalu panjang.',
            'whatsapp.regex' => 'Format nomor WhatsApp tidak valid.',
            'kolam.required' => 'Pilih kolam terlebih dahulu.',
            'kolam.in' => 'Kolam yang dipilih tidak tersedia.',
            'tanggal.required' => 'Tanggal reservasi wajib diisi.',
            'tanggal.date' => 'Tanggal reservasi tidak valid.',
            'tanggal.after_or_equal' => 'Tanggal reservasi tidak boleh sebelum hari ini.',
            'jumlah.required' => 'Jumlah pemancing wajib diisi.',
            'jumlah.integer' => 'Jumlah pemancing harus berupa angka.',
            'jumlah.min' => 'Jumlah pemancing minimal 1.',
            'jumlah.max' => 'Jumlah pemancing maksimal 50.',
        ];
    }
}
