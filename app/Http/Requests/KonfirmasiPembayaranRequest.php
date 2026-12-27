<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class KonfirmasiPembayaranRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->isKeuanganStaff() || $this->user()?->isServiceAccount();
    }

    public function rules(): array
    {
        return [
            'id_tagihan' => ['required', 'string', 'max:40'],
            'nim' => ['required', 'string', 'max:20'],
            'kode_semester' => ['required', 'string', 'regex:/^\d{5}$/'],
            'jumlah_bayar' => ['required', 'integer', 'min:1', 'max:50000000'],
            'kanal_pembayaran' => ['required', 'string', 'max:50'],
            'nomor_referensi_bank' => ['required', 'string', 'max:64'],
        ];
    }

    public function messages(): array
    {
        return [
            'id_tagihan.required' => 'Field id_tagihan wajib diisi.',
            'nim.required' => 'Field nim wajib diisi.',
            'kode_semester.regex' => 'Format kode_semester harus 5 digit angka (contoh: 20261).',
            'jumlah_bayar.min' => 'Nominal pembayaran harus lebih dari Rp 0.',
            'nomor_referensi_bank.required' => 'Nomor referensi bank wajib disertakan.',
        ];
    }
}
