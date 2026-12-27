<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Dispensasi extends Model
{
    protected $table = 'dispensasi';

    protected $fillable = [
        'id_dispensasi',
        'tagihan_id',
        'disetujui_oleh',
        'nim',
        'kode_semester',
        'nomor_surat_dispensasi',
        'alasan_dispensasi',
        'batas_berlaku',
        'status_dispensasi',
    ];

    protected $casts = [
        'batas_berlaku' => 'date',
    ];

    public function tagihan(): BelongsTo
    {
        return $this->belongsTo(Tagihan::class);
    }

    public function penyetuju(): BelongsTo
    {
        return $this->belongsTo(User::class, 'disetujui_oleh');
    }
}
