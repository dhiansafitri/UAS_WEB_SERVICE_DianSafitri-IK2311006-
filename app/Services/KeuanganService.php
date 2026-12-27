<?php

namespace App\Services;

use App\Models\Dispensasi;
use App\Models\IdempotencyKey;
use App\Models\Pembayaran;
use App\Models\RiwayatTagihan;
use App\Models\Tagihan;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Symfony\Component\HttpKernel\Exception\ConflictHttpException;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Symfony\Component\HttpKernel\Exception\UnprocessableEntityHttpException;

class KeuanganService
{
    public function findTagihanByNimSemester(string $nim, string $kodeSemester): Tagihan
    {
        $tagihan = Tagihan::with(['user', 'dispensasi'])
            ->where('nim', $nim)
            ->where('kode_semester', $kodeSemester)
            ->first();

        if (!$tagihan) {
            throw new NotFoundHttpException(
                "Tidak ditemukan tagihan aktif untuk NIM '{$nim}' pada kode semester '{$kodeSemester}'."
            );
        }

        return $tagihan;
    }

    public function buildKelayakanKrsPayload(Tagihan $tagihan): array
    {
        $dispensasi = $tagihan->dispensasiAktif();
        $layakKrs = $tagihan->status_pembayaran === 'LUNAS' || $dispensasi !== null;

        if ($tagihan->status_pembayaran === 'LUNAS') {
            $status = 'LUNAS';
            $keterangan = 'Tagihan UKT semester aktif telah lunas. Akses pengisian KRS dibuka.';
        } elseif ($dispensasi !== null) {
            $status = 'DISPENSASI';
            $keterangan = "Mahasiswa memiliki dispensasi aktif (Surat: {$dispensasi->nomor_surat_dispensasi}) hingga {$dispensasi->batas_berlaku->toDateString()}. Akses KRS dibuka sementara.";
        } else {
            $status = 'BELUM_LUNAS';
            $formatted = number_format($tagihan->sisa_tagihan, 0, ',', '.');
            $keterangan = "Terdapat tunggakan UKT sebesar Rp {$formatted}. Silakan selesaikan pembayaran atau ajukan dispensasi ke Bagian Keuangan.";
        }

        return [
            'nim' => $tagihan->nim,
            'nama_mahasiswa' => $tagihan->user?->name,
            'kode_semester' => $tagihan->kode_semester,
            'id_tagihan' => $tagihan->id_tagihan,
            'nomor_va' => $tagihan->nomor_va,
            'nominal_tagihan' => $tagihan->nominal_tagihan,
            'jumlah_terbayar' => $tagihan->jumlah_terbayar,
            'sisa_tagihan' => $tagihan->sisa_tagihan,
            'status_pembayaran' => $status,
            'layak_krs' => $layakKrs,
            'batas_dispensasi' => $dispensasi?->batas_berlaku?->toDateString(),
            'keterangan' => $keterangan,
        ];
    }

    /**
     * Memproses konfirmasi pembayaran secara atomik dengan dukungan X-Idempotency-Key.
     * Mencegah pencatatan ganda serta mendukung pembayaran sebagian (cicilan) vs lunas.
     */
    public function konfirmasiPembayaran(array $data, string $idempotencyKey, User $actor): array
    {
        // Cek apakah idempotency key sudah pernah diproses dalam 24 jam
        $existingKey = IdempotencyKey::where('key', $idempotencyKey)
            ->where('expires_at', '>', now())
            ->first();

        if ($existingKey) {
            return [
                'replayed' => true,
                'status' => $existingKey->response_status,
                'body' => $existingKey->response_body,
            ];
        }

        return DB::transaction(function () use ($data, $idempotencyKey, $actor) {
            $tagihan = Tagihan::where('id_tagihan', $data['id_tagihan'])
                ->where('nim', $data['nim'])
                ->where('kode_semester', $data['kode_semester'])
                ->lockForUpdate()
                ->first();

            if (!$tagihan) {
                throw new NotFoundHttpException('Tagihan tidak ditemukan untuk kombinasi ID, NIM, dan semester tersebut.');
            }

            if (Pembayaran::where('nomor_referensi_bank', $data['nomor_referensi_bank'])->exists()) {
                throw new ConflictHttpException('Nomor referensi bank sudah pernah digunakan.');
            }

            if ($tagihan->status_pembayaran === 'LUNAS' || $tagihan->sisa_tagihan === 0) {
                throw new ConflictHttpException('Tagihan ini sudah berstatus LUNAS.');
            }

            if ($data['jumlah_bayar'] > $tagihan->sisa_tagihan) {
                throw new UnprocessableEntityHttpException('Jumlah pembayaran melebihi sisa tagihan.');
            }

            $statusSebelum = $tagihan->status_pembayaran;
            $tagihan->jumlah_terbayar += (int) $data['jumlah_bayar'];
            $tagihan->sisa_tagihan = max(0, $tagihan->nominal_tagihan - $tagihan->jumlah_terbayar);

            // Hanya dinyatakan LUNAS apabila seluruh tagihan telah terpenuhi
            if ($tagihan->sisa_tagihan === 0) {
                $tagihan->status_pembayaran = 'LUNAS';
            }
            $tagihan->save();

            $pembayaran = Pembayaran::create([
                'id_transaksi' => 'TRX-' . now('Asia/Makassar')->format('YmdHis') . '-' . Str::upper(Str::random(4)),
                'tagihan_id' => $tagihan->id,
                'nim' => $tagihan->nim,
                'kode_semester' => $tagihan->kode_semester,
                'jumlah_bayar' => (int) $data['jumlah_bayar'],
                'kanal_pembayaran' => $data['kanal_pembayaran'],
                'nomor_referensi_bank' => $data['nomor_referensi_bank'],
                'idempotency_key' => $idempotencyKey,
                'tanggal_bayar' => now('Asia/Makassar'),
            ]);

            RiwayatTagihan::create([
                'tagihan_id' => $tagihan->id,
                'actor_id' => $actor->id,
                'tipe_peristiwa' => $tagihan->status_pembayaran === 'LUNAS' ? 'PELUNASAN' : 'PEMBAYARAN_SEBAGIAN',
                'status_sebelum' => $statusSebelum,
                'status_sesudah' => $tagihan->status_pembayaran,
                'nominal_perubahan' => (int) $data['jumlah_bayar'],
                'keterangan' => "Pembayaran via {$data['kanal_pembayaran']} (Ref: {$data['nomor_referensi_bank']}). Sisa tagihan: Rp " . number_format($tagihan->sisa_tagihan, 0, ',', '.'),
                'waktu_kejadian' => now('Asia/Makassar'),
            ]);

            $responseBody = [
                'status' => 'success',
                'code' => 201,
                'message' => $tagihan->status_pembayaran === 'LUNAS'
                    ? 'Pembayaran berhasil dikonfirmasi. Status tagihan kini LUNAS.'
                    : 'Pembayaran sebagian berhasil dicatat. Tagihan belum lunas.',
                'data' => [
                    'id_transaksi' => $pembayaran->id_transaksi,
                    'id_tagihan' => $tagihan->id_tagihan,
                    'nim' => $tagihan->nim,
                    'jumlah_bayar' => $pembayaran->jumlah_bayar,
                    'jumlah_terbayar' => $tagihan->jumlah_terbayar,
                    'sisa_tagihan' => $tagihan->sisa_tagihan,
                    'status_pembayaran' => $tagihan->status_pembayaran,
                    'kanal_pembayaran' => $pembayaran->kanal_pembayaran,
                    'nomor_referensi_bank' => $pembayaran->nomor_referensi_bank,
                    'tanggal_bayar' => $pembayaran->tanggal_bayar->toIso8601String(),
                ],
                'timestamp' => now('Asia/Makassar')->toIso8601String(),
            ];

            IdempotencyKey::create([
                'key' => $idempotencyKey,
                'endpoint' => '/api/v1/keuangan/pembayaran/konfirmasi',
                'response_status' => 201,
                'response_body' => $responseBody,
                'expires_at' => now()->addHours((int) env('IDEMPOTENCY_TTL_HOURS', 24)),
            ]);

            return [
                'replayed' => false,
                'status' => 201,
                'body' => $responseBody,
            ];
        });
    }

    public function storeDispensasi(array $data, User $staff): Dispensasi
    {
        return DB::transaction(function () use ($data, $staff) {
            $tagihan = $this->findTagihanByNimSemester($data['nim'], $data['kode_semester']);

            if ($tagihan->status_pembayaran === 'LUNAS') {
                throw new ConflictHttpException('Tagihan sudah LUNAS sehingga tidak memerlukan dispensasi.');
            }

            if (Dispensasi::where('nomor_surat_dispensasi', $data['nomor_surat_dispensasi'])->exists()) {
                throw new ConflictHttpException('Nomor surat dispensasi sudah terdaftar.');
            }

            $statusSebelum = $tagihan->status_pembayaran;
            $tagihan->status_pembayaran = 'DISPENSASI';
            $tagihan->save();

            $dispensasi = Dispensasi::create([
                'id_dispensasi' => 'DSP-' . now('Asia/Makassar')->format('Ymd') . '-' . Str::upper(Str::random(4)),
                'tagihan_id' => $tagihan->id,
                'disetujui_oleh' => $staff->id,
                'nim' => $tagihan->nim,
                'kode_semester' => $tagihan->kode_semester,
                'nomor_surat_dispensasi' => $data['nomor_surat_dispensasi'],
                'alasan_dispensasi' => $data['alasan_dispensasi'],
                'batas_berlaku' => $data['batas_berlaku'],
                'status_dispensasi' => 'AKTIF',
            ]);

            RiwayatTagihan::create([
                'tagihan_id' => $tagihan->id,
                'actor_id' => $staff->id,
                'tipe_peristiwa' => 'PERSETUJUAN_DISPENSASI',
                'status_sebelum' => $statusSebelum,
                'status_sesudah' => 'DISPENSASI',
                'nominal_perubahan' => 0,
                'keterangan' => "Dispensasi disetujui (Surat: {$dispensasi->nomor_surat_dispensasi}) berlaku sampai {$dispensasi->batas_berlaku->toDateString()}.",
                'waktu_kejadian' => now('Asia/Makassar'),
            ]);

            return $dispensasi;
        });
    }
}
