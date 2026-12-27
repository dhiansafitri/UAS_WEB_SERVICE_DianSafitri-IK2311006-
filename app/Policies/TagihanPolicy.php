<?php

namespace App\Policies;

use App\Models\Tagihan;
use App\Models\User;

class TagihanPolicy
{
    /**
     * API1 (Anti-IDOR) & API5 (RBAC):
     * Mahasiswa hanya boleh membaca tagihan/riwayat miliknya sendiri.
     * Staf keuangan, kepala bagian keuangan, dan service account SIAKAD dapat membaca semua.
     */
    public function view(User $user, Tagihan $tagihan): bool
    {
        if ($user->isKeuanganStaff() || $user->isServiceAccount()) {
            return true;
        }

        return $user->role === 'mahasiswa' && $user->nim === $tagihan->nim;
    }

    /**
     * Hanya staf keuangan, kepala bagian keuangan, atau service account pembayaran yang dapat
     * memproses konfirmasi pembayaran.
     */
    public function confirmPayment(User $user): bool
    {
        return $user->isKeuanganStaff() || $user->isServiceAccount();
    }

    /**
     * Hanya staf keuangan atau kepala bagian keuangan yang dapat menyetujui dispensasi.
     */
    public function grantDispensation(User $user): bool
    {
        return $user->isKeuanganStaff();
    }
}
