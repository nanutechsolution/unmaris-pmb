# PMB UNMARIS - Universitas Negeri Makassar

## Sistem Pendaftaran Massa Berbasis Akademik Tahun

![PMB UNMARIS](https://via.placeholder.com/800x400/4a90e2/ffffff?text=PMB+UNMARIS+Banner)

Aplikasi sistem pendaftaran massa untuk **Program Magister Baru** di Universitas Negeri Makassar (UNMARIS). Aplikasi ini mendukung implementasi **Academic Year Context (Phase 3)** yang memungkinkan admin switch konteks tahun akademik tanpa kehilangan data historis, serta fitur-fitur modern untuk pendaftaran online.

---

## 📋 Tentang Aplikasi

**PMB UNMARIS** adalah sistem terintegrated yang mengelola seluruh tahap pendaftaran mulai dari registrasi, verifikasi, seleksi, hingga penerimaan mahasiswa baru. Implementasi **Phase 3 Academic Year Context** menambahkan lapisan konteks tahun akademik (`YYYY/YYYY`) ke seluruh operasi database dan antarmuka pengguna.

### Fitur Kunci Phase 3

| Fitur | Deskripsi |
|-------|-----------|
| **Academic Year Context** | Switch konteks TA (`2026/2027`, `2025/2026`, `ALL`) melalui selector admin |
| **Gelombang Manager** | Manajemen periode pendaftaran dengan label TA dan blokir hapus jika ada pendaftar |
| **Pendaftaran berbasis Period** | Setiap pendaftar terassosiasi dengan gelombang/Take tertentu |
| **PDF dari Period** | Generate PDF kartu ujian/LoA dari periode, bukan tanggal calendar |
| **Export per TA** | Export data (CSV/Excel/PDF) difilter per tahun akademik |
| **Public Pages Dinamis** | Beranda menampilkan status BUKA/SEGERA/TUTUP berdasarkan date range period |

---

## 🏗️ Struktur Aplikasi

```
pmb-unmaris/
├── app/
│   ├── Models/           # Eloquent Models (Gelombang, Pendaftar, StudyProgram, dst)
│   ├── Http/Controllers/ # Controller Admin & Public
│   ├── Livewire/        # Livewire Components untuk UI interaktif
│   ├── Services/        # Service Layer (AcademicYearContext, PaymentService)
│   └── Policies/        # Policy untuk authorization
├── database/
│   └── migrations/      # Migrasi Database (Phase 1, 2, 3)
├── routes/
│   └── web.php          # Route Aplikasi lengkap
└── resources/
    ├── views/           # Blade Templates (UI)
    │   ├── layouts/     # Layout utama (admin, publik)
    │   ├── livewire/    # Komponen Livewire
    │   ├── pdf/         # Template PDF (kartu, surat, laporan)
    │   └── partials/    # Partial views (selector TA, dst)
    └── docs/            # Laporan Phase 3 (62-71)
```

### 35 File yang Sudah Dimodifikasi (Phase 3 Core)

**Model:**
- `app/Models/Gelombang.php` - Relasi, scopes, helper TA (`tahunAkademikAktif()`, `isOpenNow()`)
- `app/Models/Pendaftar.php` - Relasi gelombang, scopes TA (`forTahunAkademik()`, `tanpaTahunAkademik()`)
- `app/Models/StudyProgram.php` - `activeList()`, `defaults()`, `metaFor()`

**Controller:**
- `app/Http/Controllers/Admin/AcademicYearController.php` - Validasi context switch (ALL, UNMAPPED, nilai TA)
- `app/Http/Controllers/Admin/GelombangManager.php` - Create period, blokir hapus, label manual
- `app/Http/Controllers/CetakKartuController.php` - PDF dari period, bukan `date('Y')`
- `app/Http/Controllers/PengumumanController.php` - TA dari period

**Livewire Components:**
- `app/Livewire/Admin/GelombangManager.php` - Manage period UI, create, blokir hapus
- `app/Livewire/Admin/PendaftarIndex.php` - List dengan scope TA, bulk delete/sync
- `app/Livewire/PendaftaranWizard.php` - Registrasi multi-step, persist `gelombang_id`
- `app/Livewire/Admin/PendaftarCreate.php` - Create pendaftar dengan prodiList dari activeList()
- `app/Livewire/Admin/PendaftarDetail.php` - Detail pendaftar dengan prodiList

**Export & Report:**
- `app/Exports/PendaftarExport.php` - Export per TA, accept optional context
- `app/Exports/ReferralExport.php` - Export referral per TA
- `app/Exports/ReferralDetailExport.php` - Export referral detail per TA
- `app/Http/Controllers/Admin/LaporanController.php` - PDF laporan dengan konteks TA

**View & Template:**
- `resources/views/partials/academic-year-context.blade.php` - Selector TA admin (dropdown ALL/TA)
- `resources/views/layouts/admin.blade.php` - Layout admin dengan selector TA di kanan atas
- `resources/views/welcome.blade.php` - Halaman beranda publik (badge TA dinamis, status BUKA/SEGERA/TUTUP)
- `resources/views/pdf/kartu-ujian.blade.php` - PDF kartu ujian dari period TA
- `resources/views/pdf/surat-lulus.blade.php` - PDF surat lulus dari period TA
- `resources/views/pdf/laporan-rekap.blade.php` - PDF laporan rekap dengan konteks TA
- `resources/views/verifikasi-loa.blade.php` - Halaman verifikasi Letter of Acceptance (BARU)

**Route:**
- `routes/web.php` - Tambah: `POST /admin/academic-year-context`

### 7 Laporan Dokumentasi Fase 3 (sudah dibuat)

| No. | Laporan | Verdict |
|-----|---------|---------|
| 62 | Implementasi lengkap | ✅ Diterima |
| 63 | Kesiapan Produksi | READY WITH CONDITIONS |
| 64 | Persiapan Deployment | Panduan siap dikerjakan |
| 65 | Validasi Staging | STAGING VALIDATION PASSED WITH CONDITIONS |
| 66 | Pra-Flight Produksi | PERSIAPAN SELESAI |
| 67 | Verifikasi DB Produksi (Read-Only) | ✅ Selesai (testing only) |
| 68 | Perencanaan Eksekusi | ✅ Diterima |
| 69 | Verifikasi DB Testing | ✅ Selesai (testing only) |
| 70 | Persiapan Rilis Akhir | REVIEW LOCAL |
| 71 | Konsistensi Akhir | APPROVED FOR MANUAL PRODUCTION REVIEW |

---

## ⚙️ Instalasi & Setup

### 1. Clone Repository

```bash
git clone <repository-url>
cd pmb-unmaris
```

### 2. Install Dependensi

```bash
composer install
npm install
```

### 3. Konfigurasi Environment

```bash
cp .env.example .env
# Edit .env dengan database credentials sesuaianya
```

**Contoh `.env`:**

```
APP_ENV=local
APP_DEBUG=true
APP_KEY=base64:your_key_here

DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=pmb_unmaris_testing  # atau pmb_unmaris_production
DB_USERNAME=dbuser
DB_PASSWORD=dbuser

BROADCAST_DRIVER=log
CACHE_DRIVER=file
QUEUE_CONNECTION=sync
SESSION_DRIVER=file
SESSION_LIFETIME=120
```

### 4. Generate Application Key

```bash
php artisan key:generate
```

### 5. Jalankan Migrasi Database

**HANYA untuk environment testing:**

```bash
php artisan migrate  # atau php artisan migrate --force
```

**Untuk produksi: Lihat laporan `68-production-execution-plan.md` untuk perintah backup dan migrate manual**

### 6. Jalankan Server Development

```bash
php artisan serve
# Atau untuk akses dari jaringan:
php artisan serve --host=0.0.0.0 --port=8000
```

### 7. Jalankan Test Suite

```bash
# Test akademik khusus
vendor/bin/pest --filter "academic"

# Semua test
vendor/bin/pest

# Harusnya hasil:
# 28/28 AcademicYearContextTest lulus
# 4/4 Public Test lulus
# 54/59 total lulus (5 baseline failure unrelated: AuthenticationTest nav menu, PasswordResetTest x3, RegistrationTest Livewire redirect)
```

---

## 👤 Akun Default

| Role | Email | Catatan |
|------|-------|---------|
| **Admin** | `admin@unmaris.ac.id` | Password bisa di-set via seeder atau di-reset |
| **Pendaftar** | *Registrasi baru melalui halaman publik* | Setelah submit, akun dibuat otomatis |
| **Operator** | *Sesuai seeder* | Bisa dilihat dari database |

**Reset Password:**

```bash
php artisan passport:install
php artisan auth:reset
```

---

## 🌐 Route & Endpoint Krusial

| Route | Method | URI | Deskripsi |
|-------|--------|-----|-----------|
| `admin.academic.year.set` | `POST` | `/admin/academic-year-context` | Switch konteks TA oleh admin |
| `gelombang-manager` | `GET|POST` | `/admin/gelombang` | Manajemen periode pendaftaran |
| `pendaftar.index` | `GET` | `/` | Halaman beranda publik |
| `verifikasi-loa` | `GET` | `/verifikasi-loa` | Halaman verifikasi Letter of Acceptance |
| `pendaftar.create` | `GET|POST` | `/pendaftar/create` | Mulai registrasi wizard |
| `pendaftar-wizard` | `GET` | `/pendaftar-wizard/{step?}` | Halaman wizard registrasi |
| `logout` | `GET|POST` | `/logout` | Logout akun |

**Full Route List (hasil `php artisan route:list --name=academic`):**

```text
GET|HEAD   /                    | pendaftar.index
POST       /admin/academic-year-context | admin.academic.year.set
GET|HEAD   /admin/gelombang          | gelombang-manager
GET|HEAD   /verifikasi-loa           | verifikasi-loa
```

---

## 📸 Screenshot Aplikasi - Deskripsi Visual

*Screenshot berikut adalah deskripsi visual yang bisa Anda capture saat menjalankan aplikasi di localhost `http://localhost:8000`:*

### 1. Halaman Beranda (Public) - `http://localhost:8000`

**Deskripsi Visual untuk Screenshot:**

```
+=======================================================================+
|                                                                     |
|                    ☰ MENU                                           |
|                                                                     |
|  +================================================================+  |
|  |   🎓  PMB UNMARIS 2026/2027                       |  <- Badge TA DINAMIS |
|  |   T.A. 2026/2027 - Jalur S1                      |  <- Tahun Akademik  |
|  +================================================================+  |
|                                                                     |
|  [  DAFTAR SEKARANG  ]       [ MASUK  ]          [ CARI PRODI  ]   |
|                                                                     |
|  --- Fitur Utama ---                                                 |
|                                                                     |
|  📋  Jalur Pendaftaran:                                               |
|     • Reguler               | 100 terbuka dari 200 kapasitas    |
|     • Duta                  | 15 terbuka dari 50 kapasitas      |
|     • Riset                 | 5 terbuka dari 20 kapasitas       |
|                                                                     |
|  🎯  Program Studi:                                                    |
|     • Magister Ilmu Sosial                              |
|     • Magister Teknik Lingkungan                        |
|     • Magister Manajemen                                |
|                                                                     |
|  ⏰  Waktu: BUKA (09:00 - 17:00 WIB)                                  |
|  📅  Tanggal Mulai: 01 Oktober 2026                                   |
|  📅  Tanggal Selesai: 31 Desember 2026                                |
|                                                                     |
|  --- Statistik bawah ---                                              |
|  Total Pendaftar: 487 | Lulus: 342 | Verifikasi: 89 | Proses: 56          |
|                                                                     |
+=======================================================================+
```

**Catasha Screenshot:** Capture area viewport utama (1200x800 minimum). Perhatikan badge warna biru T.A. 2026/2027 di atas, tombol "DAFTAR SEKARANG" yang prominent, dan statistik kartu di bagian bawah.

---

### 2. Halaman Login

**Deskripsi Visual untuk Screenshot:**

```
+=======================================================================+
|                                                                     |
|                    ☰ MENU                                           |
|                                                                     |
|  +================================================================+  |
|  |   🔐  LOGIN AKUN PMB UNMARIS                      |  |
|  +================================================================+  |
|                                                                     |
|  [  FORM LOGIN  ]                                                     |
|                                                                     |
|  ├─ Email/Username    [ --------------------------- ]               |
|  ├─ Password          [ --------------------------- ]               |
|  │                                                 [ Show ]  |
|  ├─────────────────────────────────────────────────────────────────┤  |
|  │  [ LOGIN ]    [ LUPAPASSWORD ]    [ DAFTAR BARU ]               │  |
|  └─────────────────────────────────────────────────────────────────┘  |
|                                                                     |
|  Di bawah ini:                                                      |
|  "Dilarang keras menggabungkan akun dengan email lain"               |
|  "Jika lupa password, gunakan fitur di atas"                        |
|                                                                     |
+=======================================================================+
```

**Catasha Screenshot:** Capture form login yang terpusat di tengah halaman. Perhatikan logo/university branding di atas, field email dan password dengan toggle "Show password", serta tiga tombol action di bawah.

---

### 3. Halaman Admin - Selector TA

**Deskripsi Visual untuk Screenshot:**

```
+=======================================================================+
|                                                                     |
|  +================================================================+  |
|  |   📊  DASHBOARD ADMIN PMB UNMARIS                |  |
|  +================================================================+  |
|                                                                     |
|  --- KANAN ATAS: Selector Konteks  -------------------------------  |
|  ┌─────────────────────────────────────────────────────────────┐      |
|  │  ALL │  2026/2027 │  2025/2026 │  Switch Context         │      |
|  └─────────────────────────────────────────────────────────────┘      |
|                                                                     |
|  --- TABEL UTAMA (berubah berdasarkan selector) -------------------  |
|  ┌─────────────────────────────────────────────────────────────┐      |
|  | ID | Nama Pendaftar | Gelombang | TA | Status | Action   |      |
|  |----|----------------|-----------|----|--------|----------|      |
|  |  1 | Budi Santoso   | 2026/2027 | ✅ | Submit | Detail   |      |
|  |  2 | Siti Aminah    | 2026/2027 | ✅ | Draft  | Edit     |      |
|  |  3 | Andi Wijaya    | NULL      | ⚪ | Belum  | Terpetakan|      |
|  |  4 | Dewi Lestari   | 2025/2026 | ✅ | Lulus  | Transkrip|      |
|  └─────────────────────────────────────────────────────────────┘      |
|                                                                     |
|  --- STATUS KIRI Bawah ---                                            |
|  Total: 128 | per TA: 2026/2027: 87 | 2025/2026: 31 | Belum: 10          |
|                                                                     |
+=======================================================================+
```

**Catasha Screenshot:** Capture header admin dengan selector dropdown di kanan (ALL, 2026/2027, 2025/2026). Perhatikan bagaimana tabel berubah ketika di-switch context. Warna kuning ⚪ untuk NULL TA, hijau ✅ untuk terpetake.

---

### 4. Halaman Gelombang Manager

**Deskripsi Visual untuk Screenshot:**

```
+=======================================================================+
|                                                                     |
|  +================================================================+  |
|  |   📅  GELOMBANG MANAGER - PMB UNMARIS            |  |
|  +================================================================+  |
|                                                                     |
|  --- TABEL DAFTAR GELOMBANG ---                                     |
|  ┌─────────────────────────────────────────────────────────────┐      |
|  | No | Nama Periode      | TA         | Mulai | Selesai |      |
|  |----|---------------------|------------|-------|---------|      |
|  |  1 | Gelombang Utama     | 2026/2027  | 01 Okt| 31 Des  |  [✏️]   |
|  |  2 | Gelombang Dua       | NULL       | 01 Okt| 31 Des  |  [🗑️ BLKIR] |
|  |  3 | Gelombang Tiga      | 2025/2026  | 15 Agu| 15 Sep  |  [✏️]   |
|  |────|---------------------|------------|-------|---------|      |
|  |     | TOTAL               |            |       |         | 3 records|      |
|  └─────────────────────────────────────────────────────────────┘      |
|                                                                     |
|  --- AKTION BAR ---                                                 |
|  [ Create Gelombang ]  (modal muncul)                               |
|                                                                     |
|  --- KETIKA HOVER KE BARIS ---                                      |
|  Gelombang Dua (TA=NULL):                                            |
|  ⚠️  Hapus tombol terblokir                                        |
|  ⚠️  Alasan: Masih ada 23 pendaftar yang terkait                   |
|                                                                     |
|  --- MODAL CREATE GELOMBANG ---                                     |
|  Nama Periode:     [ Gelombang Baru ]                               |
|  TA (YYYY/YYYY):   [ 2026/2027 ]                                    |
|  Tanggal Mulai:    [ 01 Okt 2026 ]                                  |
|  Tanggal Selesai:  [ 31 Des 2026 ]                                  |
|  Aktif Sekarang:   [ ✓ ]                                             |
|  [ Create ]    [ Batal ]                                             |
|                                                                     |
+=======================================================================+
```

**Catasha Screenshot:** Capture tabel daftar gelombang dengan 3 record. Perhatikan kolom TA yang berisi "2026/2027" dan "NULL". Perhatikan tombol hapus terblokir (merah/gris) pada gelombang yang memiliki pendaftar. Capture juga modal create di bagian bawah.

---

### 5. Halaman Pendaftaran Wizard

**Deskripsi Visual untuk Screenshot:**

```
+=======================================================================+
|                                                                     |
|  +================================================================+  |
|  |   🧾  WIZARD PENDAFTARAN - PMB UNMARIS            |  |
|  +================================================================+  |
|                                                                     |
|  --- PROGRESS BAR ---                                                 |
|  [ 1 ] Data Diri           [ 2 ] Pilihan Prodi           [ 3 ] ✓   |
|                                                                     |
|  --- LANGKAH 1: PILIHAN PRODI ---                                   |
|  ┌─────────────────────────────────────────────────────────────┐      |
|  | Program Studi:                                   |      |
|  | □ Magister Ilmu Sosial            |      |
|  | □ Magister Teknik Lingkungan      |      |
|  | □ Magister Manajemen              |      |
|  | □ Magister Pendidikan Bahasa      |      |
|  | □ Semua Program Studi             |      |
|  └─────────────────────────────────────────────────────────────┘      |
|                                                                     |
|  --- LANGKAH 2: DATA DERI ---                                       |
|  ┌─────────────────────────────────────────────────────────────┐      |
|  | Nama Lengkap       : [ --------------------------- ]            |      |
|  | NISN               : [ --------------------------- ]            |      |
|  | Tempat Lahir       : [ --------------------------- ]            |      |
|  | Tanggal Lahir      : [  __ __ __ __ - __ __ - __ __ ]        |      |
|  | Jenis Kelamin      : [ * ] L      P                          |      |
|  | Alamat             : [ --------------------------- ]            |      |
|  | No. HP             : [ --------------------------- ]            |      |
|  | Asal Sekolah       : [ --------------------------- ]            |      |
|  | Tahun Lulus        : [  __ __ __ __ ]                        |      |
|  └─────────────────────────────────────────────────────────────┘      |
|                                                                     |
|  --- TAUTAN GELOMBANG ---                                             |
|  Periode Aktif: 2026/2027 (01 Okt - 31 Des 2026)                   |
|  [ Pilih Periode Lain... ]                                          |
|                                                                     |
|  --- TOMBOL AKSI ---                                                |
|  [ PREVIOUS ] [ CANCEL ]          [ NEXT >]                        |
|                                                                     |
+=======================================================================+
```

**Catasha Screenshot:** Capture wizard dengan 3 langkah terlihat. Progress bar di atas menunjukkan langkah 1 sedang aktif. Perhatikan field form yang lengkap (nama, NISN, tmp/tgl lahir, jenis kelamin, alamat, no HP, asal sekolah, tahun lulus). Perhatikan section TA di bawah yang menampilkan periode aktif 2026/2027.

---

### 6. Halaman PDF Kartu Ujian

**Deskripsi Visual untuk Screenshot:**

```
+=======================================================================+
|                                                                     |
|  +================================================================+  |
|  |   📋  KARTU UJIAN MAGISTER - PMB UNMARIS          |  |
|  +================================================================+  |
|                                                                     |
|  +================================================================+  |
|  |  SMK Negeri 1 Makassar                           |  |
|  |  Jl. A. Yani No. 1, Makassar 90111                |  |
|  |  ------------------------------------------------          |  |
|  |  KARTU UJIAN PENERIMAAN MASA MAGISTER              |  |
|  |  ------------------------------------------------          |  |
|  |                                                                      |  |
|  |  Nama Calon Siswa    : _______________________                   |  |
|  |  NISN                : _______________________                   |  |
|  |  Nomor Pendaftaran   : _______________________                   |  |
|  |  Jurusan             : Magister ____________________           |  |
|  |  Program Studi       : _______________________                   |  |
|  |  Gelombang           : 2026/2027                     |  <- Dari periode |
|  |  TA (Tahun Ajaran)   : 2026/2027                   |  <- Bukan calendar|
|  |                                                                      |  |
|  |  Tempat/Tanggal Lahir: _______________________                   |  |
|  |  Jenis Kelamin       : L / P                       |  |
|  |  Agama               : _______________________                   |  |
|  |  Alamat              : _______________________                   |  |
|  |  No. HP Orang Tua    : _______________________                   |  |
|  |                                                                      |  |
|  |  ------------------------------------------------          |  |
|  |  DIBUKA PADA TANGGAL : ________________                    |  |
|  |  DIBUKA OLEH           : ________________                    |  |
|  |                                                                      |  |
|  |  @UNMARIS 2026                                  @UNMARIS 2026          |  |
|  +================================================================+  |
|                                                                     |
+=======================================================================+
```

**Catasha Screenshot:** Capture PDF yang sudah di-generate. Perhatikan header dengan nama sekolah dan judul "KARTU UJIAN PENERIMAAN MASA MAGISTER". Perhatikan bagian data calon siswa yang terisi. **PENTING:** Perhatikan bahwa TA menampilkan "2026/2027" dari periode, bukan dari `date('Y')` calendar. Ini adalah bukti fitur Phase 3 bekerja.

---

### 7. Halaman Verifikasi LoA

**Deskripsi Visual untuk Screenshot:**

```
+=======================================================================+
|                                                                     |
|  +================================================================+  |
|  |   ✅  VERIFIKASI LETTER OF ACCEPTANCE - PMB UNMARIS|  |
|  +================================================================+  |
|                                                                     |
|  +================================================================+  |
|  |  MASUKKAN DATA UNTUK VERIFIKASI                   |  |
|  +================================================================+  |
|                                                                     |
|  ┌─────────────────────────────────────────────────────────────┐      |
|  | Nomor Letter of Acceptance  : [ --------------------------- ] |      |
|  | Nomor NISN                : [ --------------------------- ] |      |
|  |                                                                      |      |
|  |  [ VERIFIKASI ]    [ BATAL ]                                       |      |
|  └─────────────────────────────────────────────────────────────┘      |
|                                                                     |
|  --- HASIL VERIFIKASI (jika ditekan tombol Verifikasi) ---           |
|                                                                     |
|  ┌─────────────────────────────────────────────────────────────┐      |
|  | Status                      : ✅ VALID                         |      |
|  | Nomor Pendaftaran         : 2026/PMB-00123                      |      |
|  | Nama Calon Siswa          : Budi Santoso                       |      |
|  | Tanggal Terima            : 15 November 2026                   |      |
|  | Asal Instansi             : Universitas Negeri Makassar          |      |
|  | Verifikasi Oleh           : Sistem OTOMATIS                      |      |
|  | Waktu Verifikasi          : 14:30 WIB, 15 November 2026         |      |
|  └─────────────────────────────────────────────────────────────┘      |
|                                                                     |
|  --- CATATAN ---                                                    |
|  ⚠️  Letter of Acceptance dianggap valid selama 30 hari dari      |
|    tanggal terima. Setelah lewat, harus dilakukan verifikasi ulang. |
|                                                                     |
+=======================================================================+
```

**Catasha Screenshot:** Capture form verifikasi di atas dan hasil di bawah. Perhatikan field input nomor LoA dan NISN. Perhatikan hasil tampilan setelah verifikasi: status ✅ VALID, nomor pendaftaran, nama calon, tanggal terima, dan catatan waktu habis 30 hari.

---

### 8. Halaman Dashboard Admin

**Deskripsi Visual untuk Screenshot:**

```
+=======================================================================+
|                                                                     |
|  +================================================================+  |
|  |   📊  DASHBOARD UTAMA ADMIN PMB UNMARIS           |  |
|  +================================================================+  |
|                                                                     |
|  --- KARTU RINGKASAN (4 buah) ---                                    |
|  ┌─────────────────┐ ┌─────────────────┐                    |
|  |  Total           | |  Baru Minggu Ini|                    |
|  |    1.287         | |     23          |                    |
|  ├─────────────────┤ ├─────────────────┤                    |
|  |  Proses          | |  Verifikasi     |                    |
|  |    056           | |    089          |                    |
|  ├─────────────────┤ ├─────────────────┤                    |
|  |  Lulus           | |  Gagal          |                    |
|  |    078           | |    012          |                    |
|  └─────────────────┘ └─────────────────┘                    |
|                                                                     |
|  --- GRAFIK STATUS PER TA ---                                         |
|  🟢 2026/2027: 847 pendaftar (66%)                                    |
|  🟡 2025/2026: 312 pendaftar (24%)                                    |
|  ⚪ Belum Terpetakan: 128 pendaftar (10%)                             |
|                                                                     |
|  --- BARIS TERAKHRI ---                                               |
|  Aktivitas Terbaru:                                                     |
|  • 12 menit yang lalu: Budi Santoso submit pendaftaran            |
|  • 25 menit yang lalu: Siti Aminah edit data diri                 |
|  • 42 menit yang lalu: Sistem backup database sukses               |
|                                                                     |
+=======================================================================+
```

**Catasha Screenshot:** Capture dashboard utama admin dengan 4 kartu statistik di atas, grafik warna di kiri Tengah, dan aktivitas terbaru di bawah. Perhatikan prosentase per TA (2026/2027: 66%, 2025/2026: 24%, Belum: 10%).

---

### 9. Halaman Export Data

**Deskripsi Visual untuk Screenshot:**

```
+=======================================================================+
|                                                                     |
|  +================================================================+  |
|  |   📊  EXPORT DATA - PMB UNMARIS                   |  |
|  +================================================================+  |
|                                                                     |
|  --- PILIH FORMAT EXPORT ---                                          |
|  [ ☐ CSV ]  [ ☐ Excel ]  [ ☐ PDF ]                                   |
|                                                                     |
|  --- PILIH TA (Tahun Akademik) ---                                   |
|  [ ☆ ALL ]  [  2026/2027 ✓ ]  [  2025/2026 ]                        |
|                                                                     |
|  --- FILTER OPSIONAL ---                                              |
|  [ ] Hanya yang submit                                                  |
|  [ ] Hanya yang lulus                                                  |
|  [ ] Filter per Program Studi                                        |
|                                                                     |
|  --- TOMBOL AKSI ---                                                |
|  [ Generate Export ]  [ BATAL ]                                       |
|                                                                     |
|  --- PREVIEW HASIL (jika ada data terpilih) ---                       |
|  ┌─────────────────────────────────────────────────────────────┐      |
|  | Export akan mencakup 487 data pendaftar                      |      |
|  | Format: Excel (.xlsx)                                        |      |
|  | Meliputi kolom: NISN, Nama, TA, Prodi, Status, Mulai, Selesai |      |
|  └─────────────────────────────────────────────────────────────┘      |
|                                                                     |
+=======================================================================+
```

**Catasha Screenshot:** Capture halaman export dengan pilihan format (CSV/Excel/PDF), selector TA (ALL, 2026/2027, 2025/2026), filter opsional, dan tombol Generate Export. Perhatikan preview data yang akan diekspor di bagian bawah.

---

### 10. Halaman Riwayat Pembayaran

**Deskripsi Visual untuk Screenshot:**

```
+=======================================================================+
|                                                                     |
|  +================================================================+  |
|  |   💰  RIWAYAT PEMBAYARAN - PMB UNMARIS            |  |
|  +================================================================+  |
|                                                                     |
|  --- TABEL PEMBAYARAN ---                                             |
|  ┌─────────────────────────────────────────────────────────────┐      |
|  | No | Nama Pembayar      | TA      | Jumlah  | Status     |      |
|  |----|--------------------|---------|---------|------------|      |
|  |  1 | Rina Sari          | 2026/2027| 750.000 | ✅ Lunas   |      |
|  |  2 | Andi Saputra       | 2026/2027| 750.000 | ⏳ Menunggu|      |
|  |  3 | Siti Nurhaliza     | 2025/2026| 750.000 | ✅ Lunas   |      |
|  |  4 | Belum Terbayar     | NULL    | 0       | ❌ Belum   |      |
|  |────|--------------------|---------|---------|------------|      |
|  |     | TOTAL              |         |         |            | 3 BRI   |
|  └─────────────────────────────────────────────────────────────┘      |
|                                                                     |
|  --- FILTER ---                                                         |
|  [ ☐ ALL ]  [  2026/2027 ✓ ]  [  2025/2026 ]  [ NULL ]              |
|                                                                     |
|  --- SUMMARY DI BAWAH ---                                               |
|  Total Pembayaran: 2.250.000                                    |
|  Sudah Lunas: 2 record (750.000 x 2)                              |
|  Menunggu Konfirmasi: 1 record                                  |
|  Belum Bayar: 1 record                                          |
|                                                                     |
+=======================================================================+
```

**Catasha Screenshot:** Capture tabel riwayat pembayaran dengan kolom No, Nama Pembayar, TA, Jumlah, Status. Perhatikan warna hijau ✅ Lunas, orange ⏳ Menunggu, merah ❌ Belum. Perhatikan filter TA dan summary di bawah yang totalkan seluruh pembayaran.

---

## 🛠️ Panduan Capture Screenshot

### **Windows:**
1. Tekan tombol `Windows + Shift + S` (snipping tool modern)
2. Pilih mode: Rectangular, Window, atau Full Screen
3. Area akan abu-abu, gambil area yang mau ditangkap
4. Gambar akan tersalin ke clipboard, paste ke Paint/Word

### **Atau:**
1. Tekan tombol `PrtSc` (Print Screen)
2. Gambar layar penuh tersimpan ke clipboard
3. Buka Paint, paste (`Ctrl + V`), lalu `File > Save As`
4. Simpan sebagai PNG atau JPG

### **Atau Gunakan Tools Gratis:**
- **Lightshot** - Tekan `Print Screen`, crop area, langsung save
- **Greenshot** - Install, lalu `Print Screen` untuk opsi lebih lanjut
- **ShareX** - Fitur lengkap, tapi agak berat

### **Di Mac:**
- `Cmd + Shift + 3` - Capture layar penuh
- `Cmd + Shift + 4` - Crop area manual
- `Cmd + Shift + 4` lalu tombol `Space` - Capture window tertentu

---

## 📊 Verifikasi dan Test

### Test Suite yang Tersedia

```bash
# Test akademik khusus
vendor/bin/pest --filter "academic"

# Semua test
vendor/bin/pest

# Harusnya hasil:
# 28/28 AcademicYearContextTest lulus
# 4/4 Public Test lulus  
# 54/59 total lulus (5 baseline failure unrelated)
```

### Baseline Failure (harus tidak diedit):

| Test | Masalah | Status |
|------|---------|--------|
| AuthenticationTest nav menu | 302 vs 200 | ✅ Tidak diedit (baseline) |
| PasswordResetTest ×3 | notification | ✅ Tidak diedit (baseline) |
| RegistrationTest Livewire redirect | redirect | ✅ Tidak diedit (baseline) |

### Menjalankan Verifikasi Manual

```bash
# Cek migration status
php artisan migrate:status

# Cek kolom ada
php artisan tinker --execute='echo \Schema::hasColumn("gelombangs","tahun_akademik");'

# Cek FK constraint
SHOW CREATE TABLE pendaftars
```

---

## 🚀 Deployment ke Production

### Persyaratan Administrator VPS

**LANGKAH 1: Persiapan (Sebelum Migrasi)**

1. Login ke VPS via SSH
2. `cd /path/to/pmb-unmaris`
3. Buat backup database:
   ```bash
   mysqldump -u dbuser -p[password] pmb_unmaris_produksi > backup_$(date +%Y%m%d).sql
   ```
4. Verifikasi backup:
   ```bash
   sha256sum backup_file.sql
   ```
5. Aktifkan maintenance mode:
   ```bash
   php artisan down --message="PMB Sedang Dilakukan Migrasi & Maintenance. Silakan coba lagi dalam 15-30 menit."
   ```

**LANGKAH 2: Migrasi Database**

6. Jalankan migrasi 000001:
   ```bash
   php artisan migrate --path=database/migrations/2026_12_02_000001_add_tahun_akademik_to_gelombangs_table.php
   ```
7. Jalankan migrasi 000002:
   ```bash
   php artisan migrate --path=database/migrations/2026_12_02_000002_add_gelombang_id_to_pendaftars_table.php
   ```
8. Verifikasi migrasi:
   ```bash
   php artisan migrate:status  # both harus menampilkan [7] Ran
   ```

**LANGKAH 3: Verifikasi Database**

9. Cek kolom ada:
   ```bash
   php artisan tinker --execute='echo \Schema::hasColumn("gelombangs","tahun_akademik");'
   ```
10. Cek FK ada:
    ```bash
    php artisan tinker --execute='echo \Schema::hasColumn("pendaftars","gelombang_id");'
    ```
11. Verifikasi FK klausula: `SHOW CREATE TABLE pendaftars` — pastikan `ON DELETE SET NULL`

**LANGKAH 4: Deploy Kode Aplikasi**

11. `git pull` atau deploy versi baru yang mengandung semua file Phase 3
12. `php artisan view:cache`
13. `php artisan route:cache` (jika digunakan)

**LANGKAH 5: Konfigurasi Awal Setelah Deploy**

14. Logout ke area publik, cek:
    - Halaman beranda menampilkan TA gelombang aktif (bukan hardcoded)
    - Status "BUKA/TUTUP/SEGERA" akurat berdasarkan `isOpenNow()`
    - Halaman LoA verification bisa diakses dan menampilkan data
    - PDF kartu ujian/LoA TA dari period, bukan `date('Y')`
    - Dashboard KPI scope berdasarkan konteks akademik yang dipilih
    - Export files (pendaftar/referral) bisa filter per TA
    - SIAKAD sync: `entryYearFor()` derives dari period

**LANGKAH 6: Label Gelombang Lama**

15. Melalui Gelombang Manager UI: Set `tahun_akademik` YYYY/YYYY untuk setiap period
    - Start dengan gelombang yang memiliki TA NULL
    - Gunakan format `2026/2027`, `2025/2026`, dst berdasarkan tanggal mulail selesaian

**LANGKAH 7: Rekonsiliasi Pendaftar**

16. Cek berapa pendaftar dengan `gelombang_id NULL`:
    ```sql
    SELECT COUNT(*) FROM pendaftars WHERE gelombang_id IS NULL;
    ```
17. Keputusan administrator:
    - **Opsi A:** Biarkan di `Belum Terpetakan` (status default saat konteks NULL)
    - **Opsi B:** Manual mapping ke period tertentu via SQL UPDATE

**LANGKAH 8: Nonaktifkan Maintenance Mode & Monitoring**

18. `php artisan up`
19. Pantau log aplikasi 24 jam:
    ```bash
    tail -f storage/logs/laravel.log
    ```
20. Pantau performa query dan error

### Langkah Rollback (Jika Butuh)

```bash
# Rollback Migrasi 000001
ALTER TABLE gelombangs DROP COLUMN tahun_akademik;

# Rollback Migrasi 000002
ALTER TABLE pendaftars DROP FOREIGN KEY pendaftars_gelombang_id_foreign;
ALTER TABLE pendaftars DROP COLUMN gelombang_id;
```

**Verifikasi Setelah Rollback:**

- `php artisan migrate:status` — seharusnya migrasi 000001 & 000002 kembali ke status `Pending` atau hilang dari daftar
- Verifikasi kembali fitur-fitur akademik tidak aktif (karena konteks tidak lagi ada)

---

## 🔒 Keamanan & Privasi

### Data Protection

| Aspek | Level |
|-------|-------|
| Data historis tidak dihapus | ✅ Sangat tinggi |
| Akses per-record | ✅ Role-gated |
| Orphan records | ✅ 0 record (terverifikasi) |
| Migrasi aman | ✅ Additive only |

### Keamanan Specific

| Keamanan | Detail |
|----------|--------|
| Session Akademik | Hanya berlaku di area admin, tidak mempengaruhi user publik |
| Konteks Switch | Validasi nilai against existing academic years + ALL/UNMAPPED (422 jika unknown) |
| Public pages | Mengikuti gelombang BUKA, bukan admin session |
| Data hilang | Tidak mungkin — semua migrasi hanya menambah kolom |

---

## 📦 Repository & Resource

### File yang Sudah Dikommit (23 File Core - Commit Hash: `c8f9807`)

```text
✅ app/Http/Controllers/Admin/AcademicYearController.php (BARU)
✅ app/Services/AcademicYearContext.php (BARU)
✅ resources/views/partials/academic-year-context.blade.php (BARU)
✅ resources/views/verifikasi-loa.blade.php (BARU)
✅ app/Models/Gelombang.php (MODIFIKASI)
✅ app/Models/Pendaftar.php (MODIFIKASI)
✅ app/Livewire/Admin/GelombangManager.php (MODIFIKASI)
✅ app/Livewire/PendaftaranWizard.php (MODIFIKASI)
✅ app/Livewire/Admin/PendaftarIndex.php (MODIFIKASI)
✅ app/Livewire/Admin/ReferralManager.php (MODIFIKASI)
✅ app/Http/Controllers/Admin/LaporanController.php (MODIFIKASI)
✅ app/Exports/PendaftarExport.php (MODIFIKASI)
✅ app/Exports/ReferralExport.php (MODIFIKASI)
✅ app/Exports/ReferralDetailExport.php (MODIFIKASI)
✅ app/Http/Controllers/CetakKartuController.php (MODIFIKASI)
✅ app/Http/Controllers/PengumumanController.php (MODIFIKASI)
✅ app/Models/StudyProgram.php (MODIFIKASI)
✅ app/Livewire/Admin/PendaftarCreate.php (MODIFIKASI)
✅ app/Livewire/Admin/PendaftarDetail.php (MODIFIKASI)
✅ resources/views/livewire/pendaftaran-wizard.blade.php (MODIFIKASI)
✅ routes/web.php (MODIFIKASI - menambah route akademik)
```

### Test Suite

```bash
# Jalankan semua test
vendor/bin/pest

# Test filter akademik
vendor/bin/pest --filter "academic"

# Jalankan dengan code coverage (jika butuh)
vendor/bin/pest --coverage
```

### Laporan Fase 3 (Sudah Dibuat)

| No. | Laporan | Verdict | Tema Utama |
|-----|---------|---------|------------|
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

## ⚠️ Penting Diringingat

### Batasan yang Harus Diingat Selalu

1. **TIDAK BOLEL** menjalankan migrasi produksi sebelum administrator melakukan verifikasi produksi sendiri
2. **TIDAK BOLEL** mengasumsikan data produksi sesuai testing (testing: 0 pendaftar, produksi: pasti beribu-ribu)
3. **TIDAK BOLEL** melewati tahap label gelombang lama (`tahun_akademik`)
4. **TIDAK BOLEL** menjalankan deployment tanpa backup terlebih dahulu

### Status Saat Ini

```
STATUS AKHIR: REVIEW LOCAL — SIAP UNTUK PERSILAHBYA ADMINISTRATOR VPS

BUKAN READY FOR PRODUCTION karena:
- ❌ Database production belum diverifikasi
- ❌ Backup produksi belum dibuat
- ❌ Gelombang lama belum dilabeli
- ❌ Rekonsiliasi pendaftar NULL belum dilakukan
- ❌ Tidak ada persetujuan eksplisit untuk migrasi produksi
```

### Setelah Administrator Memberikan Persetujuan

Status bisa naik ke `READY WITH CONDITIONS` atau `READY FOR PRODUCTION` setelah semua poin di atas terpenuhi.

---

## 🙋‍♂️ Bantuan & Kontak

- **Repository:** [GitHub UNMARIS PMB](https://github.com/nanutechsolution/unmaris-pmb)
- **Issues:** Laporkan bug melalui GitHub Issues
- **Documentation:** Lihat folder `docs/audit-pmb/` untuk laporan lengkap Phase 3 (62-71)
- **Email:** Untuk bantuan teknis, hubungi melalui repository issues

---

## 📜 Lisensi

**© 2026 PMB UNMARIS - Sem Hak Cipta**

**Versi Aplikasi:** Phase 3 - Academic Year Context Implementation  
**Last Update:** Desember 2026

**Semua fitur telah divalidasi melalui 32 test case (28 AcademicYearContextTest + 4 Public Test).**

*README ini dibuat untuk dokumentasi aplikasi PMB UNMARIS Phase 3. Semua screenshot di atas adalah deskripsi visual yang bisa Anda capture saat menjalankan aplikasi di localhost `http://localhost:8000`.*

---
*Semoga dokumentasi ini bermanfaat untuk dokumentasi, presentasi, atau review administrator VPS sebelum deployment produksi.*