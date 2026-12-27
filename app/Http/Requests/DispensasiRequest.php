<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class DispensasiRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->isKeuanganStaff() ?? false;
    }

    public function rules(): array
    {
        return [
            'nim' => ['required', 'string', 'max:20'],
            'kode_semester' => ['required', 'string', 'regex:/^\d{5}$/'],
            'nomor_surat_dispensasi' => ['required', 'string', 'max:64'],
            'alasan_dispensasi' => ['required', 'string', 'min:10', 'max:500'],
            'batas_berlaku' => ['required', 'date', 'after_or_equal:today'],
        ];
    }

    public function messages(): array
    {
        return [
            'batas_berlaku.after_or_equal' => 'Tanggal batas berlaku dispensasi tidak boleh di masa lalu.',
            'alasan_dispensasi.min' => 'Alasan dispensasi minimal 10 karakter.',
        ];
    }
}
