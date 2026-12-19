# Checklist Implementasi PMB UNMARIS

Diperbarui: 19 Desember 2026.
Lingkup: modul Penerimaan Mahasiswa Baru mandiri (tanpa SIAKAD/NeoFeeder,
payment gateway, atau CBT).
Database verifikasi: MySQL lokal `pmb_unmaris_testing` saja.
Laporan terkait: `docs/PMB_REPORT_EMAIL_WAOTP_FINAL_REPORT.md`.

## 1. Status Ringkas

| Item | Status |
|---|---|
| Skema database baru | Selesai |
| Migrasi dari skema lama | Selesai (file lama dihapus) |
| Seeder idempotent | Selesai dan diuji dua kali |
| Portal publik data-driven | Selesai |
| Registrasi & login | Selesai |
| Wizard pendaftaran camaba | Selesai |
| Unggah dokumen privat | Selesai |
| Pembayaran manual & verifikasi | Selesai |
| Verifikasi administrasi | Selesai |
| Seleksi & pengumuman | Selesai |
| Penjadwalan ujian tulis & wawancara | Selesai |
| Audit gap CBT & interview (Fase 14–17) | Selesai (audit & rencana, implementasi belum) |
| Master data & pengaturan admin | Selesai |
| Audit log & role/permission | Selesai |
| Laporan PMB terintegrasi (ekspor XLSX/CSV/PDF) | Selesai |
| Hardening verifikasi email | Selesai |
| Verifikasi WhatsApp OTP Fonnte | Selesai (aktif setelah `FONNTE_TOKEN` diisi) |
| Notifikasi info PMB via WhatsApp camaba | Selesai (hanya nomor terverifikasi) |
| Pembersihan file debug root | Selesai |
| Pengujian otomatis | 581 tes lulus (3.620 assertion) |
| Build aset produksi | Lulus |

## 2. Checklist per Fase

### Fase 1 — Audit dan arsitektur
- [x] Audit skema lama, alur, keamanan, UI, dan seeder.
- [x] Dokumentasi temuan di `docs/PMB_AUDIT_AND_ARCHITECTURE.md`.
- [x] Keputusan domain dan pemisahan status didokumentasikan.
- [x] ERD implementasi tersedia di `docs/PMB_ERD.md`.

### Fase 2 — Pembersihan modul lama
- [x] Hapus migration/model/seeder/Livewire PMB lama.
- [x] Hapus route/controller PMB lama dan route API CBT yang menempel pada PMB.
- [x] Hapus data demo pendaftar, pembayaran, dan seleksi.
- [x] Tidak ada referensi `Pendaftar`, `Gelombang`, `PendaftaranWizard`,
      `Pembayaran`, atau `Helpdesk` pada kode aplikasi dan tes.
- [x] Tidak ada hardcoded password admin/kunci API pada source code.

### Fase 3 — Skema database
- [x] Tabel akun: `users`, `password_reset_tokens`, `sessions`.
- [x] Master: `academic_years`, `admission_periods`, `admission_waves`,
      `study_programs`, `admission_paths`, `admission_fees`,
      `document_requirements`, `payment_methods`, `admission_schedule_items`.
- [x] Calon mahasiswa: `applicant_profiles`, `applicant_educations`,
      `applicant_families`, `applications`.
- [x] Workflow: `application_documents`, `payments`, `selection_results`,
      `status_histories`, `activity_logs`.
- [x] Tabel konten: `site_settings`, `faqs`, `contact_persons`, `announcements`,
      `notifications`.
- [x] Tabel ujian: `admission_selection_settings`, `exam_schedules`,
      `exam_sessions`, `exam_participants`, `exam_participant_histories`.
- [x] Foreign key, unique constraint, dan index status terpasang.
- [x] `study_programs.code` cukup untuk slug internal (60 karakter).

### Fase 4 — Enum, model, policy, middleware
- [x] Enum `Role`, `Permission`, `ApplicationStatus`, `PaymentStatus`,
      `DocumentStatus`, `SelectionStatus`, `StatusStage`, `ExamType`,
      `ExamScheduleStatus`, `ExamSessionStatus`, `ExamParticipantStatus`,
      `SelectionFlow`.
- [x] Model dan relasi untuk seluruh tabel domain termasuk tabel ujian.
- [x] Policy `Application`, `ApplicationDocument`, `Payment`, `SelectionResult`,
      `ExamSchedule`, `ExamParticipant`.
- [x] Middleware `CheckRole` dan `EnsureActiveUser`.
- [x] Gate terpusat di `AppServiceProvider`; tanpa paket spatie.
- [x] `users.role` tidak mass-assignable dari registrasi publik.

### Fase 5 — Service transaksi
- [x] `ApplicationService`: draft, simpan biodata/pendidikan/keluarga/pilihan,
      submit, nomor pendaftaran, tagihan, tarik pendaftaran.
- [x] `DocumentService`: validasi ekstensi/ukuran, simpan privat, setujui/tolak.
- [x] `PaymentService`: unggah bukti, verifikasi, penolakan dengan alasan.
- [x] `SelectionService`: keputusan, skor, penerimaan prodi, pengumuman.
- [x] `SelectionFlowService`: alur seleksi per periode/jalur, ambang nilai
      wawancara yang dapat dikonfigurasi.
- [x] `ExamPlacementService`: penempatan manual/otomatis, pratinjau, kapasitas,
      reschedule berriwayat, kehadiran.
- [x] `ExamScheduleService`: jadwal/sesi, publikasi, pembatalan, notifikasi.
- [x] `WorkflowService`: riwayat status, sinkronisasi status, notifikasi.
- [x] `SettingService`, `ActivityLogger`, `ApplicationRules`.
- [x] Semua transisi penting berjalan dalam `DB::transaction`.

### Fase 6 — Seeder dan bootstrap admin
- [x] Admin dibuat dari `PMB_ADMIN_EMAIL`/`PMB_ADMIN_PASSWORD`.
- [x] Prodi, jalur, persyaratan, rekening, periode, kontak, FAQ, dan setting
      di-seed dari konfigurasi/seeder yang dapat diubah admin.
- [x] Seed memakai `updateOrCreate`/pola idempotent.
- [x] `php artisan migrate:fresh --seed --force` berhasil.
- [x] `php artisan db:seed --force` kedua kali berhasil tanpa duplikasi.
- [x] Tidak ada akun admin dengan password hardcoded.

### Fase 7 — Portal publik
- [x] Beranda, program studi, persyaratan, biaya, jadwal, panduan, FAQ, kontak.
- [x] Semua konten berasal dari database, bukan array hardcoded.
- [x] Hanya prodi/jalur/periode aktif yang tampil.
- [x] Identitas kampus konsisten: Universitas Stella Maris Sumba.
- [x] Tidak ada tombol/halaman mati pada navigasi publik.

### Fase 8 — Registrasi dan autentikasi
- [x] Registrasi camaba dengan nama, email, nomor HP, dan password.
- [x] Verifikasi email (Breeze) dan login/logout.
- [x] Tampilkan/sembunyikan kata sandi pada form login, registrasi, reset, dan konfirmasi.
- [x] Reset password.
- [x] Akun nonaktif ditolak saat login dan sesi aktif diputus middleware.
- [x] Redirect dashboard sesuai role.
- [x] Profil pengguna dan ubah password.

### Fase 9 — Alur camaba
- [x] Dashboard camaba dengan status dan langkah berikutnya.
- [x] Wizard: biodata → pendidikan → keluarga → pilihan prodi → ringkasan.
- [x] Validasi NIK/NISN unik, umur minimal, nomor HP, dan pilihan prodi.
- [x] Unggah dokumen wajib/opsional ke disk `local`.
- [x] Unggah otomatis setelah file dipilih, dengan indikator progres dan penggantian berkas yang aman.
- [x] Pengajuan membuat nomor pendaftaran dan tagihan.
- [x] Unggah bukti pembayaran dan lihat status verifikasi.
- [x] Halaman hasil seleksi hanya menampilkan keputusan yang sudah diumumkan.
- [x] Tampilan mobile-first dan komponen `x-camaba.*`.

### Fase 10 — Verifikasi administrasi
- [x] Dashboard admin dengan statistik dan aktivitas terbaru.
- [x] Daftar/filter pendaftar dan detail lengkap.
- [x] Antrean verifikasi dokumen per dokumen dengan alasan penolakan.
- [x] Antrean verifikasi pembayaran dengan alasan penolakan.
- [x] Sinkronisasi status: terverifikasi hanya jika pembayaran lunas dan semua
      dokumen wajib disetujui.
- [x] Berkas privat hanya dapat diunduh pemilik dan petugas berizin.
- [x] Otorisasi per-record menggunakan policy, bukan sekadar menyembunyikan menu.

### Fase 11 — Seleksi, kelulusan, master, dan audit
- [x] Keputusan seleksi: lulus/tidak lulus, skor tulis, wawancara, catatan.
- [x] Penerimaan pada prodi pilihan pertama/kedua.
- [x] Keputusan internal terpisah dari pengumuman ke camaba.
- [x] Pengumuman mengirim notifikasi dan menampilkan hasil di portal camaba.
- [x] Master prodi, periode, gelombang, jadwal, jalur, biaya, persyaratan,
      rekening pembayaran.
- [x] Pengaturan situs, pengumuman, FAQ, dan kontak panitia.
- [x] Manajemen pengguna: role, aktif/nonaktif, reset sandi.
- [x] Audit log aktivitas dan riwayat status per pendaftaran.

### Fase 12 — Pengujian dan dokumentasi
- [x] Tes portal publik dan filter prodi aktif.
- [x] Tes registrasi, login, akun nonaktif, dan redirect role.
- [x] Tes wizard, submit, dokumen privat, dan bukti pembayaran.
- [x] Tes otorisasi berkas privat lintas pengguna.
- [x] Tes halaman admin, matriks role, verifikasi pembayaran/dokumen.
- [x] Tes keputusan seleksi, pengumuman, dan visibilitas hasil.
- [x] Tes buat/nonaktifkan prodi dari master data.
- [x] Tes simpan pengaturan situs dan publikasi pengumuman ke portal publik.
- [x] Seluruh tes lulus dan `npm run build` berhasil.

### Fase 13 — Penjadwalan ujian
- [x] Pengaturan alur seleksi default per periode dan override per jalur
      (`written_only`, `interview_only`, `written_then_interview`).
- [x] Ambang nilai ujian tulis untuk lanjut wawancara dapat diatur admin dan
      dapat dimatikan; bila dimatikan mengikuti aturan alur seleksi.
- [x] Jadwal ujian tulis/wawancara dengan cakupan semua gelombang atau gelombang
      tertentu, serta filter opsional per jalur.
- [x] Sesi ujian: nama, jam mulai/selesai, lokasi, gedung, ruang, kapasitas,
      urutan, status aktif/batal.
- [x] Siklus jadwal draf → terbit → batal; perubahan/pembatalan wajib alasan dan
      tercatat di `activity_logs`.
- [x] Penempatan peserta manual dan otomatis dengan pratinjau (dry-run),
      pemeriksaan kapasitas dalam transaksi, dan penolakan penempatan aktif ganda.
- [x] Penjadwalan ulang membuat penempatan baru; baris lama berstatus
      `rescheduled` dan tetap tersimpan beserta riwayat.
- [x] Kehadiran peserta: `scheduled`, `attended`, `absent`, `rescheduled`,
      `cancelled` dengan petugas, waktu, catatan, dan riwayat.
- [x] Notifikasi database saat jadwal terbit, jadwal berubah, reschedule, dan
      jadwal/sesi dibatalkan; hanya kepada peserta terdampak dengan tautan ke
      halaman jadwal ujian camaba.
- [x] Halaman camaba "Jadwal Ujian" menampilkan jenis, tanggal, waktu, lokasi,
      gedung/ruang, sesi, petunjuk, kehadiran, dan riwayat; hanya data milik
      sendiri.
- [x] Kartu ujian PDF memakai snapshot pendaftaran, nomor pendaftaran, jenis
      ujian, jadwal, ruang, sesi, dan petunjuk; hanya tersedia saat jadwal
      terbit dan penempatan aktif.
- [x] Permission `exam.schedules.manage` dan `exam.attendance.manage` untuk
      admin/akademik; keuangan tidak memiliki akses.
- [x] Policy dan gate ditegakkan pada route, Livewire, dan unduhan kartu, bukan
      hanya menyembunyikan tombol.

### Fase 14 — Master Data Wilayah Indonesia + Kode Pos
- [x] Migrasi tabel master `wilayah_provinces`, `wilayah_regencies`,
      `wilayah_districts`, dan `wilayah_villages` (kode pos `VARCHAR(5)`).
- [x] Service `WilayahService` dengan sumber utama wilayah.id dan fallback
      emsifa; timeout dan konfigurasi pada `config/pmb.php`.
- [x] Command `php artisan wilayah:sync` dan `php artisan kodepos:sync`.
- [x] Dropdown kaskade provinsi → kabupaten/kota → kecamatan → desa/kelurahan
      dari data lokal, reset turunan saat induk berubah.
- [x] Auto-fill kode pos dari master desa/kelurahan.
- [x] Validasi server-side: kode pos opsional/string/maksimal 5 digit/angka dan
      konsistensi rantai wilayah.
- [x] Tes sinkronisasi, fallback, kegagalan API, sumber tidak valid, kode pos,
      dropdown, cascade, auto-fill, validasi, dan data legacy.
- [x] Final report: `docs/PMB_MASTER_DATA_WILAYAH_FINAL_REPORT.md`.

### Fase 15 — Laporan PMB terintegrasi
- [x] Halaman `/laporan-pmb` (`admin.reports.pmb`) dan ekspor
      `/laporan-pmb/ekspor` (`admin.reports.pmb.export`) dengan menu sidebar
      **Laporan PMB**.
- [x] Akses salah satu dari `applications.viewAny`, `payments.view`,
      `selection.view`, atau `documents.view`.
- [x] Seluruh metrik dihitung dari data aktual yang sudah dibatasi
      `Application::visibleTo($user)`; tab Keuangan terkunci tanpa izin
      `payments.view`.
- [x] Tab Ringkasan, Pendaftar, Keuangan, Verifikasi Berkas, Ujian & Seleksi,
      Kelulusan, dan Aktivitas Panitia dengan filter periode, gelombang,
      program studi, jalur, status pendaftaran, status pembayaran, dan
      rentang tanggal.
- [x] Ekspor `xlsx`, `csv`, dan `pdf` dengan audit log
      `pmb_report.exported`; tanpa migrasi/tabel baru.
- [x] Tes `tests/Feature/PmbReportTest.php` (6 tes).

### Fase 16 — Hardening verifikasi email
- [x] Notifikasi verifikasi berbranding UNMARIS berbahasa Indonesia
      (`VerifyEmailNotification`, view `mail.verify-email`) memakai link
      bertanda tangan bawaan Laravel; tidak di-queue karena belum ada worker.
- [x] Registrasi tetap berhasil saat SMTP gagal; perubahan email di Profil
      tidak error 500 dan pengguna diarahkan ke halaman verifikasi.
- [x] Kirim ulang email dibatasi 1× per 60 detik per pengguna.
- [x] Pengguna terverifikasi dialihkan dari `/verify-email`; copy halaman
      diperbaiki dengan tautan ke Profil.
- [x] Aksi **Verifikasi Email** manual di Manajemen Pengguna dengan izin
      `users.update` dan audit `access.user_email_verified_manually`.
- [x] Tes `tests/Feature/EmailVerificationTest.php` (9 tes).

### Fase 17 — Verifikasi WhatsApp dengan OTP Fonnte
- [x] Migrasi kolom nullable `users.nomor_hp_verified_at`.
- [x] Service `WhatsAppOtpService` mengirim OTP lewat `api.fonnte.com`
      dengan `FONNTE_TOKEN`; kode 6 digit disimpan sebagai hash di cache,
      berlaku 5 menit, maksimal 5 percobaan, jeda kirim ulang 60 detik.
- [x] Komponen Livewire `Profile\WhatsAppVerification` pada halaman Profil
      menampilkan status verifikasi, tombol kirim OTP, dan form verifikasi.
- [x] Nomor yang sudah terverifikasi pada akun lain ditolak; perubahan
      `nomor_hp` di Profil, Manajemen Petugas, dan wizard mereset status.
- [x] Konfigurasi `config/services.php` (`fonnte`) dan `config/pmb.php`
      (`whatsapp_otp`) beserta contoh variabel di `.env.example`.
- [x] Tes `tests/Feature/WhatsAppVerificationTest.php` (9 tes) dengan
      `Http::fake()` sehingga tidak memanggil Fonnte sungguhan.

### Fase 18 — Notifikasi informasi PMB ke WhatsApp camaba
- [x] `WhatsAppNotificationService` mengirim pesan informasi PMB melalui
      Fonnte hanya ke `nomor_hp` pengguna yang sudah terverifikasi
      (`nomor_hp_verified_at` terisi).
- [x] Terhubung otomatis di `WorkflowService::notify()` sehingga seluruh info
      status (pendaftaran diterima/terverifikasi, pembayaran, dokumen, jadwal
      ujian, hasil seleksi) dikirim ke notifikasi dalam aplikasi dan WhatsApp.
- [x] Kegagalan Fonnte (token kosong, ditolak, atau koneksi gagal) tidak
      menghentikan alur utama dan tidak menghilangkan notifikasi dalam aplikasi;
      kegagalan dicatat ke log.
- [x] Pesan identik dalam cooldown 30 detik tidak dikirim ulang; dapat diatur
      lewat `PMB_WHATSAPP_NOTIFICATIONS_ENABLED`,
      `PMB_WHATSAPP_NOTIFICATIONS_TIMEOUT_SECONDS`, dan
      `PMB_WHATSAPP_NOTIFICATIONS_COOLDOWN_SECONDS`.
- [x] `phpunit.xml` mengosongkan `FONNTE_TOKEN` agar suite tes tidak pernah
      memakai token nyata.
- [x] Tes `tests/Feature/WhatsAppNotificationTest.php` (7 tes) dengan
      `Http::fake()`.

## 3. Perintah Verifikasi

```bash
php artisan migrate:fresh --seed --force
php artisan db:seed --force
php artisan route:list --except-vendor
php artisan test
npm run build
```

Hasil terakhir:
- Migrasi + seed: berhasil.
- Seed ulang: berhasil, tidak ada duplikasi.
- Route: 64 route terdaftar tanpa error (termasuk 4 route unduhan berkas privat,
  4 route admin ujian, dan 2 route jadwal/kartu ujian camaba).
- Tes: **581 passed, 3.620 assertions** (termasuk 9 tes verifikasi email,
  9 tes OTP WhatsApp Fonnte, 7 tes notifikasi WhatsApp, 6 tes laporan PMB, 20 tes penjadwalan ujian,
  9 tes portal camaba, 12 tes master data wilayah, serta tes
  auth/portal publik/admin).
- Build: Vite berhasil menghasilkan aset produksi.
- View cache: `php artisan view:cache` berhasil.
- Migrasi terakhir (`wilayah_provinces`, `wilayah_regencies`, `wilayah_districts`,
  `wilayah_villages`): `Ran`.

Perintah wajib fase terakhir:

```bash
php artisan migrate
php artisan wilayah:sync
php artisan kodepos:sync
php artisan test
```

## 4. Matriks Role Terverifikasi

| Permission | admin | akademik | keuangan | camaba |
|---|---|---|---|---|
| applications.viewAny | ✓ | ✓ | ✓ | – |
| applications.view | ✓ | ✓ | ✓ | ✓ (milik sendiri) |
| applications.verify | ✓ | ✓ | – | – |
| documents.verify | ✓ | ✓ | – | – |
| payments.verify | ✓ | – | ✓ | – |
| selection.manage | ✓ | ✓ | – | – |
| master.manage | ✓ | – | – | – |
| users.manage | ✓ | – | – | – |
| settings.manage | ✓ | – | – | – |
| activity.view | ✓ | ✓ | – | – |
| exam.schedules.manage | ✓ | ✓ | – | – |
| exam.attendance.manage | ✓ | ✓ | – | – |

## 5. Batasan yang Disengaja

- Tidak ada integrasi SIAKAD, NeoFeeder, atau sistem akademik eksternal.
- Tidak ada payment gateway; pembayaran diverifikasi manual oleh petugas.
- Tidak ada modul CBT, ujian daring, atau integrasi eksternal; penjadwalan ujian
  hanya mengatur tempat/waktu dan kartu ujian PDF. QR check-in belum termasuk
  fase ini.
- Tidak ada modul referral atau beasiswa pada alur inti PMB.
- OTP WhatsApp memakai layanan berbayar Fonnte; tanpa `FONNTE_TOKEN` tombol
  kirim kode menampilkan pesan bahwa layanan belum dikonfigurasi. Nomor HP
  boleh nullable untuk akun petugas dan tidak diwajibkan unik di database
  (misalnya saudara dapat berbagi nomor), tetapi satu nomor hanya dapat
  terverifikasi pada satu akun.
- Data prodi mengikuti data yang diberikan panitia; akreditasi hanya diisi jika
  tersedia dan dapat diverifikasi.
- Berkas privat memakai disk `local`; pada produksi pastikan direktori
  `storage/app/private` (atau disk yang dikonfigurasi) tidak dapat diakses
  langsung dari web.

## 6. Checklist Sebelum Produksi

- [ ] Isi `.env` produksi: `APP_ENV=production`, `APP_DEBUG=false`,
      `APP_URL`, koneksi database produksi, dan kredensial admin PMB.
- [ ] Jalankan `php artisan migrate --force` dan seeder master yang diperlukan.
- [ ] Konfigurasikan mailer untuk verifikasi email dan notifikasi.
- [ ] Isi `FONNTE_TOKEN` (dan opsional `FONNTE_URL`) untuk mengaktifkan OTP
      WhatsApp; perluas kuota/device Fonnte sebelum dipakai produksi.
- [ ] Konfigurasikan queue worker jika notifikasi/email memakai queue.
- [ ] Pastikan HTTPS aktif dan cookie/session aman.
- [ ] Pastikan direktori storage privat tidak terekspos web server.
- [ ] Atur backup database dan berkas unggahan.
- [ ] Tinjau periode, jalur, biaya, rekening, jadwal, dan kontak bersama panitia.
- [ ] Uji satu alur pendaftaran nyata dari registrasi sampai pengumuman.
- [ ] Ganti kata sandi admin lokal dan jangan commit file `.env`.
