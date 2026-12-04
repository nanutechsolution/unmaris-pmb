# ERD PMB UNMARIS

Dokumen ini adalah ERD implementasi skema PMB yang berjalan pada aplikasi ini.
Sumber kebenaran adalah file migration di `database/migrations/`.

## 1. Diagram Relasi

```mermaid
erDiagram
    USERS ||--o| APPLICANT_PROFILES : "memiliki"
    USERS ||--o| APPLICANT_EDUCATIONS : "memiliki"
    USERS ||--o| APPLICANT_FAMILIES : "memiliki"
    USERS ||--o{ APPLICATIONS : "mengajukan"
    USERS ||--o{ ACTIVITY_LOGS : "melakukan"
    USERS ||--o{ STATUS_HISTORIES : "menjadi aktor"

    ACADEMIC_YEARS ||--o{ ADMISSION_PERIODS : "menaungi"
    ADMISSION_PERIODS ||--o{ ADMISSION_WAVES : "memiliki gelombang"
    ADMISSION_PERIODS ||--o{ ADMISSION_FEES : "menetapkan biaya"
    ADMISSION_PERIODS ||--o{ ADMISSION_SCHEDULE_ITEMS : "memiliki jadwal"
    ADMISSION_PERIODS ||--o{ DOCUMENT_REQUIREMENTS : "dapat mengkhususkan"
    ADMISSION_PERIODS ||--o{ APPLICATIONS : "membuka pendaftaran"

    ADMISSION_PATHS ||--o{ ADMISSION_FEES : "dikenai biaya"
    ADMISSION_PATHS ||--o{ APPLICATIONS : "dipilih"

    ADMISSION_WAVES ||--o{ APPLICATIONS : "diikuti"

    STUDY_PROGRAMS ||--o{ APPLICATIONS : "pilihan 1"
    STUDY_PROGRAMS ||--o{ APPLICATIONS : "pilihan 2"
    STUDY_PROGRAMS ||--o{ APPLICATIONS : "diterima"

    APPLICATIONS ||--o{ APPLICATION_DOCUMENTS : "melampirkan"
    APPLICATIONS ||--o| PAYMENTS : "memiliki tagihan"
    APPLICATIONS ||--o| SELECTION_RESULTS : "memiliki hasil"
    APPLICATIONS ||--o{ STATUS_HISTORIES : "mencatat riwayat"
    APPLICATIONS ||--o{ ACTIVITY_LOGS : "menghasilkan log"

    APPLICATIONS ||--o| APPLICATION_PROFILES : "snapshot profil"
    APPLICATIONS ||--o| APPLICATION_EDUCATIONS : "snapshot pendidikan"
    APPLICATIONS ||--o| APPLICATION_FAMILIES : "snapshot keluarga"
    APPLICATIONS ||--o{ APPLICATION_DATA_CORRECTIONS : "koreksi resmi"
    APPLICATIONS ||--o{ PAYMENT_SUBMISSIONS : "riwayat pembayaran"
    APPLICATIONS ||--o{ APPLICATION_DOCUMENT_VERSIONS : "riwayat dokumen"

    PAYMENTS ||--o{ PAYMENT_SUBMISSIONS : "memiliki versi"
    PAYMENTS ||--o| PAYMENT_SUBMISSIONS : "versi aktif"
    APPLICATION_DOCUMENTS ||--o{ APPLICATION_DOCUMENT_VERSIONS : "memiliki versi"
    APPLICATION_DOCUMENTS ||--o| APPLICATION_DOCUMENT_VERSIONS : "versi aktif"

    DOCUMENT_REQUIREMENTS ||--o{ APPLICATION_DOCUMENTS : "menjadi syarat"
    DOCUMENT_REQUIREMENTS ||--o{ APPLICATION_DOCUMENT_VERSIONS : "menjadi syarat"
    PAYMENT_METHODS ||--o{ PAYMENTS : "digunakan"
    PAYMENT_METHODS ||--o{ PAYMENT_SUBMISSIONS : "digunakan"

    ADMISSION_PERIODS ||--o{ ANNOUNCEMENTS : "pengumuman"
    USERS ||--o{ ANNOUNCEMENTS : "membuat"

    ADMISSION_PERIODS ||--o{ ADMISSION_SELECTION_SETTINGS : "mengatur alur"
    ADMISSION_PATHS ||--o{ ADMISSION_SELECTION_SETTINGS : "override alur"
    ADMISSION_PERIODS ||--o{ EXAM_SCHEDULES : "menyelenggarakan"
    ADMISSION_WAVES ||--o{ EXAM_SCHEDULES : "membatasi gelombang"
    ADMISSION_PATHS ||--o{ EXAM_SCHEDULES : "membatasi jalur"
    EXAM_SCHEDULES ||--o{ EXAM_SESSIONS : "memiliki sesi"
    EXAM_SESSIONS ||--o{ EXAM_PARTICIPANTS : "menampung peserta"
    APPLICATIONS ||--o{ EXAM_PARTICIPANTS : "ditempatkan"
    EXAM_PARTICIPANTS ||--o{ EXAM_PARTICIPANT_HISTORIES : "mencatat riwayat"
```

## 2. Tabel Domain

### 2.1 Akun & identitas calon mahasiswa

| Tabel | Kunci utama | Kunci unik | Relasi penting |
|---|---|---|---|
| `users` | `id` | `email` | Sumber akun untuk semua role |
| `applicant_profiles` | `id` | `user_id`, `nik`, `nisn` | `user_id` → `users.id` (cascade) |
| `applicant_educations` | `id` | `user_id` | `user_id` → `users.id` (cascade) |
| `applicant_families` | `id` | `user_id` | `user_id` → `users.id` (cascade) |

`users.role` menyimpan nilai enum `admin`, `akademik`, `keuangan`, atau `camaba`.
`users.is_active` digunakan middleware untuk memutus sesi akun nonaktif.

### 2.2 Master PMB

| Tabel | Kunci unik | Keterangan |
|---|---|---|
| `academic_years` | `name` | Tahun akademik, satu boleh aktif |
| `admission_periods` | `slug` | Periode PMB; terhubung ke tahun akademik |
| `admission_waves` | `(admission_period_id, name)` | Gelombang dalam satu periode |
| `study_programs` | `code`, `name` | Program studi; `code` adalah slug internal, bukan kode BAN-PT |
| `admission_paths` | `code`, `name` | Jalur penerimaan |
| `admission_fees` | `(admission_period_id, admission_path_id)` | Biaya pendaftaran per periode × jalur |
| `document_requirements` | `code` | Syarat dokumen global atau per periode |
| `payment_methods` | `code` | Rekening tujuan pembayaran |
| `admission_schedule_items` | – | Tahapan/jadwal dalam satu periode |

### 2.3 Pendaftaran & workflow

| Tabel | Kunci unik | Keterangan |
|---|---|---|
| `applications` | `registration_number`, `(user_id, admission_period_id)` | Satu pendaftaran per user per periode |
| `application_profiles` | `application_id` | Snapshot profil per aplikasi (beku setelah submit) |
| `application_educations` | `application_id` | Snapshot pendidikan per aplikasi |
| `application_families` | `application_id` | Snapshot keluarga per aplikasi |
| `application_data_corrections` | – | Audit koreksi resmi snapshot (aktor, alasan, before/after) |
| `application_documents` | `(application_id, document_requirement_id)` | Penunjuk versi dokumen aktif per syarat |
| `application_document_versions` | `(application_id, document_requirement_id, version_number)` | Semua versi berkas dokumen; berkas lama dipertahankan |
| `payments` | `application_id`, `invoice_number` | Ringkasan tagihan; menunjuk submission aktif |
| `payment_submissions` | `(payment_id, version_number)` | Semua versi bukti pembayaran dan hasil verifikasinya |
| `selection_results` | `application_id` | Satu keputusan seleksi per pendaftaran |
| `status_histories` | – | Riwayat transisi per tahap, menunjuk versi terkait |
| `activity_logs` | – | Audit tindakan pengguna/admin |

### 2.4 Ujian & alur seleksi

| Tabel | Kunci unik | Keterangan |
|---|---|---|
| `admission_selection_settings` | `(admission_period_id, admission_path_key)`, `(admission_path_id, admission_period_id)` | Alur seleksi default per periode dan override per jalur. `admission_path_key` adalah generated column (`COALESCE(admission_path_id, 0)`) untuk mengunci satu setting per jalur. |
| `exam_schedules` | – | Jadwal ujian tulis/wawancara per periode, opsional dibatasi gelombang dan/atau jalur. |
| `exam_sessions` | – | Sesi dalam jadwal: jam, lokasi, gedung, ruang, kapasitas, status. |
| `exam_participants` | `active_key` | Penempatan peserta per sesi. `active_key` = generated `application_id-exam_type` untuk status aktif, `NULL` untuk status nonaktif, sehingga satu pendaftaran hanya punya satu penempatan aktif per jenis ujian. |
| `exam_participant_histories` | – | Riwayat perubahan status/penempatan peserta (aktor, waktu, alasan). |

### 2.5 Konten & pengaturan

| Tabel | Kunci unik | Keterangan |
|---|---|---|
| `site_settings` | `key` | Pengaturan situs key-value |
| `faqs` | – | FAQ publik |
| `contact_persons` | – | Kontak panitia PMB |
| `announcements` | `slug` | Pengumuman; publik jika `is_published` |
| `notifications` | `id` (UUID) | Notifikasi database Laravel |

### 2.6 Master Wilayah Indonesia

| Tabel | Kunci unik | Keterangan |
|---|---|---|
| `wilayah_provinces` | `code` | Provinsi (2 digit kode Kemendagri) |
| `wilayah_regencies` | `code` | Kabupaten/kota (5 karakter, contoh `53.18`) + `province_code` |
| `wilayah_districts` | `code` | Kecamatan (8 karakter, contoh `53.18.09`) + `regency_code` |
| `wilayah_villages` | `code` | Desa/kelurahan (13 karakter, contoh `53.18.09.1003`) + `district_code`, `postal_code` (`VARCHAR(5)`) |

Kedua master ini diisi lewat `php artisan wilayah:sync` dan `php artisan
kodepos:sync`, lalu dipakai untuk dropdown dan validasi alamat pendaftaran
camaba. Data lama pada `applicant_profiles`/`application_profiles` tetap dibaca
langsung dan tidak diubah skema-nya.

## 3. Kardinalitas Ringkas

| Dari | Ke | Jenis |
|---|---|---|
| `users` | `applicant_profiles` | 1 : 0..1 |
| `users` | `applicant_educations` | 1 : 0..1 |
| `users` | `applicant_families` | 1 : 0..1 |
| `users` | `applications` | 1 : 0..n |
| `admission_periods` | `applications` | 1 : 0..n |
| `admission_paths` | `applications` | 1 : 0..n |
| `admission_waves` | `applications` | 1 : 0..n |
| `study_programs` | `applications` (pilihan 1/2/diterima) | 1 : 0..n |
| `applications` | `application_documents` | 1 : 0..n |
| `applications` | `application_profiles` | 1 : 0..1 |
| `applications` | `application_educations` | 1 : 0..1 |
| `applications` | `application_families` | 1 : 0..1 |
| `applications` | `application_data_corrections` | 1 : 0..n |
| `applications` | `payment_submissions` | 1 : 0..n |
| `applications` | `application_document_versions` | 1 : 0..n |
| `payments` | `payment_submissions` | 1 : 0..n |
| `application_documents` | `application_document_versions` | 1 : 0..n |
| `applications` | `payments` | 1 : 0..1 |
| `applications` | `selection_results` | 1 : 0..1 |
| `applications` | `status_histories` | 1 : 0..n |
| `applications` | `activity_logs` | 1 : 0..n |
| `admission_periods` | `admission_selection_settings` | 1 : 0..n |
| `admission_paths` | `admission_selection_settings` | 1 : 0..n |
| `admission_periods` | `exam_schedules` | 1 : 0..n |
| `admission_waves` | `exam_schedules` | 1 : 0..n |
| `admission_paths` | `exam_schedules` | 1 : 0..n |
| `exam_schedules` | `exam_sessions` | 1 : 0..n |
| `exam_sessions` | `exam_participants` | 1 : 0..n |
| `applications` | `exam_participants` | 1 : 0..n |
| `exam_participants` | `exam_participant_histories` | 1 : 0..n |
| `wilayah_provinces` | `wilayah_regencies` | 1 : 0..n |
| `wilayah_regencies` | `wilayah_districts` | 1 : 0..n |
| `wilayah_districts` | `wilayah_villages` | 1 : 0..n |

## 4. Aturan Integritas

1. `applications` tidak boleh dihapus jika periode/jalur masih direferensikan
   (`restrictOnDelete`); penghapusan user atau periode master dilakukan secara
   sadar oleh admin.
2. `payments.application_id` dan `selection_results.application_id` unik untuk
   mencegah tagihan/hasil ganda.
3. `application_documents` unik per `(application_id, document_requirement_id)`
   dan menjadi penunjuk versi aktif; unggah ulang membuat baris baru di
   `application_document_versions`, bukan menimpa versi lama.
4. `payment_submissions` unik per `(payment_id, version_number)`; setiap unggahan
   baru membuat versi baru dan `payments.active_submission_id` menunjuk versi
   aktif.
5. `application_profiles`, `application_educations`, dan `application_families`
   unik per `application_id`; snapshot dibekukan saat submit dan hanya dapat
   diubah melalui `application_data_corrections` yang mencatat aktor, alasan,
   serta nilai before/after.
6. Status disimpan terpisah: `applications.status`, `payments.status`,
   `application_documents.status`, `selection_results.status`.
7. Setiap perubahan status penting dicatat di `status_histories` dengan
   `stage`, `from_status`, `to_status`, aktor, waktu, dan referensi versi
   pembayaran/dokumen bila relevan.
8. Dokumen dan bukti pembayaran hanya menyimpan path disk `local`, bukan URL
   publik; unduhan melewati policy dan controller ber-otorisasi.
9. `admission_selection_settings` unik per `(admission_period_id, admission_path_key)`;
   `admission_path_id` memakai `restrictOnDelete` karena menjadi basis generated
   column pada MySQL.
10. `exam_participants.active_key` unik dan hanya terisi untuk status `scheduled`
    atau `attended`; penjadwalan ulang menonaktifkan baris lama (status
    `rescheduled`, `replaced_by_id` menunjuk baris baru) sehingga riwayat tetap ada
    dan penempatan aktif tidak ganda.
11. Kapasitas sesi diperiksa di dalam transaksi dengan `lockForUpdate` sebelum
    baris peserta dibuat; sesi penuh menolak penempatan tanpa menulis baris.
12. `exam_participants` dan `exam_participant_histories` menyimpan aktor, waktu,
    dan alasan perubahan; perubahan jadwal/sesi/penempatan juga dicatat di
    `activity_logs` dengan metadata before/after.
