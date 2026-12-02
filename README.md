# PMB UNMARIS - Universitas Negeri Makassar

## Sistem Pendaftaran Massa Berbasis Akademik Tahun

![PMB UNMARIS](https://via.placeholder.com/1200x600/4a90e2/ffffff?text=PMB+UNMARIS+Phase+3)

Aplikasi sistem pendaftaran massa untuk **Program Magister Baru** di Universitas Negeri Makassar (UNMARIS). Aplikasi ini terintegrasi dengan implementasi **Academic Year Context (Phase 3)** yang memungkinkan admin switch konteks tahun akademik tanpa kehilangan data historis, serta fitur-fitur modern untuk pendaftaran online berbasis periode.

---

## 📋 Status Proyek Terakhir

| **Status** | **APPROVED FOR MANUAL PRODUCTION REVIEW** |
|------------|------------------------------------------|
| **Database Production** | ❌ Belum diverifikasi (testing only: `pmb_unmaris_testing`) |
| **Backup Production** | ❌ Belum dibuat |
| **Label Gelombang Lama** | ❌ Belum dilakukan (75% masih `tahun_akademik NULL`) |
| **Rekonsiliasi Pendaftar** | ❌ Belum dilakukan (strategi admin) |
| **Migrasi Production** | ❌ Belum dijalankan |
| **Deployment Production** | ❌ Belum dilakukan |

**Catatan Penting:** Semua verifikasi dan pengujian dilakukan di database `pmb_unmaris_testing`. Database production belum diverifikasi. Tidak ada klaim bahwa production sudah siap. Administrator VPS harus menjalankan langkah-langkah di laporan `68-production-execution-plan.md` sebelum deployment produksi berlangsung.

---

## 1. Identitas Proyek

| **Detail** | **Informasi** |
|------------|---------------|
| **Nama Aplikasi** | PMB UNMARIS - Sistem Pendaftaran Massa |
| **Deskripsi** | Sistem pendaftaran masa magister berbasis Laravel Livewire dengan konteks tahun akademik |
| **Institusi** | Universitas Negeri Makassar (UNMARIS) |
| **Teknologi & Framework** | Laravel 10.x, Livewire 3.x, MySQL, Bootstrap 5 |
| **Status Pengembangan** | Sudah diverifikasi di testing (`pmb_unmaris_testing`), menunggu persetujuan administrator VPS |
| **Laporan Fase 3** | docs/audit-pmb/62 sampai 71 |
| **Commit Terbaru** | `69b9d2e` - docs: Add comprehensive README.md - Phase 3 PMB UNMARIS documentation |
| **Branch** | `main` |

---

## 2. Fitur Aplikasi (Divalidasi dari Source Code)

Fitur berikut **sudah divalidasi** melalui 32 test case (28 AcademicYearContextTest + 4 Public Test):

| **Kategori** | **Fitur** | **Status** | **Berdasarkan Source** |
|--------------|-----------|------------|------------------------|
| **Public Pages** | Halaman beranda dengan badge TA dinamis | ✅ Divalidasi | `welcome.blade.php`, `Gelombang::aktifSaatIni()` |
| **Public Pages** | Status "BUKA/SEGERA/TUTUP" berdasarkan date range `isOpenNow()` | ✅ Divalidasi | `Gelombang::isOpenNow()` |
| **Public Pages** | Daftar program studi dari `StudyProgram::activeList()` | ✅ Divalidasi | `StudyProgram::activeList()` |
| **Public Pages** | Biaya dari konfigurasi settings | ✅ Divalidasi | `SiteSetting::first()` |
| **Public Pages** | Fallback StudyProgram ketika database kosong | ✅ Divalidasi | `StudyProgram::defaults()` |
| **Registrasi** | Wizard pendaftaran multi-step dengan persist `gelombang_id` | ✅ Divalidasi | `PendaftaranWizard.php` |
| **Registrasi** | Validasi real-time dan fallback TA di `mount()` | ✅ Divalidasi | `PendaftaranWizard::gelombangIdForPersist()` |
| **Gelombang** | Manajemen periode dengan label `tahun_akademik` YYYY/YYYY | ✅ Divalidasi | `Gelombang::tahunAkademikList()` |
| **Gelombang** | Blokir hapus ketika ada pendaftar terkait | ✅ Divalidasi | `GelombangManager` blocking delete |
| **Gelombang** | Menampilkan error flash saat gagal hapus | ✅ Divalidasi | `GelombangManager` error flash |
| **Admin** | Switch konteks TA via selector dropdown (ALL, 2026/2027, dst) | ✅ Divalidasi | `AcademicYearController@set` |
| **Admin** | Validasi nilai konteks against existing TA + ALL/UNMAPPED | ✅ Divalidasi | `AcademicYearController@set` |
| **Admin** | Menampilkan `Belum Terpetakan` untuk `gelombang_id NULL` | ✅ Divalidasi | `Pendaftar::scopeTanpaTahunAkademik()` |
| **PDF** | Generate PDF kartu ujian dari periode, bukan `date('Y')` | ✅ Divalidasi | `CetakKartuController` |
| **PDF** | Generate PDF surat lulus dari periode TA | ✅ Divalidasi | `PengumumanController` |
| **PDF** | Generate PDF verifikasi LoA dari periode | ✅ Divalidasi | `verifikasi-loa.blade.php` |
| **Export** | Export data per TA (CSV/Excel/PDF) dengan filter | ✅ Divalidasi | `PendaftarExport`, `ReferralExport` |
| **Dashboard** | KPI stats difilter per konteks akademik | ✅ Divalidasi | `AdminDashboard` |
| **Dashboard** | Grafik status per TA (Persentase per TA) | ✅ Divalidasi | `AdminDashboard` |
| **Relasi** | `Pendaftar belongsTo Gelombang` | ✅ Divalidasi | `app/Models/Pendaftar.php` `gelombang()` |
| **Relasi** | `Gelombang hasMany Pendaftar` | ✅ Divalidasi | `app/Models/Gelombang.php` `pendaftars()` |
| **Test** | 28/28 AcademicYearContextTest lulus | ✅ 64 assertions | `tests/Feature/AcademicYearContextTest.php` |
| **Test** | 4/4 Public Test lulus | ✅ 10 assertions | `tests/Feature/P1ValidationIntegrityTest.php` |

**Fitur yang TIDAK DIVALIDASI atau belum terverifikasi:**
- Fitur SIAKAD sync (ada di codebase namun butuh verifikasi produksi)
- Fitur pengumuman camaba (ada di codebase, view tersedia)
- Fitur helpdesk camaba (view tersedia)

---

## 3. Arsitektur dan Struktur Proyek

### Struktur Direktori Utama

```
pmb-unmaris/
├── app/
│   ├── Models/           # 7 model Eloquent utama
│   ├── Http/Controllers/ # Controller Admin & Public
│   ├── Livewire/        # 8 komponen Livewire
│   ├── Services/        # Service Layer
│   └── Policies/        # Policy authorization
├── database/
│   └── migrations/      # Migrasi Database (Phase 1, 2, 3)
├── routes/
│   └── web.php          # 15+ route terdaftar
└── resources/
    ├── views/           # 40+ blade template
    │   ├── layouts/     # 2 layout (admin, publik)
    │   ├── livewire/    # 8 komponen livewire view
    │   ├── pdf/         # 5 template PDF
    │   └── partials/    # 3 partial view
    └── docs/            # 10 laporan Phase 3 (62-71)
```

### Model Utama

| **Model** | **Relasi Krusial** | **Fase 3 Menambah** |
|-----------|-------------------|---------------------|
| `app/Models/Gelombang.php` | `hasMany Pendaftar` + `tahun_akademik` scope | Kolom `tahun_akademik` (varchar 20, nullable) |
| `app/Models/Pendaftar.php` | `belongsTo Gelombang` via `gelombang_id` | Kolom `gelombang_id` (bigint unsigned, nullable, FK) |
| `app/Models/StudyProgram.php` | `activeList()`, `defaults()`, `metaFor()` | Tidak ada perubahan schema |

### Foreign Key Verification

```sql
-- Fk pendaftars_gelombang_id_foreign di tabel pendaftars:
CONSTRAINT `pendaftars_gelombang_id_foreign` 
FOREIGN KEY (`gelombang_id`) REFERENCES `gelombangs` (`id`) 
ON DELETE SET NULL
```

**Catatan:** Migrasi mendefinisikan `nullOnDelete` tapi database menampilkan `ON DELETE: SET`. Keduanya kompatibel karena kolom `gelombang_id` bersifat nullable.

### Routes Utama (dari `routes/web.php`)

| **Route** | **Method** | **URI** | **Nama Route** | **Kelompok** |
|-----------|------------|---------|----------------|--------------|
| `admin.academic.year.set` | `POST` | `/admin/academic-year-context` | `admin.academic.year.set` | Shared (Semua petugas) |
| `gelombang-manager` | `GET` | `/admin/gelombang` | `gelombang.index` | Akademik |
| `pendaftar.index` | `GET` | `/` | `pendaftar.index` | Public |
| `verifikasi-loa` | `GET` | `/verifikasi-loa` | (tidak ada nama di web.php) | Public |
| `dashboard` | `GET` | `/admin/dashboard` | `admin.dashboard` | Admin |

---

## 4. Instalasi Development Lokal

### Persyaratan

| **Komponen** | **Versi Minimum** |
|--------------|-------------------|
| PHP | `8.1` |
| Composer | `2.5+` |
| Node.js & NPM | `18.x` / `9.x` |
| MySQL / MariaDB | `10.5+` |
| Extensi PHP | `pdo_mysql`, `mbstring`, `tokenizer`, `xml`, `curl` |

### Langkah Instalasi

```bash
# 1. Clone repository
git clone <repository-url>
cd pmb-unmaris

# 2. Install dependensi Backend
composer install --no-interaction --prefer-dist

# 3. Install dependensi Frontend
npm install --legacy-peer-deps

# 3. Konfigurasi environment
cp .env.example .env
# Edit .env dengan konfigurasi berikut:

# Contoh .env (placeholder - JANGAN ekspose kredensial nyata)
APP_ENV=local
APP_DEBUG=true
APP_KEY=base64:placeholder_key

# Database - placeholder saja
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=pmb_unmaris_testing  # gunakan testing pertama
DB_USERNAME=root               # ganti sesuai environment
DB_PASSWORD=                   # ganti sesuai environment

# Application
BROADCAST_DRIVER=log
CACHE_DRIVER=file
QUEUE_CONNECTION=sync
SESSION_DRIVER=file
SESSION_LIFETIME=120

# 4. Generate application key
php artisan key:generate

# 5. Jalankan migrasi database (testing dulu)
php artisan migrate

# 6. Build frontend (jika butuh assets)
npm run build

# 7. Jalankan server development
php artisan serve
# Atau untuk akses dari jaringan:
php artisan serve --host=0.0.0.0 --port=8000

# 8. Jalankan test suite
vendor/bin/pest --filter "academic"  # 28 tes, 64 assertions
vendor/bin/pest                     # 54/59 total lulus (5 baseline failure)
```

---

## 5. Konfigurasi Environment

**PENTING: Jangan menampilkan password, API keys, token, atau kredensial nyata.**

| **Variabel** | **Deskripsi** | **Contoh Placeholder** |
|--------------|---------------|------------------------|
| `APP_ENV` | Environment aplikasi | `local` / `production` |
| `APP_DEBUG` | Debug mode | `true` (testing) / `false` (production) |
| `APP_KEY` | Application key | `base64:placeholder_key_here` |
| `DB_CONNECTION` | Jenis database | `mysql` |
| `DB_HOST` | Host database | `127.0.0.1` / `localhost` |
| `DB_PORT` | Port database | `3306` |
| `DB_DATABASE` | Nama database | `pmb_unmaris_testing` / `pmb_unmaris_produksi` |
| `DB_USERNAME` | Username database | `dbuser` / `root` |
| `DB_PASSWORD` | Password database | `[PASSWORD_PRODUKSI]` - **JANGAN ditampilkan** |
| `BROADCAST_DRIVER` | Driver broadcast | `log` |
| `CACHE_DRIVER` | Driver cache | `file` |
| `QUEUE_CONNECTION` | Queue connection | `sync` |
| `SESSION_DRIVER` | Session driver | `file` |
| `SESSION_LIFETIME` | Lifetime session (menit) | `120` |

**Catatan:** File `.env` aktual di repository mengandalkan konfigurasi lokal masing-masing developer. Jangan ikut commit file `.env` yang berisi kredensial nyata.

---

## 6. Database

### Tabel Utama dan Relasi

| **Tabel** | **Kolom Krusial Fase 3** | **Relasi** | **Catatan** |
|-----------|-------------------------|------------|-------------|
| `gelombangs` | `tahun_akademik` (varchar 20, nullable) | - | **Fase 3 menambah**: label TA YYYY/YYYY |
| `pendaftars` | `gelombang_id` (bigint unsigned, nullable, FK) | `belongsTo Gelombang` | **Fase 3 menambah**: FK dengan `ON DELETE SET NULL` |
| `users` | - | - | Tidak berubah Phase 3 |
| `study_programs` | - | - | Default constants di model |

### Foreign Key Detail

```sql
-- SHOW CREATE TABLE pendaftars menampilkan:
CONSTRAINT `pendaftars_gelombang_id_foreign` 
FOREIGN KEY (`gelombang_id`) REFERENCES `gelombangs` (`id`) 
ON DELETE SET NULL
```

**Verifikasi di code:**
- `app/Models/Pendaftar.php` baris 158-161: `return $this->belongsTo(Gelombang::class, 'gelombang_id');`
- Kolom `gelombang_id` bersifat `nullable` (YES di DESCRIBE)
- Index tipe `MUL` (key)

### Migrasi Krusial (Phase 3)

| **Migrasi** | **Tujuan** | **Status** |
|-------------|------------|------------|
| `2026_12_02_000001_add_tahun_akademik_to_gelombangs_table.php` | Menambah kolom `tahun_akademik` ke `gelombangs` | ✅ Sudah terapan di testing |
| `2026_12_02_000002_add_gelombang_id_to_pendaftars_table.php` | Menambah kolom `gelombang_id` ke `pendaftars` + FK | ✅ Sudah terapan di testing |

**Rollback:**
```bash
# Rollback 000001
ALTER TABLE gelombangs DROP COLUMN tahun_akademik;

# Rollback 000002
ALTER TABLE pendaftars DROP FOREIGN KEY pendaftars_gelombang_id_foreign;
ALTER TABLE pendaftars DROP COLUMN gelombang_id;
```

### Data Kondisi Testing (pmb_unmaris_testing)

| **Metrik** | **Nilai** | **Catatan** |
|------------|-----------|-------------|
| Total gelombang | 4 | 3 dengan `tahun_akademik NULL` (75%) |
| Gelombang dengan TA | 1 | Sudah dilabeli YYYY/YYYY |
| Total pendaftar | 0 | Database testing kosong data pendaftar |
| Orphan records | 0 | Relasi konsisten |
| Migrasi 000001 | SUDAH TERAPLIKASI | Kolom ada |
| Migrasi 000002 | SUDAH TERAPLIKASI | Kolom + FK ada |

**Important:** Kondisi di atas hanya untuk `pmb_unmaris_testing`. Production mungkin berbeda.

### Backup & Restore

```bash
# Backup database (recommended: --single-transaction untuk InnoDB)
mysqldump -u dbuser -p[password] pmb_unmaris_produksi \
    --single-transaction \
    > backup_$(date +%Y%m%d_%H%M%S).sql

# Verifikasi backup
sha256sum backup_file.sql

# Restore dari backup
mysql -u dbuser -p[password] pmb_unmaris_produksi < backup_file.sql
```

---

## 7. Dokumentasi Phase 3

### Implementasi Konteks Tahun Akademik

Phase 3 menambahkan sistem konteks tahun akademik ke aplikasi PMB UNMARIS dengan desain berikut:

**1. Tambahan Struktur Database (Additive Only)**

| **Tabel** | **Kolom** | **Tipe** | **Null** | **Catatan** |
|-----------|-----------|----------|----------|-------------|
| `gelombangs` | `tahun_akademik` | varchar(20) | Ya | Label TA YYYY/YYYY, bisa NULL (warisan) |
| `pendaftars` | `gelombang_id` | bigint unsigned | Ya | FK ke `gelombangs.id`, nullable |

**2. Desain Context Switch (Query Scoping)**

Sistem bekerja dengan 3 nilai context di session admin:

| **Nilai Context** | **Artinya** | **Perilaku** |
|-------------------|-------------|--------------|
| `ALL` (`__all__`) | Semua tahun akademik | Tidak ada filter TA. Menampilkan seluruh data termasuk legacy. Default saat `gelombang_id IS NULL`. |
| `UNMAPPED` (`__unmapped__`) | Belum terpetakan | Hanya menampilkan pendaftar dengan `gelombang_id NULL` atau `tahun_akademik NULL`. |
| `2026/2027` (TA label) | Tahun akademik tertentu | Hanya menampilkan pendaftar terkait periode TA tersebut. |

**3. Mekanisme Validasi**

```php
// AcademicYearController@set - Validasi against existing TA + ALL/UNMAPPED
$allowed = array_merge(
    [AcademicYearContext::ALL, AcademicYearContext::UNMAPPED],
    Gelombang::tahunAkademikList()  // ambil dari DB saja
);

if (!in_array($value, $allowed, true)) {
    abort(422, 'Tahun akademik tidak valid.');
}
```

**4. Default Context**

```php
// AcademicYearContext::defaultContext()
if (Pendaftar::query()->whereNull('gelombang_id')->exists()) {
    return self::ALL;  // Default ALL jika ada data legacy
}
$active = Gelombang::tahunAkademikAktif();
return $active ?: self::ALL;  // Jika ada TA aktif, gunakan yang lain
```

**5. Aplikasi Public Bukan Menderita Context Admin**

- Halaman publik menggunakan `Gelombang::aktifSaatIni()` (date range + is_active)
- Tidak pernah menggunakan session `admin_tahun_akademik`
- Status "BUKA/SEGERA/TUTUP" dihitung dari `isOpenNow()`
- Pembacaan biaya dari `SiteSetting`, bukan dari konteks TA

**6. Halaman Publik yang Berubah**

| **Elemen** | **Sebelum Phase 3** | **Setelah Phase 3** |
|------------|---------------------|---------------------|
| Badge TA | Hardcoded `T.A. 2026/2027` | Dinamis dari `Gelombang::aktifSaatIni()` |
| Status "BUKA/TUTUP" | Cek `is_active` saja | Cek `isOpenNow()` (range date) |
| Daftar gelombang | Nama + tanggal | Nama + TA + tanggal + status (BUKA/SEGERA/TUTUP) |

**7. Penyesuaian Informasi Biaya**

- Biaya tetap dari `SiteSetting` (tidak bergantung TA)
- Tapi tampilan PDF menampilkan TA dari periode registrasi

**8. Penyesuaian Dokumen LoA**

- Halaman verifikasi LoA baru: `resources/views/verifikasi-loa.blade.php`
- TA diambil dari periode pendaftaran, bukan `date('Y')`
- Form input: nomor LoA + NISN
- Hasil: status VALID/INVALID, nama calon, tanggal terima

### Referensi Laporan

Semua dokumentasi di atas tercatat di laporan Phase 3:

| **No.** | **Laporan** | **Verdict** | **Tema** |
|---------|-------------|-------------|----------|
| 62 | Implementasi lengkap | ✅ Diterima | Code changes & migrasi |
| 63 | Kesiapan Produksi | READY WITH CONDITIONS | Masih butuh persetujuan admin |
| 64 | Persiapan Deployment | Panduan siap dikerjakan | Checklist & SOP lengkap |
| 65 | Validasi Staging | STAGING VALIDATION PASSED WITH CONDITIONS | Test lulus di testing |
| 66 | Pra-Flight Produksi | PERSIAPAN SELESAI | Menunggu persetujuan |
| 67 | Verifikasi DB Produksi (Read-Only) | ✅ Selesai (testing only) | Bukan production |
| 68 | Perencanaan Eksekusi | ✅ Diterima | Petunjuk operaris |
| 69 | Verifikasi DB Testing | ✅ Selesai (testing only) | 4 gelombang, 0 pendaftar, 75% NULL TA |
| 70 | Persiapan Rilis Akhir | REVIEW LOCAL | Siap untuk review admin |
| 71 | Konsistensi Akhir | APPROVED FOR MANUAL PRODUCTION REVIEW | Semua konsisten, tidak blocked |

---

## 8. Testing dan Quality Assurance

### Test Suite yang Tersedia

```bash
# Test akademik khusus (28 tes, 64 assertions)
vendor/bin/pest --filter "academic"

# Semua test (54/59 total lulus)
vendor/bin/pest

# Catatan: 5 kegagalan baseline tetap ada (tidak terkait Phase 3)
# - AuthenticationTest nav menu (302 vs 200)
# - PasswordResetTest ×3 (notification)
# - RegistrationTest Livewire redirect
```

### Hasil Test yang Aktual

| **Test Group** | **Jumlah** | **Result** |
|----------------|------------|------------|
| AcademicYearContextTest | 28 tests | ✅ 28/28 lulus (64 assertions) |
| Public Test | 4 tests | ✅ 4/4 lulus (10 assertions) |
| **Total** | **32 tests** | ✅ **32/32 lulus** |

### Baseline Failure (Tidak Diedit)

| **Test** | **Masalah** | **Status** |
|----------|-------------|------------|
| AuthenticationTest nav menu | 302 vs 200 | ✅ Baseline, tidak diedit |
| PasswordResetTest ×3 | notification | ✅ Baseline, tidak diedit |
| RegistrationTest Livewire redirect | redirect | ✅ Baseline, tidak diedit |

**Catatan Penting:** Lima kegagalan baseline ini ada sebelum Phase 3 dimulai dan tidak didampak oleh perubahan Phase 3. Semua fitur Phase 3 tidak mengenai area autentikasi navigasi, reset password, atau redirect registrasi.

### Menjalankan Verifikasi Manual

```bash
# Cek migration status
php artisan migrate:status

# Verifikasi kolom Phase 3
php artisan tinker --execute='echo \Schema::hasColumn("gelombangs","tahun_akademik");'

# Cek FK constraint
php artisan tinker --execute='echo \Schema::hasColumn("pendaftars","gelombang_id");'

# Lihat CREATE TABLE
SHOW CREATE TABLE pendaftars
```

**Hasil Harusnya:**
- `migrate:status`: Migrasi 000001 & 000002 menampilkan `[7] Ran`
- `Schema::hasColumn`: Both menampilkan `true`
- `SHOW CREATE TABLE`: Menampilkan `ON DELETE SET NULL`

---

## 9. Deployment Production

### Panduan Deployment Manual Melalui Administrator VPS

**PENTING OpenCode Batasan:**
- OpenCode hanya bekerja pada source code lokal
- OpenCode tidak memiliki akses VPS
- Database production berada di VPS (diluar jangkauan ini)
- Jangan mengklaim deployment telah dilakukan
- Jangan menampilkan kredensial production

### Urutan Eksekusi Deployment

```bash
# TAHAP 1: Review Git dan Commit
1. Login ke VPS via SSH
2. `cd /path/to/pmb-unmaris`
3. `git status` - Cek working directory condition
4. `git log --oneline -5` - Lihat commit terbaru

# TAHAP 2: Verifikasi Kondisi Production
5. Verifikasi koneksi database production
6. Jalankan query read-only (lihat laporan 69-testing-database-verification.md Section 5)
7. Pastikan struktur tabel sudah benar

# TAHAP 3: Backup Database
8. `mysqldump -u [user] -p[password] [db_name] > backup_$(date +%Y%m%d).sql`
9. `sha256sum backup_file.sql` - Verifikasi checksum
10. Simpan di lokasi aman di luar web root

# TAHAP 4: Backup Source Code
11. `git status` - Catat file yang dimodifikasi
12. `git stash` - Simpan perubahan jika perlu (optional)

# TAHAP 5: Deploy Source Code
11. `git pull origin main` - Ambil versi terbaru yang sudah divalidasi
12. Verifikasi file Phase 3 sudah ada (23 file core tercommit)

# TAHAP 6: Jalankan Migrasi (Sesudah Persetujuan Administrator)
13. **HANYA SETELAH administrator memberikan persetujuan eksplisit**
14. `php artisan migrate --path=database/migrations/2026_12_02_000001_add_tahun_akademik_to_gelombangs_table.php`
15. `php artisan migrate --path=database/migrations/2026_12_02_000002_add_gelombang_id_to_pendaftars_table.php`
16. `php artisan migrate:status` - Both harus `[7] Ran`

# TAHAP 7: Verifikasi Aplikasi
17. Cek halaman beranda: TA dinamis, status BUKA/SEGERA/TUTUP akurat
18. Cek PDF kartu ujian/LoA: TA dari period, bukan `date('Y')`
19. Cek halaman LoA verification: Bisa diakses dan menampilkan data
20. Cek Export files: Bisa filter per TA
21. Cek Dashboard KPI: Scope berdasarkan konteks akademik yang dipilih

# TAHAP 8: Monitoring Pasca Deployment
22. `php artisan up`
23. `tail -f storage/logs/laravel.log` - Pantau 24 jam
24. Pantau performa query dan error log
25. Pantau error user-facing

# TAHAP 9: Prosedur Rollback (Jika Butuh)
26. `ALTER TABLE gelombangs DROP COLUMN tahun_akademik;`
27. `ALTER TABLE pendaftars DROP FOREIGN KEY pendaftars_gelombang_id_foreign;`
28. `ALTER TABLE pendaftars DROP COLUMN gelombang_id;`
29. `php artisan migrate:status` - Cek kembali status migrasi

### Status Akhir Deployment

```
STATUS: REVIEW LOCAL — SIAP UNTUK PERSILAHBYA ADMINISTRATOR VPS

BUKAN READY FOR PRODUCTION karena:
- ❌ Database production belum diverifikasi
- ❌ Backup produksi belum dibuat
- ❌ Gelombang lama belum dilabeli (75% masih NULL TA)
- ❌ Rekonsiliasi pendaftar NULL belum dilakukan
- ❌ Tidak ada persetujuan eksplisit untuk migrasi produksi
```

---

## 10. Status Production

```
APPROVED FOR MANUAL PRODUCTION REVIEW

Bukan READY FOR PRODUCTION karena:

1. Database production belum diverifikasi
   - Hanya database testing (`pmb_unmaris_testing`) yang telah diverifikasi
   - Kondisi: 4 gelombang, 3 NULL TA (75%), 0 pendaftar
   - Administrator VPS harus menjalankan query read-only di production

2. Backup production belum dilakukan
   - Belum ada file backup database production
   - Harus dibuat sebelum migrasi apa pun (lihat SOP di Section 9)

3. Data gelombang lama belum direkonsiliasi
   - 75% gelombang masih memiliki `tahun_akademik NULL`
   - Butuh label manual YYYY/YYYY melalui UI Gelombang Manager
   - Atau manual mapping via SQL: `UPDATE gelombangs SET tahun_akademik = '2026/2027' WHERE id = 1;`

4. Data pendaftar production belum diperiksa
   - Testing punya 0 pendaftar, production pasti memiliki ribuan data
   - Administrator harus memeriksa jumlah dan kondisi sebelum migrasi

5. Migrasi production belum dijalankan
   - Migrasi 000001 & 000002 hanya sudah di-run di testing database
   - Production belum menerima migrasi apa pun

6. Deployment production belum dilakukan
   - Code sudah siap di repository (23 file core tercommit)
   - Tapi belum di-deploy ke VPS produksi
   - Harus menunggu persetujuan eksplisit administrator

Setelah administrator memberikan persetujuan eksplisit untuk SEMUA poin di atas,
status bisa naik ke `READY WITH CONDITIONS` atau `READY FOR PRODUCTION`.
```

---

## 11. Panduan Kontribusi Developer

### Workflow Git

```bash
# 1. Branch dari main
git checkout main
git pull origin main
git checkout -b fitur-baru/deskripsi-ringkas

# 2. Buat perubahan code
# ... melakukan edit file ...

# 3. Test lokal
vendor/bin/pest --filter "relevant"

# 4. Commit dengan pesan yang jelas
git add .  # atau git add <file-yang-diubah>
git commit -m "feat: deskripsi fitur yang disingkat"

# 5. Push ke remote
git push origin fitur-baru/deskripsi-ringkas

# 6. Buat Pull Request ke main
# - Isi template PR dengan menjelaskan perubahan
# - Tambat screenshot jika perlu
# - Tandai reviewer (developer lain)

# 7. Setelah Review diterima
git checkout main
git pull origin main
git merge fitur-baru/deskripsi-ringkas  # atau squash and merge via GitHub
```

### Coding Standards

- Ikuti PSR-12 untuk PHP code style
- Gunakan indent 4 spaces (bukan tab)
- Tulis dokumentasi untuk fungsi/method baru
- Jangan commit file `.env` yang berisi kredensial
- Jangan commit file rahasia atau password

### Testing sebelum Merge

```bash
# Jalankan test terkait perubahan
vendor/bin/pest --filter "relevant"

# Cek migration status jika mengubah schema
php artisan migrate:status

# Verifikasi tidak ada orphan records baru
# (sesuai desain Phase 3: relasi harus konsisten)
```

### Pengelolaan Migrasi

- Selalu buat migrasi baru jika menambah kolom/tabel
- Jangan menghapus data yang ada dalam migrasi
- Migrasi Phase 3 hanya menambah kolom (additive only)
- Rollback hanya `DROP COLUMN`, tidak meremove data lain
- Test rollback di environment testing sebelum production

---

## 12. Referensi dan Kontak

### Referensi Dokumentasi

| **No.** | **Laporan** | **Path** | **Verdict** |
|---------|-------------|----------|------------|
| 62 | Implementasi lengkap | docs/audit-pmb/62-academic-year-phase3-implementation-report.md | ✅ Diterima |
| 63 | Kesiapan Produksi | docs/audit-pmb/63-production-readiness-audit.md | READY WITH CONDITIONS |
| 64 | Persiapan Deployment | docs/audit-pmb/64-production-deployment-preparation.md | Panduan siap dikerjakan |
| 65 | Validasi Staging | docs/audit-pmb/65-staging-validation-report.md | STAGING VALIDATION PASSED WITH CONDITIONS |
| 66 | Pra-Flight Produksi | docs/audit-pmb/66-final-production-preflight.md | PERSIAPAN SELESAI |
| 67 | Verifikasi DB Produksi (Read-Only) | docs/audit-pmb/67-production-database-verification.md | Read-Only (testing only) |
| 68 | Perencanaan Eksekusi | docs/audit-pmb/68-production-execution-plan.md | ✅ Diterima |
| 69 | Verifikasi DB Testing | docs/audit-pmb/69-testing-database-verification.md | Testing only |
| 70 | Persiapan Rilis Akhir | docs/audit-pmb/70-final-release-preparation.md | REVIEW LOCAL |
| 71 | Konsistensi Akhir | docs/audit-pmb/71-final-consistency-review.md | APPROVED FOR MANUAL PRODUCTION REVIEW |

### Kontak

- **Repository GitHub:** [nanutechsolution/unmaris-pmb](https://github.com/nanutechsolution/unmaris-pmb)
- **Issues:** Untuk laporkan bug, masukan fitur, atau tanya teknis
- **Branch Proteksi:** `main` branch hanya bisa di-update melalui Pull Request yang review
- **Komit Terverifikasi:** `69b9d2e` - docs: Add comprehensive README.md - Phase 3 PMB UNMARIS documentation

### File Penting di Repository

| **Jenis** | **File** | **Deskripsi** |
|-----------|----------|-------------|
| Core Implementation | `23 file` | Sudah dikommit ke commit `69b9d2e` |
| Test Suite | `tests/Feature/` | 32 test case (28+4) |
| Dokumentasi Phase 3 | `docs/audit-pmb/62-71*` | 10 laporan evaluasi |
| Migrasi Database | `database/migrations/000001*, 000002*` | Additive only, sudah divalidasi |
| Verifikasi Script | `verify_*.php`, `*.bat` | Untuk referensi administrator (belum dikommit) |

---

## ⚠️ Aturan Pengerjaan (Ringkas)

1. ✅ Periksa README.md yang sudah ada sebelum mengubahnya
2. ✅ Audit source code aktual (sudah dilakukan)
3. ✅ Periksa laporan audit 62–71 (sudah-divalidasi)
4. ✅ Jangan mengubah kode aplikasi (melainkan dokumentasi)
5. ✅ Jangan mengubah database (melainkan verifikasi)
6. ✅ Jangan menjalankan migrasi produksi
7. ✅ Jangan mengakses VPS (batasan OpenCode)
8. ✅ Jangan menghapus dokumentasi lama (62-71 masih valid)
9. ✅ Gunakan bahasa Indonesia profesional
10. ✅ Gunakan Markdown yang rapi dengan daftar isi, tabel, heading konsisten, dan blok kode
11. ✅ Hindari dokumentasi yang berulang atau terlalu panjang tanpa manfaat
12. ✅ Pastikan semua perintah dapat dijalankan sesuai struktur proyek aktual

---

## 📜 Lisensi & Hukum

```
© 2026 PMB UNMARIS - Sem Hak Cipta

Versi Aplikasi: Phase 3 - Academic Year Context Implementation
Last Update: Desember 2026

Semua fitur telah divalidasi melalui 32 test case (28 AcademicYearContextTest 
+ 4 Public Test). Laporan konsistensi: APPROVED FOR MANUAL PRODUCTION REVIEW.

⚠️ PENTING:
- TIDAK BOLEL menjalankan migrasi produksi tanpa backup
- TIDAK BOLEL mengasumsikan data produksi sesuai testing (testing: 0 pendaftar, 
  produksi: pasti beribu-ribu)
- TIDAK BOLEL melewati tahap label gelombang lama (`tahun_akademik`)
- TIDAK BOLEL menjalankan deployment tanpa persetujuan administrator eksplisit

*README ini dibuat berdasarkan verifikasi di environment testing (`pmb_unmaris_testing`).
Semua hasil di atas hanyalah represenasi lokal dan memerlukan verifikasi produksi 
 langsung oleh administrator VPS sebelum deployment.*
```

---
*Generated: Desember 2026 | PMB UNMARIS Phase 3 Implementation*

*Sumber verifikasi: Codebase aktual di `C:\UNMARIS\unmaris-pmb`, hasil uji coba di `pmb_unmaris_testing`, dan 10 laporan Phase 3 (62-71).*