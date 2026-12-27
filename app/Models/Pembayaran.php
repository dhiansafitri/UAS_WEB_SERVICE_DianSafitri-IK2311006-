<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Pembayaran extends Model
{
    protected $table = 'pembayaran';

    protected $fillable = [
        'id_transaksi',
        'tagihan_id',
        'nim',
        'kode_semester',
        'jumlah_bayar',
        'kanal_pembayaran',
        'nomor_referensi_bank',
        'idempotency_key',
        'tanggal_bayar',
    ];

    protected $casts = [
        'jumlah_bayar' => 'integer',
        'tanggal_bayar' => 'datetime',
    ];

    public function tagihan(): BelongsTo
    {
        return $this->belongsTo(Tagihan::class);
    }
}
