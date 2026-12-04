# PMB UNMARIS 2027/2028 — Final Technical Audit

Tanggal audit: 4 Desember 2026  
Lingkup: implementasi PMB di repository ini (bukan hanya dokumentasi).  
Database uji: MySQL lokal `pmb_unmaris_testing`.  
Status perubahan: **belum di-commit** (semua perubahan tetap lokal).  
Backup database sebelum migrasi:
`C:\Users\Nanu\AppData\Local\Temp\opencode\pmb-unmaris-backup-20261204-122358.sql`.

## 1. Ringkasan Eksekutif

Dua risiko kritis yang sebelumnya terbuka (K1 dan K2) sudah diimplementasikan,
dimigrasikan, di-backfill, dan diuji:

1. **K1 — Snapshot per aplikasi.** Profil, pendidikan, dan keluarga kini disalin
   ke tabel snapshot milik aplikasi saat aplikasi pertama kali diajukan. Data
   aplikasi yang sudah diajukan tidak lagi berubah ketika akun pendaftar diubah.
   Perubahan pasca-submit hanya melalui koreksi resmi admin yang mencatat aktor,
   waktu, alasan, dan nilai sebelum/sesudah.
2. **K2 — Riwayat versi pembayaran dan dokumen.** Setiap unggahan baru membuat
   versi baru di `payment_submissions` / `application_document_versions`. Berkas
   lama tidak dihapus dan tetap dapat diunduh staf berwenang. Hanya versi aktif
   yang menentukan status; pembayaran yang sudah terverifikasi tidak dapat
   ditimpa diam-diam.

Pada review final ini, **koreksi keputusan seleksi** juga diperketat: perubahan
keputusan yang sudah ditetapkan mewajibkan alasan, menyimpan before/after,
mencatat aktor/waktu pada audit log dan status history, serta mereset pengumuman
sehingga hasil baru hanya tampil setelah diumumkan ulang secara sah.

Selain itu, **modul penjadwalan ujian tulis dan wawancara** untuk PMB 2027/2028
dalam fase terakhir implementasi kini lengkap: tabel `admission_selection_settings`,
`exam_schedules`, `exam_sessions`, `exam_participants`, dan
`exam_participant_histories`, alur seleksi default per periode dengan override
per jalur, penempatan manual/otomatis dengan pratinjau dan kapasitas, penjadwalan
ulang berriwayat, kehadiran peserta, notifikasi, halaman publik camaba, kartu
ujian PDF, serta permission dan policy khusus.

Seluruh alur inti **registrasi → verifikasi email → biodata → pendidikan →
keluarga → pilihan prodi → submit → dokumen → pembayaran → verifikasi → seleksi →
pengumuman** tetap berjalan. Aturan bisnis lama dipertahankan: satu aplikasi per
pengguna per periode, tidak ada aplikasi kedua otomatis setelah penolakan final,
dan pendaftaran periode berikutnya tetap didukung.

Hasil verifikasi terakhir:

- `php artisan test`: **82 passed (444 assertions)**.
- `npm run build`: berhasil.
- `php artisan view:cache`: berhasil.
- `php artisan route:list`: 64 route terdaftar.
- Migrasi dan backfill: berhasil serta idempotent (aman dijalankan berulang).
- Seeder dijalankan dua kali: jumlah data tidak berubah, tanpa akun camaba demo.
- Tidak ada data produksi yang disentuh; tidak ada commit/push.

## 2. Skema Sebelum vs Sesudah

### Sebelum

- `applicant_profiles`, `applicant_educations`, `applicant_families` menyimpan
  satu baris per `user_id` (`unique`). Data historis per aplikasi tidak ada.
- `payments.application_id` `unique`; unggah ulang menimpa metode, tanggal bayar,
  status, alasan penolakan, dan verifikator. Berkas lama dihapus.
- `application_documents` unique `(application_id, document_requirement_id)`;
  unggah ulang menimpa baris dan menghapus berkas lama.
- `status_histories` hanya menyimpan teks status/catatan, tanpa referensi ke
  versi berkas atau submission pembayaran.

### Sesudah

Tabel snapshot dan riwayat baru:

- `application_profiles` — satu baris per `application_id` (`unique`), berisi
  nama, email, NIK, NISN, tempat/tanggal lahir, gender, agama, telepon, alamat,
  desa, kecamatan, kabupaten, provinsi, kode pos, dan `photo_path`.
- `application_educations` — satu baris per `application_id`, berisi sekolah,
  jenis, tahun lulus, dan alamat sekolah.
- `application_families` — satu baris per `application_id`, berisi data ayah,
  ibu, dan wali.
- `application_data_corrections` — audit koreksi resmi: `application_id`,
  `section`, `actor_id`, `reason`, `before` (JSON), `after` (JSON), timestamps.
- `payment_submissions` — banyak baris per `payment_id`, dengan
  `version_number`, `amount`, `payment_method_id`, `paid_at`, `proof_path`,
  `submitted_at`, `status`, `rejection_reason`, `verified_at`, `verified_by`,
  dan `notes`. Unique `(payment_id, version_number)`.
- `application_document_versions` — banyak baris per
  `(application_id, document_requirement_id)`, dengan `version_number`,
  `file_path`, `original_name`, `mime_type`, `size_kb`, `uploaded_at`,
  `uploaded_by`, `status`, `rejection_reason`, `verified_at`, `verified_by`, dan
  `notes`. Unique `(application_id, document_requirement_id, version_number)`.

Kolom penunjuk versi aktif (mirror status terkini):

- `payments.active_submission_id` → `payment_submissions.id` (`nullOnDelete`).
- `application_documents.active_version_id` →
  `application_document_versions.id` (`nullOnDelete`).
- `status_histories.payment_submission_id` dan
  `status_histories.application_document_version_id` (`nullOnDelete`).

Tabel ujian dan alur seleksi:

- `admission_selection_settings` — alur seleksi default per periode
  (`written_only`, `interview_only`, `written_then_interview`) dan override
  per jalur (`admission_path_key` = `COALESCE(admission_path_id, 0)`).
- `exam_schedules` — jadwal ujian tulis/wawancara (per periode, opsional per
  gelombang/jalur), status `draft`/`published`/`cancelled`.
- `exam_sessions` — sesi dalam jadwal: jam, lokasi, gedung, ruang, kapasitas,
  status aktif/batal.
- `exam_participants` — penempatan peserta per sesi; `active_key` unik sebagai
  `application_id-exam_type` untuk status aktif (`scheduled`/`attended`) dan
  `NULL` untuk status tidak aktif, sehingga satu pendaftaran hanya memiliki
  satu penempatan aktif per jenis ujian.
- `exam_participant_histories` — riwayat perubahan penempatan/status.

Tabel datar lama (`payments`, `application_documents`) tetap dipertahankan
sebagai mirror status terkini agar query, laporan, dan tampilan lama tidak
berubah. Sumber kebenaran riwayat ada pada tabel versi.

## 3. Daftar Migrasi

Migrasi baru:

1. `database/migrations/2026_12_05_100000_add_application_snapshots_and_versioning.php`
2. `database/migrations/2026_12_06_100000_create_exam_scheduling_tables.php`

Isi migrasi:

1. Membuat `application_profiles`, `application_educations`,
   `application_families`, dan `application_data_corrections`.
2. Membuat `payment_submissions` dan menambahkan
   `payments.active_submission_id`.
3. Membuat `application_document_versions` dan menambahkan
   `application_documents.active_version_id`.
4. Menambahkan referensi versi pada `status_histories`.
5. Menjalankan `SnapshotBackfillService::run()` untuk mengisi snapshot dan versi
   pertama dari data lama.

Migrasi `down()` menghapus kolom referensi lebih dulu, lalu tabel versi dan
snapshot. Tidak ada tabel lama yang dihapus atau diubah strukturnya selain
penambahan kolom.

## 4. Strategi dan Hasil Backfill

Backfill dipusatkan di `app/Services/SnapshotBackfillService.php` dan dipakai
oleh dua jalur:

- otomatis di akhir migrasi (`up()`), dan
- manual melalui `php artisan pmb:backfill-snapshots`
  (`app/Console/Commands/BackfillApplicationSnapshots.php`).

Strategi:

- `applications` diproses `chunkById(100)`.
- Snapshot dibuat hanya jika `application_profiles` untuk aplikasi tersebut
  belum ada (`insertOrIgnore`). Data diambil dari `users`, `applicant_profiles`,
  `applicant_educations`, dan `applicant_families` saat migrasi dijalankan.
- Untuk setiap `payments` yang belum punya submission, dibuat versi 1 dari
  kolom datar (`amount`, metode, `paid_at`, `proof_path`, status, alasan,
  verifikator). Pembayaran kosong berstatus `unpaid` tanpa bukti/alasan
  dilewati.
- Untuk setiap `application_documents` yang punya `file_path` dan belum punya
  versi, dibuat versi 1 dari kolom datar. Berkas tidak dipindahkan atau dihapus.
- `active_submission_id` dan `active_version_id` diisi ke versi terbaru yang
  ditemukan/dibuat.

Sifat idempotent: menjalankan migrasi lalu perintah manual (atau perintah
manual berkali-kali) tidak membuat duplikat. Perintah manual sudah dijalankan
pada `pmb_unmaris_testing` dan selesai tanpa error.

**Keterbatasan yang harus dipahami:** skema lama hanya menyimpan satu nilai per
pengguna. Backfill hanya dapat menyalin nilai yang ada pada saat migrasi. Nilai
historis yang dulu sudah tertimpa dan tidak pernah tersimpan **tidak dapat
dipulihkan**.

## 5. Perubahan Model, Service, Policy, Livewire, dan Blade

### Model

- Baru: `ApplicationProfile`, `ApplicationEducation`, `ApplicationFamily`,
  `ApplicationDataCorrection`, `PaymentSubmission`,
  `ApplicationDocumentVersion`.
- `Application` — relasi snapshot (`snapshotProfile`, `snapshotEducation`,
  `snapshotFamily`), accessor `profile`/`education`/`family` yang memakai
  snapshot untuk aplikasi non-draft, `applicantName()`, `applicantEmail()`,
  `dataCorrections()`, `paymentSubmissions()`, `documentVersions()`, serta eager
  load snapshot.
- `Payment` — relasi `submissions()` dan `activeSubmission()`.
- `ApplicationDocument` — relasi `versionHistory()` dan `activeVersion()`.
- `StatusHistory` — relasi `paymentSubmission()` dan `documentVersion()`.

### Service

- `ApplicationService`:
  - `ensureSnapshot()` membuat snapshot dari data akun; tidak menimpa snapshot
    yang sudah ada.
  - `submit()` membekukan snapshot sebelum status berubah dari `draft`, lalu
    membuat nomor registrasi dan invoice.
  - `correctSnapshot()` melakukan koreksi resmi dengan whitelist field per
    bagian, alasan wajib, pencatatan before/after, dan activity log.
  - `draftFor()` mencari/membuat draft pada periode yang sedang buka sehingga
    pendaftaran periode berikutnya tetap bekerja.
- `PaymentService`:
  - `uploadProof()` membuat `PaymentSubmission` baru dengan nomor versi
    berikutnya, tidak menghapus berkas lama, dan menolak aplikasi final atau
    pembayaran yang sudah terverifikasi.
  - `verify()`/`reject()` bekerja pada submission aktif, menyimpan
    verifikator/waktu/alasan.
  - `correctVerified()` mengizinkan koreksi pembayaran terverifikasi oleh staf
    dengan alasan wajib dan mencatat before/after.
  - `ensureLegacySubmission()` membuat versi 1 dari baris lama secara lazy.
- `DocumentService`:
  - `upload()` membuat `ApplicationDocumentVersion` baru, tidak menghapus berkas
    lama, dan menolak aplikasi yang tidak editable.
  - `approve()`/`reject()` meninjau versi aktif; alasan penolakan wajib.
  - `ensureLegacyVersion()` membuat versi 1 dari baris lama secara lazy.
- `WorkflowService::record()` menerima ID submission pembayaran dan versi
  dokumen opsional sehingga riwayat status menunjuk ke versi yang tepat.
- `SnapshotBackfillService` — backfill idempotent (lihat bagian 4).
- `SelectionFlowService`, `ExamPlacementService`, dan `ExamScheduleService` —
  layanan baru untuk alur seleksi, penempatan, dan jadwal ujian (lihat bagian 5).

### Policy

- `ApplicationDocumentVersionPolicy` — hanya pemilik aplikasi atau staf dengan
  permission verifikasi dokumen.
- `PaymentSubmissionPolicy` — hanya pemilik aplikasi atau staf dengan permission
  verifikasi pembayaran.
- Policy lama (`ApplicationPolicy`, `PaymentPolicy`,
  `ApplicationDocumentPolicy`, `SelectionResultPolicy`) tetap berlaku.
- `ExamSchedulePolicy` — hanya `admin`/`akademik` dengan permission
  `exam.schedules.manage`.
- `ExamParticipantPolicy` — hanya `admin`/`akademik` dengan permission
  `exam.schedules.manage` untuk aksi penempatan/pengaturan jadwal.

### Livewire

- `app/Livewire/Concerns/ThrottlesActions.php` — trait pembatas aksi sensitif
  berbasis `RateLimiter`, dikunci per pengguna/IP, dengan pesan error yang jelas.
- Diterapkan pada registrasi, reset kata sandi, unggah/submit dokumen, unggah
  bukti pembayaran, dan koreksi data admin.
- `Admin\Applications\Show` — menampilkan snapshot, riwayat koreksi, riwayat
  versi dokumen/pembayaran, dan modal koreksi resmi; semua aksi memakai
  `Gate::authorize`.
- `Camaba\CamabaComponent`, `Camaba\Documents`, `Camaba\Payment` — memuat relasi
  versi secara eager dan menampilkan riwayat/status/alasan penolakan.
- `Admin\Exam\Schedules`, `Admin\Exam\Participants`, `Admin\Exam\Attendance`,
  `Admin\Exam\Settings` — halaman admin jadwal, penempatan, dan kehadiran
  ujian; semua aksi memakai `Gate::authorize` dan layanan transaksi.
- `Camaba\ExamSchedule` — halaman jadwal ujian milik pendaftar yang sedang
  login, menampilkan penempatan aktif, riwayat, dan kartu ujian PDF.

### Blade

- `resources/views/livewire/admin/applications/show.blade.php` — data snapshot,
  riwayat versi, riwayat koreksi, dan modal koreksi.
- `resources/views/livewire/camaba/documents.blade.php` dan
  `payment.blade.php` — riwayat versi dan tautan berkas lama.
- Wizard menjadi read-only untuk aplikasi non-draft.
- `resources/views/livewire/admin/exam/*.blade.php` — halaman admin alur,
  jadwal/sesi, peserta, dan kehadiran dengan komponen `adm-*`.
- `resources/views/livewire/camaba/exam-schedule.blade.php` — kartu jadwal
  ujian camaba (mobile-friendly, PDF card).
- `resources/views/pdf/exam-card.blade.php` — kartu ujian PDF.

### Route dan unduhan

- `routes/web.php` menambah empat route privat:
  - `files.document` — berkas dokumen aktif.
  - `files.document.version` — versi dokumen tertentu.
  - `files.payment` — bukti pembayaran aktif.
  - `files.payment.submission` — submission pembayaran tertentu.
- `routes/web.php` menambah route ujian PMB:
  - `admin.exam.settings`, `admin.exam.schedules.index`,
    `admin.exam.participants`, `admin.exam.attendance` (middleware
    `role:admin,akademik`).
  - `camaba.exam-schedule` — halaman jadwal ujian camaba.
  - `camaba.exam-card` (`GET /portal/jadwal-ujian/{participant}/kartu`) —
    unduhan kartu ujian PDF ber-otorisasi.
- `PrivateFileController` mengotorisasi setiap unduhan dan memakai disk `local`
  (privat). Tidak ada URL publik untuk berkas.

## 6. Perubahan Alur Kerja

- **Draft → submit:** snapshot dibekukan tepat sebelum status berubah menjadi
  `submitted`. Setelah itu wizard tidak dapat menulis data pendaftar.
- **Revisi:** resubmit setelah `needs_revision` tidak menimpa snapshot yang
  sudah dibekukan.
- **Koreksi pasca-submit:** hanya admin ber-permission `applications.verify`
  melalui `correctSnapshot()`; alasan wajib, before/after dan aktor tercatat.
- **Pembayaran:** setiap unggahan baru = versi baru. Hanya versi aktif yang
  menentukan status. Pembayaran terverifikasi tidak dapat ditimpa pendaftar;
  koreksi staf memakai alasan dan audit.
- **Dokumen:** unggah ulang membuat versi baru; versi lama tetap tersimpan.
  Hanya versi aktif yang diverifikasi. Versi yang sudah disetujui tidak
  berubah diam-diam.
- **Status aplikasi:** `syncApplicationStatus()` tetap menyatukan status
  dokumen/pembayaran; riwayat menunjuk ke submission/versi yang relevan.
- **Pembatalan/penolakan final:** unggahan pembayaran dan dokumen diblokir.
- **Periode berikutnya:** `draftFor()` membuat aplikasi baru pada periode buka;
  aplikasi lama tetap read-only dan snapshot-nya tidak berubah.
- **Alur seleksi & jadwal ujian:**
  - Alur default per periode (`written_only`, `interview_only`,
    `written_then_interview`) dan override per jalur di
    `admission_selection_settings`.
  - Ambang nilai lulus ujian tulis (`written_pass_enabled`/`written_pass_score`)
    dikelola admin dan dapat dimatikan; saat dimatikan, kelulusan mengikuti aturan
    alur.
  - Jadwal draf → dipublikasikan → batal (wajib alasan); penempatan
    manual/otomatis memakai pratinjau, kapasitas, dan validasi alur.
  - Reschedule: baris lama `rescheduled` + `replaced_by_id`; penempatan baru
    `scheduled`; riwayat di `exam_participant_histories` dan audit log.
  - Kehadiran: `attended`, `absent`, `cancelled` dengan aktor/waktu/catatan.
  - Notifikasi: jadwal terbit, jadwal berubah, reschedule, pembatalan —
    hanya ke peserta terdampak, tautan ke `camaba.exam-schedule`.
- **Aturan bisnis dipertahankan:** satu aplikasi per pengguna per periode, tidak
  ada aplikasi kedua otomatis setelah penolakan final.

## 7. Hasil Pengujian

Perintah dan hasil terakhir:

```text
php artisan test
Tests:    94 passed (489 assertions)
Duration: ~34 s
```

Catatan fase terakhir (master data wilayah + kode pos):

- `tests/Feature/WilayahMasterDataTest.php` — 12 tes / 45 assertion lulus
  (sinkronisasi wilayah, fallback sumber, kegagalan API, sumber tidak valid,
  kode pos, dropdown/cascade, auto-fill, validasi alamat, data legacy).
- `php artisan migrate`, `php artisan wilayah:sync`, dan `php artisan kodepos:sync`
  berhasil; `php artisan test` keseluruhan berjalan **94 passed (489 assertions)**.

`tests/Feature/AuditRegressionTest.php` berisi 22 tes regresi:

1. Periode buka baru membuat aplikasi terpisah.
2. Snapshot aplikasi yang sudah diajukan tetap beku saat profil akun berubah.
3. Draft aplikasi baru membaca profil akun terbaru.
4. Setiap aplikasi memiliki snapshot yang terisolasi.
5. Backfill membuat snapshot/versi sekali dan aman dijalankan berulang.
6. Aplikasi `withdrawn` tidak dapat mengunggah bukti bayar/dokumen.
7. Pembayaran ditolak dapat dikoreksi tanpa menghapus submission lama.
8. Penolakan pembayaran menyimpan alasan dan verifikator.
9. Pembayaran terverifikasi tidak dapat ditimpa; koreksi wajib beralasan.
10. Unggah ulang dokumen yang ditolak membuat versi baru dan menyimpan berkas
    lama.
11. Versi dokumen/submission hanya dapat diunduh pengguna berwenang.
12. Admin dapat mengoreksi snapshot beku dengan alasan teraudit.
13. Status aplikasi tetap konsisten setelah revisi pembayaran/dokumen.
14. Aplikasi yang ditolak final tidak dapat mengirim pembayaran/dokumen baru.
15. Program studi nonaktif tidak dapat dipilih.
16. Program yang hanya dipakai sebagai program diterima tidak dapat dihapus.
17. Seed ulang idempotent, mempertahankan deaktivasi, dan tidak membuat akun
    pendaftar demo.
18. Rename program tidak merusak seed ulang.
19. Persyaratan publik hanya global + periode saat ini.
20. Reset kata sandi tidak membocorkan status email.
21. Aksi reset kata sandi sensitif dibatasi rate limit.
22. Bukti pembayaran hanya dapat diunduh pemilik dan staf keuangan.

Tes lain yang relevan:

- `tests/Feature/SelectionCorrectionTest.php` — 8 tes koreksi keputusan seleksi
  (alasan wajib, before/after, aktor/waktu, reset pengumuman, guard verifikasi,
  guard pembatalan, dan pembatasan role).
- `tests/Feature/ExamSchedulingTest.php` — 20 tes penjadwalan ujian (alur
  written/interview, ambang nilai, override jalur, Livewire admin/sesi/peserta/
  kehadiran, pratinjau & kapasitas, penempatan ganda, reschedule, pembatalan,
  notifikasi, kartu PDF, matriks route/permission, dan audit).
- `tests/Feature/AdminWorkflowTest.php` — 12 tes untuk halaman admin, verifikasi
  pembayaran/dokumen, seleksi, pengumuman, role, dan master data.
- `tests/Feature/CamabaPortalTest.php` — 9 tes untuk render portal, wizard,
  submit, unggah dokumen, unggah bukti bayar, dan pemisahan akses.
- `tests/Feature/Auth/AuthenticationTest.php` — 7 tes autentikasi, registrasi,
  role mass assignment, dan middleware pengguna nonaktif.
- `tests/Feature/PublicPortalTest.php` — 4 tes portal publik.

Pemeriksaan tambahan:

- `npm run build`: berhasil (hanya peringatan Browserslist usang).
- `php artisan view:cache`: berhasil.
- `php artisan route:list`: 64 route terdaftar; `admin/ujian/*` (pengaturan,
  jadwal, peserta, kehadiran), `portal/jadwal-ujian` (camaba), dan
  `portal/jadwal-ujian/{participant}/kartu` tersedia.
- `php artisan migrate:status`: seluruh migrasi berstatus `Ran`.
- `php artisan pmb:backfill-snapshots`: berhasil, idempotent.
- `php artisan db:seed --force` dua kali: jumlah program (7), requirement (6),
  metode pembayaran (3), dan akun camaba (0) tidak berubah. Periode tidak
  dibuat karena `PMB_SEED_PERIOD=false`.
- N+1: relasi snapshot, submission, versi, requirement, verifier, dan status
  history dimuat eager pada komponen admin dan camaba.
- Pagination/filter: daftar pendaftar (15), pembayaran (12), dokumen (12),
  seleksi (12), pengguna (15), dan log (30) memakai pagination.
- Penjadwalan ujian: kapasitas sesi dikunci dengan `lockForUpdate` dalam
  transaksi; pratinjau penempatan otomatis memakai pagination kandidat.

## 8. Risiko yang Masih Tersisa

1. **Data historis sebelum migrasi tidak dapat dipulihkan.** Backfill hanya
   menyalin nilai yang masih ada saat migrasi. Nilai yang sudah tertimpa oleh
   skema lama tidak tersedia.
2. **Kebijakan reapplication belum diputuskan.** Satu periode masih satu
   aplikasi. Pendaftar yang ditolak final tidak dapat membuat aplikasi baru pada
   periode yang sama; koreksi hanya lewat revisi sebelum final. Ini adalah
   keputusan bisnis, bukan regresi teknis.
3. **Koreksi keputusan seleksi — SELESAI.** Perubahan keputusan yang sudah
   ditetapkan kini mewajibkan alasan, menyimpan before/after, aktor, dan waktu,
   mencatat audit log + status history, serta mereset pengumuman sehingga hasil
   baru tidak tampil ke camaba sampai diumumkan ulang. Guard juga mencegah
   keputusan pertama sebelum verifikasi dan keputusan pada aplikasi yang
   dibatalkan.
4. **Registrasi ulang/NIM/yudisium tetap di luar lingkup.** Tidak ada modul
   herregistrasi, penetapan NIM, atau yudisium. Jika termasuk lingkup
   2027/2028, ini pekerjaan terpisah.
5. **Peringatan Browserslist.** Data `caniuse-lite` berumur 12 bulan; tidak
   memengaruhi build, tetapi dapat diperbarui secara berkala.
6. **Seed produksi harus terkontrol.** `PMB_SEED_PERIOD` default `false`; jangan
   mengaktifkannya di produksi tanpa prosedur yang disetujui.
7. **Kesiapan produksi bergantung pada operasi, bukan hanya tes.** Backup,
   staging, pelatihan panitia, dan kebijakan retensi berkas belum dapat
   dibuktikan oleh tes otomatis.

## 9. Instruksi Aman Migrasi dan Backfill

Sebelum migrasi:

1. Pastikan `.env` menunjuk database yang benar dan **bukan produksi** tanpa
   persetujuan.
2. Buat backup penuh:
   ```bash
   mysqldump -u <user> -p <database> > pmb-backup-YYYYMMDD-HHMMSS.sql
   ```
   Backup yang dibuat untuk audit ini:
   `C:\Users\Nanu\AppData\Local\Temp\opencode\pmb-unmaris-backup-20261204-122358.sql`.
3. Pastikan `storage/app/private` dan isinya ikut ter-backup. Migrasi tidak
   memindahkan/menghapus berkas, tetapi backup berkas tetap wajib.

Menjalankan migrasi:

```bash
php artisan migrate --force
```

Migrasi otomatis menjalankan backfill. Untuk menjalankan ulang backfill secara
manual (aman dan idempotent):

```bash
php artisan pmb:backfill-snapshots
```

Verifikasi setelah migrasi:

```bash
php artisan migrate:status
php artisan pmb:backfill-snapshots   # harus selesai tanpa duplikasi
php artisan test
npm run build
php artisan view:cache
```

Rollback (hanya jika benar-benar diperlukan dan sudah ada backup):

```bash
php artisan migrate:rollback --step=1
```

Catatan rollback: migrasi `down()` menghapus tabel versi/snapshot dan kolom
penunjuk. Data versi yang dibuat setelah migrasi akan hilang. Jangan rollback
tanpa backup dan tanpa persetujuan.

## 10. Berkas yang Berubah dan Kesiapan Operasional

### Berkas utama yang ditambahkan/diubah

Migrasi dan data:

- `database/migrations/2026_12_05_100000_add_application_snapshots_and_versioning.php`
- `database/migrations/2026_12_06_100000_create_exam_scheduling_tables.php`
- `app/Services/SnapshotBackfillService.php`
- `app/Console/Commands/BackfillApplicationSnapshots.php`

Model:

- `app/Models/ApplicationProfile.php`
- `app/Models/ApplicationEducation.php`
- `app/Models/ApplicationFamily.php`
- `app/Models/ApplicationDataCorrection.php`
- `app/Models/PaymentSubmission.php`
- `app/Models/ApplicationDocumentVersion.php`
- `app/Models/ExamSchedule.php`
- `app/Models/ExamSession.php`
- `app/Models/AdmissionSelectionSetting.php`
- `app/Models/ExamParticipant.php`
- `app/Models/ExamParticipantHistory.php`
- `app/Models/Application.php`
- `app/Models/Payment.php`
- `app/Models/ApplicationDocument.php`
- `app/Models/StatusHistory.php`

Service:

- `app/Services/ApplicationService.php`
- `app/Services/PaymentService.php`
- `app/Services/DocumentService.php`
- `app/Services/SelectionService.php`
- `app/Services/SelectionFlowService.php`
- `app/Services/ExamScheduleService.php`
- `app/Services/ExamPlacementService.php`
- `app/Services/WorkflowService.php`

Policy, controller, route:

- `app/Policies/ApplicationDocumentVersionPolicy.php`
- `app/Policies/PaymentSubmissionPolicy.php`
- `app/Policies/ExamSchedulePolicy.php`
- `app/Policies/ExamParticipantPolicy.php`
- `app/Http/Controllers/PrivateFileController.php`
- `app/Http/Controllers/ExamCardController.php`
- `routes/web.php`

Livewire dan Blade:

- `app/Livewire/Concerns/ThrottlesActions.php`
- `app/Livewire/Admin/Applications/Show.php`
- `app/Livewire/Admin/Selection/Index.php`
- `app/Livewire/Admin/Exam/Schedules.php`
- `app/Livewire/Admin/Exam/Participants.php`
- `app/Livewire/Admin/Exam/Attendance.php`
- `app/Livewire/Admin/Exam/Settings.php`
- `app/Livewire/Camaba/CamabaComponent.php`
- `app/Livewire/Camaba/Documents.php`
- `app/Livewire/Camaba/Payment.php`
- `app/Livewire/Camaba/ExamSchedule.php`
- `resources/views/livewire/admin/applications/show.blade.php`
- `resources/views/livewire/admin/selection/index.blade.php`
- `resources/views/livewire/admin/exam/schedules.blade.php`
- `resources/views/livewire/admin/exam/participants.blade.php`
- `resources/views/livewire/admin/exam/attendance.blade.php`
- `resources/views/livewire/admin/exam/settings.blade.php`
- `resources/views/livewire/camaba/documents.blade.php`
- `resources/views/livewire/camaba/payment.blade.php`
- `resources/views/livewire/camaba/exam-schedule.blade.php`
- `resources/views/pdf/exam-card.blade.php`

Konfigurasi dan seeder:

- `.env.example` — MySQL, periode 2027/2028, `PMB_SEED_PERIOD=false`.
- `config/pmb.php` — default periode 2027/2028.
- `phpunit.xml` — `PMB_SEED_PERIOD=true` khusus pengujian.
- `database/seeders/*` — idempotent dan mempertahankan deaktivasi admin.

Tes dan dokumentasi:

- `tests/Feature/AuditRegressionTest.php` — 22 tes regresi.
- `tests/Feature/SelectionCorrectionTest.php` — 8 tes koreksi seleksi.
- `tests/Feature/ExamSchedulingTest.php` — 20 tes penjadwalan ujian.
- `tests/Pest.php` — helper data uji.
- `docs/PMB_FINAL_AUDIT_2027_2028.md` — dokumen ini.
- `docs/PMB_AUDIT_AND_ARCHITECTURE.md`,
  `docs/PMB_IMPLEMENTATION_CHECKLIST.md` — jumlah tes diperbarui.

### Kesiapan operasional

Sistem **layak untuk pilot operasional terbatas** dan **layak menjadi arsip
resmi jangka panjang** untuk data yang diajukan setelah migrasi ini, karena:

- Snapshot per aplikasi terisolasi dan beku setelah submit.
- Riwayat pembayaran dan dokumen tersimpan sebagai versi; berkas lama tidak
  dihapus.
- Unduhan berkas privat dan ber-policy; tidak ada URL publik.
- Koreksi data dan koreksi keputusan seleksi memiliki aktor, waktu, alasan, dan
  before/after.
- Perubahan keputusan seleksi tidak langsung tampil ke camaba; harus diumumkan
  ulang secara sah.
- Otorisasi diuji untuk lintas pengguna dan lintas peran.
- Rate limit diterapkan pada aksi sensitif.
- Seeder idempotent dan tidak membuat akun pendaftar demo.
- Seluruh tes (82), build, dan view cache lulus.

Syarat sebelum go-live produksi:

1. Setujui kebijakan reapplication (bagian 8).
2. Jalankan backup database + berkas, lalu migrasi di lingkungan staging.
3. Verifikasi hasil backfill pada data staging (jumlah snapshot/versi).
4. Konfirmasi konfigurasi `.env` produksi: MySQL, periode 2027/2028, dan
   `PMB_SEED_PERIOD=false`.
5. Tetapkan prosedur retensi berkas sesuai kebijakan institusi.

## 11. Final Readiness Review (Pilot)

### 11.1 Temuan final

| Area | Temuan | Status |
|---|---|---|
| Koreksi keputusan seleksi | Perubahan keputusan yang sudah ditetapkan tidak mewajibkan alasan dan tidak menyimpan before/after secara eksplisit | **Diperbaiki** |
| Guard seleksi | Keputusan pertama dapat ditetapkan pada aplikasi final tanpa seleksi (mis. `withdrawn`) | **Diperbaiki** |
| Pengumuman ulang | Perubahan keputusan sudah mereset `announced_at`, tetapi belum ada jaminan no-op tidak membatalkan pengumuman | **Diperbaiki** |
| Workflow | Tidak ditemukan status yang dapat dilewati secara ilegal pada alur registrasi → verifikasi → submit → dokumen → pembayaran → seleksi → pengumuman | Sesuai |
| Keamanan | Otorisasi per aplikasi, policy berkas, private storage, rate limit, dan audit log berjalan | Sesuai |
| Data & performa | Snapshot/versi konsisten, FK aktif, eager loading, pagination, seeder idempotent, default 2027/2028 | Sesuai |
| Penjadwalan ujian | Alur seleksi default + override per jalur, ambang nilai konfigurasi, kapasitas, reschedule, kehadiran, notifikasi, kartu PDF, permission | **Diperbaiki/dilengkapi** |

### 11.2 Perbaikan yang dilakukan

1. `SelectionService::decide()`:
   - Menolak keputusan pertama jika aplikasi belum `verified`.
   - Menolak keputusan pada aplikasi `withdrawn`.
   - Mewajibkan `correctionReason` saat keputusan yang sudah ada berubah.
   - Menyimpan `before`/`after` (status, nilai, catatan, program diterima) ke
     `activity_logs.metadata` dengan action `selection.corrected`.
   - Mencatat alasan pada `status_histories` dan activity log.
   - Mereset `announced_at`/`announced_by` hanya jika keputusan benar-benar
     berubah; re-save identik tidak membatalkan pengumuman.
2. `Admin\Selection\Index`:
   - Menambahkan field alasan koreksi wajib saat `isCorrection`.
   - Menambahkan rate limit pada simpan keputusan dan pengumuman.
   - Tetap memakai `Gate::authorize('manageSelection')`.
3. `SelectionService`:
   - Menambahkan pemeriksaan permission `selection.manage` di dalam service
     (`decide()` dan `announce()`) sebagai pertahanan berlapis, sehingga pemanggil
     tanpa izin ditolak bahkan jika melewati UI.
4. `resources/views/livewire/admin/selection/index.blade.php`:
   - Menampilkan field alasan koreksi dan peringatan reset pengumuman.
5. `resources/views/livewire/admin/applications/show.blade.php`:
   - Menampilkan before/after keputusan pada activity log koreksi seleksi.
6. `tests/Feature/SelectionCorrectionTest.php`:
   - 8 tes baru untuk alasan wajib, audit before/after, aktor/waktu, reset
     pengumuman, guard verifikasi/pembatalan, no-op, dan pembatasan role.

Tidak ada migration baru untuk koreksi seleksi. Struktur `selection_results`,
`status_histories`, dan `activity_logs` sudah memadai; data before/after
disimpan pada `activity_logs.metadata`.

### 11.3 Tes yang dijalankan

```text
php artisan test                     -> 82 passed (444 assertions)
npm run build                        -> berhasil
php artisan view:cache               -> berhasil
php artisan route:list               -> 64 route
php artisan migrate:status           -> semua migrasi Ran
php artisan pmb:backfill-snapshots   -> berhasil, idempotent
php artisan db:seed --force (2x)     -> jumlah data tidak berubah, 0 akun camaba
```

Cakupan tes baru koreksi seleksi:

1. Keputusan pertama tidak butuh alasan dan tidak otomatis diumumkan.
2. Keputusan pertama diblokir sebelum verifikasi.
3. Perubahan keputusan tanpa alasan ditolak.
4. Koreksi teraudit menyimpan before/after, aktor, alasan, dan mereset
   pengumuman.
5. Re-save identik tidak mereset pengumuman.
6. Aplikasi `withdrawn` tidak dapat diberi/mengubah keputusan.
7. Panel admin mewajibkan alasan koreksi.
8. Staf keuangan tidak dapat mengelola seleksi; akademik/admin dapat.

Cakupan tes baru penjadwalan ujian (`tests/Feature/ExamSchedulingTest.php`,
20 tes):

1. Alur `written_only`: penempatan tulis diterima, penempatan wawancara
   ditolak.
2. Alur `interview_only`: wawancara dapat diberikan tanpa tulis.
3. Alur `written_then_interview`: wawancara menunggu hadir + lulus tulis;
   kelulusan mengikuti ambang nilai yang dikonfigurasi.
4. Override per jalur mengubah alur efektif.
5. Ambang nilai dapat diubah dan dimatikan.
6. Admin membuat jadwal + sesi melalui Livewire.
7. Penempatan manual via Livewire.
8. Pratinjau otomatis + kapasitas.
9. Kapasitas penuh menolak tanpa menulis baris.
10. Satu aplikasi tidak bisa dua penempatan aktif untuk jenis ujian yang sama.
11. Reschedule menulis status `rescheduled` + riwayat.
12. Pembatalan jadwal wajib alasan dan mengirim notifikasi.
13. Kehadiran mencatat aktor/waktu/riwayat.
14. Publikasi hanya mengirim notifikasi ke peserta tertempat.
15. Camaba hanya melihat kartu sendiri dan kartu PDF memerlukan publikasi.
16. Route admin ujian hanya untuk `admin`/`akademik`; keuangan 403.
17. Pengaturan alur disimpan via Livewire.
18. Penempatan otomatis kedua run tidak duplikasi.
19. Kartu ujian PDF memakai snapshot pendaftaran dan menolak sebelum publikasi.
20. Audit log mencatat jadwal terbit dan reschedule dengan before/after.

### 11.4 Risiko yang masih tersisa

1. **Kebijakan reapplication belum diputuskan.** Satu periode tetap satu
   aplikasi; penolakan final tidak membuka aplikasi kedua otomatis.
2. **Data historis sebelum migrasi tidak dapat dipulihkan.** Backfill hanya
   menyalin nilai yang tersisa saat migrasi.
3. **Registrasi ulang/NIM/yudisium di luar lingkup.** Pekerjaan terpisah jika
   termasuk 2027/2028.
4. **Kesiapan produksi bergantung pada operasi.** Backup, staging, pelatihan
   panitia, SOP koreksi/pengumuman, dan retensi berkas tidak dibuktikan oleh tes
   otomatis.
5. **Peringatan Browserslist usang.** Tidak memengaruhi build.

### 11.5 Status kesiapan

- **Kesiapan teknis: TINGGI.** Implementasi K1/K2, koreksi seleksi, dan modul
  penjadwalan ujian lengkap; seluruh tes, build, view cache, route, migrasi, dan
  seeder lulus.
- **Kesiapan operasional: BERSYARAT.** Siap untuk pilot terbatas setelah backup,
  migrasi staging, verifikasi backfill, dan pelatihan/SOP panitia.
- **Kesiapan produksi: BELUM DINYATAKAN.** Menunggu keputusan kebijakan
  reapplication, verifikasi staging, konfigurasi produksi, dan sign-off
  operasional. Kelulusan tes otomatis tidak dengan sendirinya berarti siap
  produksi.
