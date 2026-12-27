<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\DispensasiRequest;
use App\Http\Requests\KonfirmasiPembayaranRequest;
use App\Http\Resources\RiwayatTagihanResource;
use App\Http\Resources\TagihanResource;
use App\Models\Tagihan;
use App\Services\KeuanganService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class KeuanganController extends Controller
{
    public function __construct(
        private readonly KeuanganService $keuanganService
    ) {}

    /**
     * Endpoint 1: GET /api/v1/keuangan/tagihan/{nim}?kode_semester=20261
     */
    public function showTagihan(Request $request, string $nim): JsonResponse
    {
        $kodeSemester = $request->query('kode_semester', '20261');
        $tagihan = $this->keuanganService->findTagihanByNimSemester($nim, $kodeSemester);

        Gate::authorize('view', $tagihan);

        return response()->json([
            'status' => 'success',
            'code' => 200,
            'message' => 'Rincian tagihan mahasiswa berhasil diambil.',
            'data' => new TagihanResource($tagihan),
            'timestamp' => now('Asia/Makassar')->toIso8601String(),
        ], 200);
    }

    /**
     * Endpoint 2: GET /api/v1/keuangan/kelayakan-krs/{nim}?kode_semester=20261
     */
    public function checkKelayakanKrs(Request $request, string $nim): JsonResponse
    {
        $kodeSemester = $request->query('kode_semester', '20261');
        $tagihan = $this->keuanganService->findTagihanByNimSemester($nim, $kodeSemester);

        Gate::authorize('view', $tagihan);

        return response()->json([
            'status' => 'success',
            'code' => 200,
            'message' => 'Verifikasi status keuangan mahasiswa berhasil.',
            'data' => $this->keuanganService->buildKelayakanKrsPayload($tagihan),
            'timestamp' => now('Asia/Makassar')->toIso8601String(),
        ], 200);
    }

    /**
     * Endpoint 3: POST /api/v1/keuangan/pembayaran/konfirmasi
     * Wajib header: X-Idempotency-Key
     */
    public function konfirmasiPembayaran(KonfirmasiPembayaranRequest $request): JsonResponse
    {
        Gate::authorize('confirmPayment', Tagihan::class);

        $idempotencyKey = $request->header('X-Idempotency-Key');
        if (!$idempotencyKey || strlen(trim($idempotencyKey)) < 8) {
            return response()->json([
                'status' => 'error',
                'code' => 400,
                'error_code' => 'MISSING_IDEMPOTENCY_KEY',
                'message' => 'Header X-Idempotency-Key wajib disertakan (minimal 8 karakter).',
                'timestamp' => now('Asia/Makassar')->toIso8601String(),
            ], 400);
        }

        $result = $this->keuanganService->konfirmasiPembayaran(
            $request->validated(),
            trim($idempotencyKey),
            $request->user()
        );

        return response()->json($result['body'], $result['status'])
            ->header('X-Idempotent-Replay', $result['replayed'] ? 'true' : 'false');
    }

    /**
     * Endpoint 4: POST /api/v1/keuangan/dispensasi
     */
    public function storeDispensasi(DispensasiRequest $request): JsonResponse
    {
        Gate::authorize('grantDispensation', Tagihan::class);

        $dispensasi = $this->keuanganService->storeDispensasi(
            $request->validated(),
            $request->user()
        );

        return response()->json([
            'status' => 'success',
            'code' => 201,
            'message' => 'Dispensasi pembayaran berhasil disetujui dan dicatat.',
            'data' => [
                'id_dispensasi' => $dispensasi->id_dispensasi,
                'nim' => $dispensasi->nim,
                'kode_semester' => $dispensasi->kode_semester,
                'nomor_surat_dispensasi' => $dispensasi->nomor_surat_dispensasi,
                'batas_berlaku' => $dispensasi->batas_berlaku->toDateString(),
                'status_dispensasi' => $dispensasi->status_dispensasi,
                'layak_krs' => true,
            ],
            'timestamp' => now('Asia/Makassar')->toIso8601String(),
        ], 201);
    }

    /**
     * Endpoint 5: GET /api/v1/keuangan/tagihan/{id_tagihan}/riwayat
     */
    public function riwayatTagihan(string $idTagihan): JsonResponse
    {
        $tagihan = Tagihan::with(['riwayat.actor'])
            ->where('id_tagihan', $idTagihan)
            ->firstOrFail();

        Gate::authorize('view', $tagihan);

        return response()->json([
            'status' => 'success',
            'code' => 200,
            'message' => 'Riwayat transaksi dan perubahan status tagihan berhasil diambil.',
            'data' => [
                'id_tagihan' => $tagihan->id_tagihan,
                'nim' => $tagihan->nim,
                'status_pembayaran' => $tagihan->status_pembayaran,
                'riwayat' => RiwayatTagihanResource::collection($tagihan->riwayat),
            ],
            'timestamp' => now('Asia/Makassar')->toIso8601String(),
        ], 200);
    }
}
