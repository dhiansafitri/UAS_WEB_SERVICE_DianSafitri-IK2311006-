<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class TagihanResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id_tagihan' => $this->id_tagihan,
            'nim' => $this->nim,
            'nama_mahasiswa' => $this->user?->name,
            'kode_prodi' => $this->user?->kode_prodi,
            'kode_semester' => $this->kode_semester,
            'nomor_va' => $this->nomor_va,
            'nominal_tagihan' => $this->nominal_tagihan,
            'jumlah_terbayar' => $this->jumlah_terbayar,
            'sisa_tagihan' => $this->sisa_tagihan,
            'status_pembayaran' => $this->status_pembayaran,
        ];
    }
}
