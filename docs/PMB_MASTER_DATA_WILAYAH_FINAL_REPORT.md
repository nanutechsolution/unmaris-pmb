# PMB UNMARIS 2027/2028 — Final Report: Master Data Wilayah Indonesia + Kode Pos

> Laporan final untuk fase terakhir dari rencana implementasi PMB UNMARIS
> (2027/2028): master data wilayah Indonesia, sinkronisasi kode pos, dan
> integrasi form pendaftaran camaba.

## 1. Ringkasan Eksekutif

Master data wilayah Indonesia (provinsi → kabupaten/kota → kecamatan → desa/kelurahan)
ditambahkan sebagai tabel lokal permanen, diisi melalui Artisan command, dan
digunakan oleh form pendaftaran calon mahasiswa (camaba) melalui dropdown
kaskade dan auto-fill kode pos.

- Sumber data utama: `https://wilayah.id/api` (endpoints `/api/provinces.json`,
  `/api/regencies/{kode}.json`, `/api/districts/{kode}.json`,
  `/api/villages/{kode}.json`).
- Sumber fallback: `https://www.emsifa.com/api-wilayah-indonesia/v2`.
- Semua data disimpan di database lokal PMB; browser tidak pernah memanggil API
  eksternal.

## 2. Desain Master Data

Tabel baru (semua idempotent, memakai kunci kode wilayah):

| Tabel | Kunci unik | Kolom penting |
|---|---|---|
| `wilayah_provinces` | `code` (2 digit) | `code`, `name` |
| `wilayah_regencies` | `code` (5 karakter, contoh `53.18`) | `province_code`, `code`, `name` |
| `wilayah_districts` | `code` (8 karakter, contoh `53.18.09`) | `regency_code`, `code`, `name` |
| `wilayah_villages` | `code` (13 karakter, contoh `53.18.09.1003`) | `district_code`, `code`, `name`, `postal_code` (`VARCHAR(5)`, nullable) |

Relasi master melalui kode wilayah (mis. desa → kecamatan → kabupaten → provinsi).
Index pada kolom induk dan kode unik disiapkan untuk pencarian O(1) dan menghindari
N+1.

## 3. Sinkronisasi Data

- `php artisan wilayah:sync` — sinkronisasi lengkap provinsi, kabupaten/kota,
  kecamatan, desa/kelurahan (dengan kode pos) dari sumber aktif.
- `php artisan kodepos:sync` — refresh kode pos pada desa/kelurahan yang sudah ada
  di data lokal.

Kedua command aman dijalankan berulang (upsert per kunci kode, tanpa duplikasi).

## 4. Integrasi Form Pendaftaran

- Dropdown provinsi → kabupaten/kota → kecamatan → desa/kelurahan memakai data
  dari tabel master lokal.
- Pemilihan anak di-reset otomatis saat induk berubah (cascade).
- Pemilihan desa/kelurahan men-auto-fill kode pos dari tabel master
  (`wilayah_villages.postal_code`).
- Validasi server-side (Livewire + `ApplicationRules`):
  - `postal_code`: opsional, string, maksimal 5 digit, hanya angka.
  - Rantai alamat (provinsi → kabupaten/kota → kecamatan → desa/kelurahan)
    divalidasi konsisten terhadap data master lokal.
- Data legacy pada `applicant_profiles` / snapshot tetap dapat disimpan lewat
  service transaksi (backfill/correction) tanpa harus melalui validasi master.

## 5. Hasil Pengujian

```text
php artisan test
Tests:    94 passed (489 assertions)
Duration: ~34 s
```

Rincian suite wilayah (`tests/Feature/WilayahMasterDataTest.php`) — 12 tes / 45
assertion:

1. Sinkronisasi lengkap import provinsi, kabupaten/kota, kecamatan, desa/kelurahan,
   dan kode pos dari sumber utama: **lulus**.
2. Sinkronisasi berulang tidak membuat duplikasi: **lulus**.
3. Fallback ke sumber emsifa saat sumber utama gagal: **lulus**.
4. Sumber tidak tersedia pada kedua sumber: **lulus** (RuntimeException).
5. Sumber tidak valid ditolak: **lulus**.
6. Sinkronisasi kode pos refresh data desa: **lulus**.
7. Dropdown wilayah memuat dari data lokal dan cascade: **lulus**.
8. Perubahan provinsi mereset dropdown turunan: **lulus**.
9. Auto-fill kode pos dari desa terpilih: **lulus**.
10. Simpan alamat valid (rantai + kode pos): **lulus**.
11. Desa tidak dikenal dan kode pos berlebih 5 digit ditolak: **lulus**.
12. Data legacy tetap disimpan aman: **lulus**.

Seluruh suite proyek (termasuk 20 tes penjadwalan ujian Fase 13, tes audit, koreksi
seleksi, workflow admin, portal publik, dan autentikasi): **94 tes lulus**.

## 6. Perintah Verifikasi

```bash
php artisan migrate
php artisan wilayah:sync
php artisan kodepos:sync
php artisan test
npm run build
php artisan view:cache
php artisan route:list --except-vendor
php artisan migrate:status
```

## 7. Status Keseluruhan

- Migrasi master wilayah: berhasil (`php artisan migrate`).
- Sinkronisasi master + kode pos: berhasil (`php artisan wilayah:sync`,
  `php artisan kodepos:sync`).
- Tes: **94 passed (489 assertions)**, semua hijau.
- Build frontend: berhasil.
- Cache view: berhasil.
- Status keseluruhan: fase master data wilayah selesai terverifikasi dalam scope
  pengujian otomatis, siap masuk tahap berikutnya (Fase 15 pada rencana CBT/interview,
  sesuai `docs/PMB_CBT_INTERVIEW_GAP_AUDIT.md`).
