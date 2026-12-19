# PMB UNMARIS — Laporan Modul Laporan PMB, Hardening Verifikasi Email, dan OTP WhatsApp

Tanggal: 19 Desember 2026
Database uji: MySQL lokal `pmb_unmaris_testing` (terisolasi).
Guard: `tests/TestCase::createApplication()` menolak tes berjalan bila
`APP_ENV` bukan `testing` atau nama database tidak berakhiran `_testing`.

## 1. Modul Laporan PMB (commit `372aa56`)

- Route: `admin.reports.pmb` (`/laporan-pmb`) dan `admin.reports.pmb.export`
  (`/laporan-pmb/ekspor`); menu sidebar **Laporan PMB**.
- Akses: salah satu izin `applications.viewAny`, `payments.view`,
  `selection.view`, atau `documents.view`.
- Seluruh angka dihitung dari data aktual melalui `PmbReportService` yang
  memakai `Application::visibleTo($user)`; tab **Keuangan** terkunci tanpa
  izin `payments.view`.
- Tab: Ringkasan (eksekutif), Pendaftar, Keuangan, Verifikasi Berkas,
  Ujian & Seleksi, Kelulusan, Aktivitas Panitia.
- Filter: periode, gelombang, program studi, jalur, status pendaftaran,
  status pembayaran, rentang tanggal.
- Ekspor `xlsx`, `csv`, dan `pdf` dari data sesuai filter; setiap ekspor
  dicatat ke audit log dengan action `pmb_report.exported`.
- Tanpa migrasi/tabel baru; tes `tests/Feature/PmbReportTest.php` (6 tes).

## 2. Hardening Verifikasi Email (commit `59d098c`)

Lima celah dari audit ditutup dengan tetap memakai link bertanda tangan
bawaan Laravel (tanpa OTP email dan tanpa queue worker):

1. Notifikasi email berbranding UNMARIS berbahasa Indonesia
   (`App\Notifications\VerifyEmailNotification`, view `mail.verify-email`).
2. Registrasi dan perubahan email tidak 500 saat SMTP gagal; akun tetap
   dibuat dan pengguna mendapat pesan untuk mengirim ulang.
3. Kirim ulang email dibatasi 1× per 60 detik per pengguna.
4. Pengguna terverifikasi dialihkan dari `/verify-email` ke dashboard;
   copy halaman diperbaiki dengan tautan ke halaman Profil.
5. Admin dengan izin `users.update` dapat **Verifikasi Email** manual dari
   Manajemen Pengguna; aksi dicatat sebagai
   `access.user_email_verified_manually`.
- Tes: `tests/Feature/EmailVerificationTest.php` (9 tes, 40 assertion).

## 3. Verifikasi WhatsApp dengan OTP Fonnte

Otomasi berbayar tidak dijalankan sampai `FONNTE_TOKEN` diisi; tanpa token,
tombol kirim kode menampilkan pesan bahwa layanan belum dikonfigurasi.

- Kolom baru `users.nomor_hp_verified_at` (nullable) melalui migrasi
  `2026_12_19_100000_add_nomor_hp_verified_at_to_users_table.php`.
- Gateway: `App\Services\WhatsAppOtpService` mengirim POST form ke
  `https://api.fonnte.com/send` dengan header `Authorization: <FONNTE_TOKEN>`
  dan target nomor format `62...`.
- Kode OTP 6 digit berlaku 5 menit, disimpan sebagai HMAC-SHA256 di cache
  (bukan plaintext), maksimal 5 percobaan, jeda kirim ulang 60 detik.
- Verifikasi dilakukan pada akun yang sedang login untuk `nomor_hp` miliknya;
  satu nomor yang sudah terverifikasi di akun lain ditolak.
- UI: komponen Livewire `Profile\WhatsAppVerification` pada halaman Profil
  (`/profile`) beserta status Terverifikasi/Belum.
- Mengubah `nomor_hp` di Profil, Manajemen Petugas, atau wizard pendaftaran
  akan mereset `nomor_hp_verified_at`.
- Konfigurasi: `FONNTE_TOKEN`, opsional `FONNTE_URL`,
  `PMB_WHATSAPP_OTP_DIGITS`, `PMB_WHATSAPP_OTP_TTL_MINUTES`,
  `PMB_WHATSAPP_OTP_RESEND_SECONDS`, `PMB_WHATSAPP_OTP_MAX_ATTEMPTS`
  (lihat `.env.example` dan `config/pmb.php`).
- Tes: `tests/Feature/WhatsAppVerificationTest.php` (9 tes, 39 assertion)
  memakai `Http::fake()` sehingga tidak memanggil Fonnte sungguhan.

## 3A. Notifikasi Informasi PMB ke WhatsApp Camaba

Semua notifikasi status PMB yang dikirim lewat `WorkflowService::notify()`
sekarang juga diteruskan ke WhatsApp camaba:

- Hanya dikirim ke pengguna dengan `nomor_hp` terverifikasi
  (`nomor_hp_verified_at` terisi); pengguna yang belum verifikasi tetap
  menerima notifikasi dalam aplikasi saja.
- `App\Services\WhatsAppNotificationService` mengirim pesan via Fonnte
  (`Authorization: <FONNTE_TOKEN>`, target format `62...`) berisi judul,
  isi pesan, dan tautan halaman terkait.
- Kegagalan gateway/token kosong/fitur nonaktif tidak menghentikan alur
  pendaftaran dan tidak menghilangkan notifikasi database; kegagalan dicatat
  ke log.
- Pesan identik dalam jeda 30 detik tidak dikirim ulang (cooldown).
- Konfigurasi: `PMB_WHATSAPP_NOTIFICATIONS_ENABLED`,
  `PMB_WHATSAPP_NOTIFICATIONS_TIMEOUT_SECONDS`,
  `PMB_WHATSAPP_NOTIFICATIONS_COOLDOWN_SECONDS` (lihat `.env.example`).
- Uji coba nyata: pesan uji terkirim ke nomor device Fonnte
  `6287750124895` (`SENT_OK`) melalui `WhatsAppNotificationService`.
- Tes: `tests/Feature/WhatsAppNotificationTest.php` (7 tes) dengan
  `Http::fake()`; `phpunit.xml` mengosongkan `FONNTE_TOKEN` saat tes.

## 4. Insiden & Pemulihan Database Lokal

- Cache config lama (`bootstrap/cache/config.php`, `APP_ENV=local`, DB
  `pmb_unmaris`) membuat Pest memakai database pengembangan dan
  `RefreshDatabase` mengosongkannya pada 19 Desember 2026 21:44.
- Database dipulihkan penuh dari binlog MySQL (format ROW) sampai tepat
  sebelum `DROP TABLE`: 68 tabel, 10 pengguna, 7 program studi, 16 fasilitas,
  1 pendaftaran, 8 pembayaran, 182 log aktivitas, dan data master lainnya.
- Pencegahan: `php artisan optimize:clear`/`config:clear` dan guard di
  `tests/TestCase.php`.

## 5. Pembersihan & Dokumentasi

- File debug lama di root repository dihapus: `check_data.php`,
  `check_db.php`, `dbcheck.php`, `db_verify.php`, `debug_gelombang.php`,
  `gitstatus.txt`, `git_status.bat`, `git_status.txt`, `run_check.bat`,
  `tinker_verify.php`, `tmp_tinker.php`, `verify_migrations.php`,
  `verify_testing.php`.
- Checklist implementasi diperbarui di
  `docs/PMB_IMPLEMENTATION_CHECKLIST.md`.

## 6. Hasil Verifikasi

- Suite penuh: **581 passed (3.620 assertions)**.
- Tes fokus: `EmailVerificationTest` 9 tes, `WhatsAppVerificationTest` 9 tes,
  `PmbReportTest` 6 tes, dan regresi admin/wizard/portal publik 35 tes —
  semuanya lulus.
- Pint: lulus untuk seluruh file baru/ubah.
- `php artisan view:cache` dan `npm run build` berhasil.
- Migrasi `2026_12_19_100000_add_nomor_hp_verified_at_to_users_table`
  berhasil dijalankan di DB lokal; data lama tetap utuh (10 pengguna,
  9 nomor HP, 0 terverifikasi).
