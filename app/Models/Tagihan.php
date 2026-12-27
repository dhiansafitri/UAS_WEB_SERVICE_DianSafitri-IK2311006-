<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Tagihan extends Model
{
    use HasFactory;

    protected $table = 'tagihan';

    protected $fillable = [
        'id_tagihan',
        'user_id',
        'nim',
        'kode_semester',
        'nomor_va',
        'nominal_tagihan',
        'jumlah_terbayar',
        'sisa_tagihan',
        'status_pembayaran',
    ];

    protected $casts = [
        'nominal_tagihan' => 'integer',
        'jumlah_terbayar' => 'integer',
        'sisa_tagihan' => 'integer',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function pembayaran(): HasMany
    {
        return $this->hasMany(Pembayaran::class);
    }

    public function dispensasi(): HasMany
    {
        return $this->hasMany(Dispensasi::class);
    }

    public function riwayat(): HasMany
    {
        return $this->hasMany(RiwayatTagihan::class)->orderByDesc('waktu_kejadian');
    }

    public function dispensasiAktif(): ?Dispensasi
    {
        return $this->dispensasi()
            ->where('status_dispensasi', 'AKTIF')
            ->whereDate('batas_berlaku', '>=', now('Asia/Makassar')->toDateString())
            ->orderByDesc('batas_berlaku')
            ->first();
    }
}
