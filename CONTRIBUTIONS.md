# Log Kontribusi Individu — Proyek UAS Web Service

- **Nama:** Dian Safitri
- **NIM:** IK2311006
- **Prodi:** S1 Informatika, Fakultas Ilmu Komputer, Universitas Mega Buana Palopo
- **Studi Kasus:** Integrasi Sistem Informasi SIAKAD – Keuangan Mahasiswa (SIMKEU)

| Komponen / Tugas | Artefak | Hasil | Kendala & Tindak Lanjut |
|---|---|---|---|
| Analisis kebutuhan & kontrak API (UTS) | `PERANCANGAN INTEGRASI SISTEM INFORMASI SIAKAD-Keuangan Mahasiswa.pdf` | 5 endpoint utama, ERD, skenario keamanan & kegagalan | Sudah selaras dengan implementasi UAS |
| Backend RESTful API Laravel | `backend/routes/api.php`, `app/Http/Controllers/`, `app/Services/KeuanganService.php` | CRUD/verifikasi tagihan, pembayaran idempoten, dispensasi, riwayat | Gunakan `lockForUpdate()` agar bebas race condition |
| Keamanan API (OWASP Top 10) | `app/Policies/TagihanPolicy.php`, `app/Http/Requests/`, `bootstrap/app.php` | Sanctum auth, Anti-IDOR (403), mass-assignment protection, rate limit | Wajib jalankan dengan `APP_DEBUG=false` saat produksi |
| Pengujian API & Otomatisasi | `backend/tests/Feature/KeuanganApiTest.php`, `postman/collection.json` | 10 skenario test case (positive, negative, access control, idempotency) | Eksekusi ulang di lingkungan PHP/Laravel lokal sebelum demo |
| Dokumentasi & Klien Web | `docs/openapi.yaml`, `client/`, `docs/laporan-akhir.pdf`, `docs/test-report.pdf` | Spesifikasi OpenAPI 3.1.1 dan klien web interaktif | Pastikan CORS mengizinkan origin lokal klien |

## Pernyataan Integritas Akademik

Seluruh data mahasiswa, NIM (`IK2399001`–`IK2399003`), nomor VA, dan referensi bank yang digunakan dalam proyek ini adalah **data dummy simulasi**. Penyusunan struktur kode, dokumentasi, dan perancangan arsitektur menggunakan bantuan alat AI sebagai pendukung teknis; seluruh implementasi telah ditelaah untuk dipahami dan dipertanggungjawabkan secara mandiri saat sesi demonstrasi UAS.
