<?php

namespace Tests\Feature;

use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class KeuanganApiTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    public function test_tc01_unauthenticated_request_returns_401(): void
    {
        $this->getJson('/api/v1/keuangan/kelayakan-krs/IK2399001?kode_semester=20261')
            ->assertStatus(401)
            ->assertJsonPath('error_code', 'UNAUTHENTICATED');
    }

    public function test_tc02_mahasiswa_lunas_layak_krs_true(): void
    {
        $mhs = User::where('nim', 'IK2399001')->first();
        Sanctum::actingAs($mhs);

        $this->getJson('/api/v1/keuangan/kelayakan-krs/IK2399001?kode_semester=20261')
            ->assertStatus(200)
            ->assertJsonPath('data.status_pembayaran', 'LUNAS')
            ->assertJsonPath('data.layak_krs', true);
    }

    public function test_tc03_mahasiswa_belum_lunas_layak_krs_false(): void
    {
        $mhs = User::where('nim', 'IK2399002')->first();
        Sanctum::actingAs($mhs);

        $this->getJson('/api/v1/keuangan/kelayakan-krs/IK2399002?kode_semester=20261')
            ->assertStatus(200)
            ->assertJsonPath('data.status_pembayaran', 'BELUM_LUNAS')
            ->assertJsonPath('data.sisa_tagihan', 2750000)
            ->assertJsonPath('data.layak_krs', false);
    }

    public function test_tc04_anti_idor_mahasiswa_cannot_access_other_nim(): void
    {
        $mhsB = User::where('nim', 'IK2399002')->first();
        Sanctum::actingAs($mhsB);

        $this->getJson('/api/v1/keuangan/tagihan/IK2399001?kode_semester=20261')
            ->assertStatus(403)
            ->assertJsonPath('error_code', 'FORBIDDEN');
    }

    public function test_tc05_mahasiswa_cannot_grant_dispensasi_403(): void
    {
        $mhs = User::where('nim', 'IK2399002')->first();
        Sanctum::actingAs($mhs);

        $this->postJson('/api/v1/keuangan/dispensasi', [
            'nim' => 'IK2399002',
            'kode_semester' => '20261',
            'nomor_surat_dispensasi' => 'SK-FAKE/2026/999',
            'alasan_dispensasi' => 'Percobaan bypass akses oleh mahasiswa.',
            'batas_berlaku' => now()->addDays(14)->toDateString(),
        ])->assertStatus(403);
    }

    public function test_tc06_partial_payment_does_not_set_lunas(): void
    {
        $service = User::where('role', 'admin_siakad')->first();
        Sanctum::actingAs($service);

        $this->withHeader('X-Idempotency-Key', 'idem-partial-0001')
            ->postJson('/api/v1/keuangan/pembayaran/konfirmasi', [
                'id_tagihan' => 'INV-20261-IK0043',
                'nim' => 'IK2399002',
                'kode_semester' => '20261',
                'jumlah_bayar' => 1000000,
                'kanal_pembayaran' => 'VIRTUAL_ACCOUNT_BRI',
                'nomor_referensi_bank' => 'BRIVA-PARTIAL-001',
            ])
            ->assertStatus(201)
            ->assertJsonPath('data.status_pembayaran', 'BELUM_LUNAS')
            ->assertJsonPath('data.sisa_tagihan', 1750000);
    }

    public function test_tc07_idempotency_key_prevents_double_payment(): void
    {
        $service = User::where('role', 'admin_siakad')->first();
        Sanctum::actingAs($service);

        $payload = [
            'id_tagihan' => 'INV-20261-IK0043',
            'nim' => 'IK2399002',
            'kode_semester' => '20261',
            'jumlah_bayar' => 2750000,
            'kanal_pembayaran' => 'VIRTUAL_ACCOUNT_BRI',
            'nomor_referensi_bank' => 'BRIVA-FULL-001',
        ];

        $first = $this->withHeader('X-Idempotency-Key', 'idem-full-0001')
            ->postJson('/api/v1/keuangan/pembayaran/konfirmasi', $payload)
            ->assertStatus(201)
            ->assertHeader('X-Idempotent-Replay', 'false');

        $second = $this->withHeader('X-Idempotency-Key', 'idem-full-0001')
            ->postJson('/api/v1/keuangan/pembayaran/konfirmasi', $payload)
            ->assertStatus(201)
            ->assertHeader('X-Idempotent-Replay', 'true');

        $this->assertEquals($first->json('data.id_transaksi'), $second->json('data.id_transaksi'));
    }

    public function test_tc08_staf_keuangan_can_grant_dispensasi(): void
    {
        $staf = User::where('role', 'staf_keuangan')->first();
        Sanctum::actingAs($staf);

        $this->postJson('/api/v1/keuangan/dispensasi', [
            'nim' => 'IK2399002',
            'kode_semester' => '20261',
            'nomor_surat_dispensasi' => 'SK-DSP/KEU/2026/099',
            'alasan_dispensasi' => 'Penundaan pembayaran UKT menunggu pencairan dana orang tua.',
            'batas_berlaku' => now()->addDays(21)->toDateString(),
        ])
            ->assertStatus(201)
            ->assertJsonPath('data.status_dispensasi', 'AKTIF')
            ->assertJsonPath('data.layak_krs', true);
    }

    public function test_tc09_bill_not_found_returns_404(): void
    {
        $staf = User::where('role', 'staf_keuangan')->first();
        Sanctum::actingAs($staf);

        $this->getJson('/api/v1/keuangan/kelayakan-krs/IK2399999?kode_semester=20261')
            ->assertStatus(404)
            ->assertJsonPath('error_code', 'STUDENT_BILL_NOT_FOUND');
    }

    public function test_tc10_missing_idempotency_key_returns_400(): void
    {
        $service = User::where('role', 'admin_siakad')->first();
        Sanctum::actingAs($service);

        $this->postJson('/api/v1/keuangan/pembayaran/konfirmasi', [
            'id_tagihan' => 'INV-20261-IK0043',
            'nim' => 'IK2399002',
            'kode_semester' => '20261',
            'jumlah_bayar' => 500000,
            'kanal_pembayaran' => 'VIRTUAL_ACCOUNT_BRI',
            'nomor_referensi_bank' => 'BRIVA-NOKEY-001',
        ])->assertStatus(400)
          ->assertJsonPath('error_code', 'MISSING_IDEMPOTENCY_KEY');
    }
}
