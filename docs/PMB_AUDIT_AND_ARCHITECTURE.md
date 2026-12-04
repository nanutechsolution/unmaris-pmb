# PMB UNMARIS — Audit & Arsitektur Baru

Dokumen ini mencatat hasil audit aplikasi lama dan rancangan arsitektur pengganti.
Tanggal audit: 4 Desember 2026. Lingkup: modul Penerimaan Mahasiswa Baru.

## 1. Ringkasan Teknologi

| Komponen | Versi / Keterangan |
|---|---|
| PHP | ^8.2 (lingkungan lokal 8.4) |
| Laravel | 12 |
| Livewire | 3 + Volt |
| Auth | Breeze (session, email verification) |
| CSS | Tailwind 3 + design system `adm-*` dan komponen `x-camaba.*` |
| DB lokal | MySQL `pmb_unmaris_testing` (khusus pengembangan/uji) |
| PDF/Excel | dompdf, maatwebsite/excel |
| Tambahan lama | Sanctum + modul CBT (React) — di luar lingkup PMB |

## 2. Temuan Audit (Kondisi Lama)

### 2.1 Database
1. `pendaftars` adalah tabel "Tuhan" dengan 64 kolom: identitas, alamat, orang tua,
   sekolah, dua pilihan prodi, enam path dokumen, status pendaftaran, status
   pembayaran, nilai ujian, nilai wawancara, sinkronisasi, dan hasil seleksi.
2. Terjadi duplikasi data dan status:
   - `pendaftars.status_pendaftaran`, `pendaftars.status_pembayaran`
   - `status_trackings.status_pendaftaran`, `status_trackings.status_pembayaran`
   - `payments.status_pembayaran`
   - `documents.doc_status` (JSON) dan `pendaftars.doc_status` (JSON)
3. Enam tabel "aggregate" (`personal_infos`, `academic_histories`, `family_infos`,
   `documents`, `selection_results`, `status_trackings`, `payments`) dihubungkan
   lewat `personal_info_id`/`user_id` sehingga relasi harus dua hop dan rawan
   inkonsistensi.
4. `study_programs` menyimpan nama prodi sebagai string di `pendaftars`
   (`pilihan_prodi_1`, `pilihan_prodi_2`, `prodi_diterima`) — tidak ada FK.
   Perubahan nama/kode prodi tidak terekonsiliasi.
5. Tidak ada tabel periode PMB, tahun akademik, gelombang terpisah, jalur
   penerimaan, biaya per jalur, persyaratan dokumen, metode pembayaran, FAQ,
   kontak panitia, atau jadwal penerimaan. Sebagian besar hardcoded di view.
6. `gelombangs` mencampur periode, jadwal, dan status; `tahun_akademik` berupa
   string lepas.
7. Tidak ada unique constraint untuk mencegah tagihan ganda per pendaftar.
8. Riwayat status hanya berupa free-text `activity_logs`; tidak ada riwayat
   transisi per tahap (pembayaran/dokumen/seleksi).
9. Modul CBT (`ujian_*`) dan sinkronisasi SIAKAD berada dalam domain PMB,
   padahal di luar lingkup dan menambah tabel mati.

### 2.2 Alur & Business Logic
1. Logika status tersebar di `PendaftarService`, `PaymentService`,
   `SelectionService`, `PendaftarController`, dan beberapa Livewire.
2. `updateStatus()` memiliki aturan transisi tetapi tidak dipakai konsisten.
   Controller juga menulis status langsung.
3. Verifikasi pembayaran dapat mengubah status tanpa alasan penolakan yang
   tersimpan, tanpa riwayat, dan tanpa notifikasi.
4. Verifikasi dokumen massal (`doc_status` JSON) menyulitkan penolakan per
   dokumen dan riwayat pemeriksaan.
5. Pengajuan (`submit`) tidak memvalidasi seluruh dokumen wajib secara
   terpusat; validasi tersebar di wizard.
6. Tidak ada pemisahan jelas antara keputusan seleksi (internal) dan
   pengumuman (terlihat camaba), meski sudah ada `result_published_at`.
7. Tagihan default Rp200.000 hardcoded di service; bukan konfigurasi
   periode/jalur.
8. Prodi fallback hardcoded (`StudyProgram::DEFAULTS`) menutupi database kosong
   dan berpotensi menampilkan prodi yang tidak aktif.

### 2.3 Keamanan
1. Dokumen pribadi (KTP, KK, ijazah, bukti bayar) disimpan di disk `public`
   sehingga dapat diakses langsung via URL tanpa otorisasi.
2. `User::$fillable` memuat `role`, sehingga registrasi publik berpotensi
   mass-assignment role jika input tidak difilter (form saat ini aman, tetapi
   model tidak).
3. `Pendaftar::$guarded` berbasis blacklist; penambahan kolom baru rawan.
4. Beberapa route hanya dilindungi middleware role, tanpa policy per-record;
   akses lintas pendaftar bergantung pada query manual.
5. File upload hanya memvalidasi ekstensi/MIME dasar; tidak ada pembatasan
   ukuran terpusat per persyaratan.
6. Rate limit login/registrasi ada, tetapi reset password dan verifikasi email
   belum dipantau menyeluruh.
7. Tidak ada audit log terstruktur untuk tindakan admin (verifikasi, keputusan).

### 2.4 UI/UX
1. Identitas kampus tidak konsisten (footer admin menyebut "Universitas Maritim
   AMNI Semarang", sedangkan data situs "Universitas Stella Maris Sumba").
2. Banyak halaman admin memiliki pola tabel/filter berbeda.
3. Tombol dan halaman lama (beasiswa, referral, CBT, sinkronisasi) tidak lagi
   relevan dengan alur PMB mandiri.
4. Wizard camaba menggunakan 5 langkah yang mencampur orang tua + dokumen dan
   menyimpan draft dengan nilai placeholder `'-'`.
5. Tanggal lahir sudah dipecah (baik), tetapi ringkasan dan instruksi tindakan
   berikutnya belum terpusat di dashboard.
6. Status ditampilkan dengan istilah campuran (`submit`, `verifikasi`,
   `perbaikan`, `reject`, `perlu_perbaikan`).

### 2.5 Seeder
1. `DatabaseSeeder` membuat password hardcoded `password` untuk tiga akun.
2. `RoleSeeder` membuat akun duplikat dengan `User::create()` (gagal jika
   dijalankan ulang).
3. `StudyProgramSeeder` memakai `create()` sehingga duplikat pada eksekusi
   ulang.
4. `GelombangSeeder` membuat jadwal tanpa keterkaitan periode/tahun akademik.
5. `CamabaSeeder`/`Dummy*Seeder` membuat data pendaftar dan pembayaran palsu.
6. `SiteSettingSeeder` melakukan `truncate()` sehingga tidak idempotent.

## 3. Keputusan Arsitektur Baru

### 3.1 Prinsip
- Satu sumber kebenaran untuk setiap domain; status tidak diduplikasi.
- Semua transisi status melalui service di dalam `DB::transaction`.
- Semua data master dikelola admin (database), tanpa hardcoded fallback.
- Dokumen privat disimpan di disk `local` dan diunduh lewat route ber-otorisasi.
- Tidak ada integrasi SIAKAD/NeoFeeder/payment gateway/CBT.
- Seeder idempotent, tanpa data pendaftar/pembayaran palsu.
- Role memakai enum + matriks permission terpusat, ditegakkan lewat Gate/Policy.

### 3.2 Domain Tabel

**Master / konfigurasi**
- `academic_years`
- `admission_periods`
- `admission_waves`
- `study_programs`
- `admission_paths`
- `admission_fees` (periode × jalur)
- `document_requirements` (global atau per periode)
- `payment_methods`
- `admission_schedule_items`
- `site_settings` (key-value)
- `faqs`
- `contact_persons`
- `announcements`

**Calon mahasiswa**
- `users` (akun; role, telepon, aktif)
- `applicant_profiles` (identitas + alamat + foto)
- `applicant_educations`
- `applicant_families` (orang tua/wali)
- `applications` (pendaftaran; nomor, periode, gelombang, jalur, pilihan prodi, status)

**Pendaftaran**
- `application_documents`
- `status_histories` (satu riwayat untuk semua tahap: application/payment/document/selection)
- `activity_logs`

**Pembayaran**
- `payments` (satu tagihan per pendaftaran, unique `application_id`)

**Seleksi**
- `selection_results` (satu hasil per pendaftaran, keputusan + pengumuman)

**Sistem**
- `notifications` (Laravel database notification)
- `sessions`, `cache`, `jobs`, `password_reset_tokens`

### 3.3 Status Terpisah
| Tahap | Enum | Nilai |
|---|---|---|
| Pengajuan | `ApplicationStatus` | draft, submitted, under_review, needs_revision, verified, accepted, rejected, withdrawn |
| Pembayaran | `PaymentStatus` | unpaid, pending, verified, rejected |
| Dokumen | `DocumentStatus` | pending, approved, rejected |
| Seleksi | `SelectionStatus` | pending, passed, failed |

Aturan transisi:
- `submit` hanya jika profil, pendidikan, keluarga, pilihan, dan seluruh dokumen
  wajib sudah diunggah.
- `payment.verified` hanya dari `pending`; otomatis membuat pengajuan
  `under_review`.
- `document.approved/rejected` hanya dari `pending`; penolakan membuat pengajuan
  `needs_revision`.
- Pengajuan menjadi `verified` hanya jika pembayaran `verified` dan semua
  dokumen wajib `approved`.
- Keputusan seleksi hanya untuk pengajuan `verified`; `passed` → `accepted`,
  `failed` → `rejected`.
- Hasil hanya terlihat camaba setelah `selection_results.announced_at` diisi.

### 3.4 Alur End-to-End
Registrasi akun → verifikasi email → login → lengkapi biodata (wizard) →
unggah dokumen → review → ajukan (nomor pendaftaran + tagihan dibuat) →
unggah bukti bayar → verifikasi pembayaran (keuangan) → verifikasi dokumen
(akademik) → pengajuan terverifikasi → seleksi → keputusan → pengumuman →
hasil terlihat camaba.

## 4. Matriks Role & Permission
| Permission | admin | akademik | keuangan | camaba |
|---|---|---|---|---|
| applications.viewAny | ✓ | ✓ | ✓ | – |
| applications.view (own) | ✓ | ✓ | ✓ | ✓ |
| applications.verify | ✓ | ✓ | – | – |
| documents.verify | ✓ | ✓ | – | – |
| payments.verify | ✓ | – | ✓ | – |
| selection.manage | ✓ | ✓ | – | – |
| master.manage | ✓ | – | – | – |
| users.manage | ✓ | – | – | – |
| settings.manage | ✓ | – | – | – |
| activity.view | ✓ | ✓ | – | – |

## 5. Implementasi
Rencana 12 fase telah diimplementasikan:
1. Dokumentasi audit (dokumen ini).
2. Hapus migration/model/seeder PMB lama; bangun migration baru.
3. Enum, model, relasi, policy, middleware.
4. Service transaksi + riwayat + notifikasi.
5. Seeder idempotent (admin via env, prodi, bank, persyaratan, setting).
6. Portal publik data-driven.
7. Registrasi & wizard camaba (mobile-first).
8. Dashboard camaba, dokumen, pembayaran, hasil.
9. Dashboard admin, manajemen pendaftar, verifikasi pembayaran/dokumen.
10. Seleksi, keputusan, pengumuman.
11. Master data, pengaturan, user, audit log.
12. Testing (Pest) + perbaikan.

Status per item, hasil pengujian, dan checklist produksi ada di
`docs/PMB_IMPLEMENTATION_CHECKLIST.md`. ERD implementasi ada di
`docs/PMB_ERD.md`.

Verifikasi terakhir: `php artisan test` lulus 82 tes (444 assertion),
`php artisan migrate:fresh --seed --force` berhasil, seed ulang idempotent,
`php artisan view:cache` berhasil, dan `npm run build` berhasil.
