<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class RiwayatTagihan extends Model
{
    protected $table = 'riwayat_tagihan';

    protected $fillable = [
        'tagihan_id',
        'actor_id',
        'tipe_peristiwa',
        'status_sebelum',
        'status_sesudah',
        'nominal_perubahan',
        'keterangan',
        'waktu_kejadian',
    ];

    protected $casts = [
        'nominal_perubahan' => 'integer',
        'waktu_kejadian' => 'datetime',
    ];

    public function tagihan(): BelongsTo
    {
        return $this->belongsTo(Tagihan::class);
    }

    public function actor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'actor_id');
    }
}
