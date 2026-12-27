<?php

namespace Database\Seeders;

use App\Models\Dispensasi;
use App\Models\Pembayaran;
use App\Models\RiwayatTagihan;
use App\Models\Tagihan;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        // 1. Akun Staf & Service Account (password dummy untuk pengujian lokal)
        $staf = User::create([
            'name' => 'Rina Kartika (Staf Keuangan)',
            'email' => 'staf.keuangan@umbp.test',
            'role' => 'staf_keuangan',
            'password' => Hash::make('PasswordUji123!'),
        ]);

        User::create([
            'name' => 'Service Account SIAKAD',
            'email' => 'siakad.service@umbp.test',
            'role' => 'admin_siakad',
            'password' => Hash::make('PasswordUji123!'),
        ]);

        // 2. Akun Mahasiswa Dummy
        $mhs1 = User::create([
            'name' => 'Ahmad Fauzi',
            'email' => 'ahmad.fauzi@mhs.umbp.test',
            'nim' => 'IK2399001',
            'kode_prodi' => 'IF-S1',
            'role' => 'mahasiswa',
            'password' => Hash::make('PasswordUji123!'),
        ]);

        $mhs2 = User::create([
            'name' => 'Siti Aminah',
            'email' => 'siti.aminah@mhs.umbp.test',
            'nim' => 'IK2399002',
            'kode_prodi' => 'IF-S1',
            'role' => 'mahasiswa',
            'password' => Hash::make('PasswordUji123!'),
        ]);

        $mhs3 = User::create([
            'name' => 'Budi Santoso',
            'email' => 'budi.santoso@mhs.umbp.test',
            'nim' => 'IK2399003',
            'kode_prodi' => 'IF-S1',
            'role' => 'mahasiswa',
            'password' => Hash::make('PasswordUji123!'),
        ]);

        // 3. Tagihan Semester 20261
        $t1 = Tagihan::create([
            'id_tagihan' => 'INV-20261-IK0042',
            'user_id' => $mhs1->id,
            'nim' => 'IK2399001',
            'kode_semester' => '20261',
            'nomor_va' => '8881020261001',
            'nominal_tagihan' => 2750000,
            'jumlah_terbayar' => 2750000,
            'sisa_tagihan' => 0,
            'status_pembayaran' => 'LUNAS',
        ]);

        Pembayaran::create([
            'id_transaksi' => 'TRX-20261216190000-AA01',
            'tagihan_id' => $t1->id,
            'nim' => 'IK2399001',
            'kode_semester' => '20261',
            'jumlah_bayar' => 2750000,
            'kanal_pembayaran' => 'VIRTUAL_ACCOUNT_BRI',
            'nomor_referensi_bank' => 'BRIVA-9981273645',
            'idempotency_key' => 'seed-idem-ik2399001-001',
            'tanggal_bayar' => '2026-12-16 19:00:00',
        ]);

        RiwayatTagihan::create([
            'tagihan_id' => $t1->id,
            'actor_id' => $staf->id,
            'tipe_peristiwa' => 'PELUNASAN',
            'status_sebelum' => 'BELUM_LUNAS',
            'status_sesudah' => 'LUNAS',
            'nominal_perubahan' => 2750000,
            'keterangan' => 'Pembayaran lunas via VIRTUAL_ACCOUNT_BRI (Ref: BRIVA-9981273645).',
            'waktu_kejadian' => '2026-12-16 19:00:00',
        ]);

        $t2 = Tagihan::create([
            'id_tagihan' => 'INV-20261-IK0043',
            'user_id' => $mhs2->id,
            'nim' => 'IK2399002',
            'kode_semester' => '20261',
            'nomor_va' => '8881020261002',
            'nominal_tagihan' => 2750000,
            'jumlah_terbayar' => 0,
            'sisa_tagihan' => 2750000,
            'status_pembayaran' => 'BELUM_LUNAS',
        ]);

        RiwayatTagihan::create([
            'tagihan_id' => $t2->id,
            'actor_id' => $staf->id,
            'tipe_peristiwa' => 'PENERBITAN_TAGIHAN',
            'status_sebelum' => null,
            'status_sesudah' => 'BELUM_LUNAS',
            'nominal_perubahan' => 2750000,
            'keterangan' => 'Tagihan UKT semester 20261 diterbitkan.',
            'waktu_kejadian' => '2026-12-01 08:00:00',
        ]);

        $t3 = Tagihan::create([
            'id_tagihan' => 'INV-20261-IK0044',
            'user_id' => $mhs3->id,
            'nim' => 'IK2399003',
            'kode_semester' => '20261',
            'nomor_va' => '8881020261003',
            'nominal_tagihan' => 2750000,
            'jumlah_terbayar' => 0,
            'sisa_tagihan' => 2750000,
            'status_pembayaran' => 'DISPENSASI',
        ]);

        Dispensasi::create([
            'id_dispensasi' => 'DSP-20261210-BB01',
            'tagihan_id' => $t3->id,
            'disetujui_oleh' => $staf->id,
            'nim' => 'IK2399003',
            'kode_semester' => '20261',
            'nomor_surat_dispensasi' => 'SK-DSP/KEU/2026/015',
            'alasan_dispensasi' => 'Menunggu pencairan beasiswa daerah semester ganjil 2026.',
            'batas_berlaku' => now('Asia/Makassar')->addDays(30)->toDateString(),
            'status_dispensasi' => 'AKTIF',
        ]);

        RiwayatTagihan::create([
            'tagihan_id' => $t3->id,
            'actor_id' => $staf->id,
            'tipe_peristiwa' => 'PERSETUJUAN_DISPENSASI',
            'status_sebelum' => 'BELUM_LUNAS',
            'status_sesudah' => 'DISPENSASI',
            'nominal_perubahan' => 0,
            'keterangan' => 'Dispensasi disetujui (Surat: SK-DSP/KEU/2026/015).',
            'waktu_kejadian' => '2026-12-10 10:30:00',
        ]);
    }
}
