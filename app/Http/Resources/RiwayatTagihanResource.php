<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class RiwayatTagihanResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'tipe_peristiwa' => $this->tipe_peristiwa,
            'status_sebelum' => $this->status_sebelum,
            'status_sesudah' => $this->status_sesudah,
            'nominal_perubahan' => $this->nominal_perubahan,
            'keterangan' => $this->keterangan,
            'aktor' => $this->actor?->name ?? 'SYSTEM_PAYMENT_GATEWAY',
            'waktu_kejadian' => $this->waktu_kejadian?->setTimezone('Asia/Makassar')->toIso8601String(),
        ];
    }
}
