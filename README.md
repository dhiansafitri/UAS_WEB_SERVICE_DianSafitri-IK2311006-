# Proyek UAS Web Service — Integrasi SIAKAD & Keuangan Mahasiswa (SIMKEU)

- **Nama / NIM:** Dian Safitri / IK2311006
- **Mata Kuliah:** Web Service (ITP2307) — Semester VII
- **Dosen Pengampu:** Abdul Malik, S.Kom., M.Cs.
- **Program Studi:** S1 Informatika, Fakultas Ilmu Komputer, Universitas Mega Buana Palopo

## Struktur Repository

```
web-service-project/
├── backend/              # RESTful API Laravel (migration, seeder, policy, service, tests)
├── client/               # Aplikasi klien web (HTML/CSS/JS) dengan mode Live & Simulasi
├── docs/
│   ├── openapi.yaml      # Spesifikasi OpenAPI 3.1.1
│   ├── laporan-akhir.pdf # Laporan akhir UAS lengkap
│   └── test-report.pdf   # Matriks pengujian dan assertion
├── postman/
│   ├── collection.json
│   └── environment.example.json
├── README.md
└── CONTRIBUTIONS.md
```

## Cara Menjalankan Backend Laravel

```bash
cd backend
composer install
cp .env.example .env
php artisan key:generate
php artisan migrate --seed
php artisan serve
```

> Catatan: Untuk instalasi Sanctum di project Laravel baru, jalankan `php artisan install:api` terlebih dahulu lalu salin file migrasi, model, service, controller, policy, form request, dan route dari folder `backend/`.

## Akun Uji (Dummy — Seeder)

| Peran | Email | NIM | Password |
|---|---|---|---|
| Staf Keuangan | `staf.keuangan@umbp.test` | - | `PasswordUji123!` |
| Service Account SIAKAD | `siakad.service@umbp.test` | - | `PasswordUji123!` |
| Mahasiswa A (LUNAS) | `ahmad.fauzi@mhs.umbp.test` | `IK2399001` | `PasswordUji123!` |
| Mahasiswa B (BELUM_LUNAS) | `siti.aminah@mhs.umbp.test` | `IK2399002` | `PasswordUji123!` |
| Mahasiswa C (DISPENSASI) | `budi.santoso@mhs.umbp.test` | `IK2399003` | `PasswordUji123!` |

## Menjalankan Pengujian Otomatis

```bash
cd backend
php artisan test --filter=KeuanganApiTest
```

## Menjalankan Aplikasi Klien

Buka `client/index.html` di browser. Tersedia **Mode Simulasi Lokal** untuk demo cepat tanpa menjalankan server PHP, serta **Mode Live API** yang mengarah ke `http://localhost:8000/api/v1`.
