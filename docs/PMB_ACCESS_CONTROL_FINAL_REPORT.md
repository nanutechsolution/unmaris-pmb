# Laporan Implementasi Multi-Role, Permission, Data Scope & Penugasan PMB UNMARIS

Tanggal: 5 Desember 2026
Status: Implementasi selesai, seluruh test hijau. **Belum di-commit / di-push** (menunggu instruksi).

---

## 1. Ringkasan Eksekutif

Sistem akses PMB UNMARIS diubah dari model satu-peran (`users.role`) menjadi sistem multi-role
berbasis **Spatie Laravel Permission**, tanpa mengganti UI admin kustom (Livewire) yang sudah ada.

Yang kini tersedia:

- Satu pengguna dapat memiliki **banyak role**; satu role dapat memiliki **banyak permission** granular.
- **34 permission granular** per modul/aksi, semuanya benar-benar dipakai di kode (tidak ada permission hantu).
- **16 template role** termasuk role read-only/eksternal (rektor, auditor, pengawas, operator PDDikti).
- **Role aktif** disimpan di sesi; dapat diganti tanpa logout; tidak bisa eskalasi ke role yang tidak dimiliki.
- **Data scope** (semua / periode / gelombang / program studi) yang berlaku pada tabel, halaman detail,
  berkas privat, dashboard, verifikasi, seleksi, ujian, log, dan URL langsung.
- **Penugasan (assignment)** per pendaftaran untuk verifikasi dokumen, pembayaran, ujian tulis,
  wawancara, dan penetapan seleksi.
- **Akun eksternal read-only** yang dipaksa di level permission (`Permission::isWrite()`),
  termasuk bila template role nanti diedit.
- **Audit** login, logout, login gagal, pencabutan akses (akun nonaktif/kedaluwarsa), ganti role,
  perubahan role/permission/scope, penugasan, verifikasi, keputusan seleksi, dan unduhan sensitif.
- **Super Admin tetap otoritatif** dan tidak dapat dibatasi oleh role aktif atau diubah dari UI.
- Migrasi **aditif & kompatibel**, seeder **idempoten**, tanpa `migrate:fresh` / `db:wipe`.

Hasil pengujian akhir: **150 test lulus, 910 assertion** (`php artisan test`).

---

## 2. Temuan Audit (sebelum perubahan)

| # | Temuan | Dampak | Tindakan |
|---|--------|--------|----------|
| 1 | Otorisasi berbasis kolom `users.role` tunggal via enum `App\Enums\Role`. | Tidak bisa multi-role, tidak granular. | Dipertahankan sebagai fallback legacy + migrasi ke Spatie. |
| 2 | Route admin hanya dibatasi `role:admin,akademik,keuangan`. | Tidak ada pemisahan aksi (lihat vs verifikasi vs tolak). | Ditambah middleware `permission:...` dan `staff`. |
| 3 | Pemeriksaan izin tersebar dan sebagian hanya di UI. | Celah akses via URL/Livewire langsung. | Semua aksi diverifikasi di service + policy + middleware. |
| 4 | Tidak ada konsep data scope. | Petugas bisa melihat semua pendaftar. | Ditambah `user_data_scopes` + `Application::scopeVisibleTo()`. |
| 5 | Tidak ada penugasan per pendaftaran. | Verifikasi/penilaian tidak terikat petugas. | Ditambah `staff_assignments` + `canPerformTask()`. |
| 6 | Belum ada akun eksternal/read-only & masa berlaku. | Berbagi akses tanpa batas. | Ditambah `user_type`, `access_expires_at`, `isReadOnly()`. |
| 7 | Audit belum mencakup login/role/permission/unduhan. | Jejak audit tidak lengkap. | Ditambah listener auth + `Audit` helper + kolom before/after. |
| 8 | Komite `Index` memakai `findOrFail` setelah `where` tahun. | ID tahun lain → 500 (bukan 404). | Diganti `find` + `abort_unless` (404). |
| 9 | Unduhan berkas privat tidak memakai policy. | Potensi unduhan lintas data. | `PrivateFileController` memakai policy + audit. |
| 10 | UI kustom Livewire (bukan Filament). | Jangan migrasi framework. | Modul role/permission/user/assignment dibuat di UI yang ada. |

Baseline sebelum perubahan: **134 test lulus, 767 assertion**.

---

## 3. Arsitektur

```
Request
  │
  ├─ middleware: auth, verified, active (EnsureActiveUser)
  │     └─ akun nonaktif/kedaluwarsa → logout + audit auth.access_revoked
  │
  ├─ middleware: staff (EnsureStaff)         → hanya petugas (bukan camaba)
  ├─ middleware: role:camaba                 → portal calon mahasiswa
  ├─ middleware: permission:xxx,yyy          → OR antar permission (EnsurePermission)
  │
  ├─ Livewire Component mount()/aksi()  → Gate::authorize(...)
  │     └─ Gate::define untuk tiap Permission → User::hasPermission()
  │
  ├─ Service (Document/Payment/Selection/ExamPlacement)
  │     └─ cek hasPermission + canPerformTask (assignment) di dalam DB transaction
  │
  ├─ Policy (Application/Document/Payment/Selection/...)
  │     └─ canAccessApplication (scope) + assignment + sensitive
  │
  └─ Query list (tabel/dashboard/queue/log) → Application::scopeVisibleTo($user)
```

### Resolusi izin efektif (`User::hasPermission`)

Urutan evaluasi:

1. Akun `is_active = false` atau `access_expires_at` sudah lewat → **deny**.
2. Akun eksternal + permission `isWrite()` → **deny** (read-only paksa).
3. Punya role `super_admin` (atau legacy `admin`) → **allow** (otoritatif).
4. Bila ada `active_role` di sesi → hanya permission role tersebut.
5. Bila tidak ada `active_role` → **union** seluruh role aktif yang dimiliki
   (menjaga akses hasil migrasi).
6. Bila belum punya role Spatie → fallback matriks legacy `Role::has()`.

Penolakan role yang tidak dimiliki: `setActiveRole()` mengembalikan `false`,
sesi tidak berubah, controller mengembalikan error validasi `role`.

### Sumber kebenaran katalog

`App\Support\AccessCatalog` = satu-satunya sumber daftar permission, grup UI,
template role, role eksternal, dan pemetaan legacy. `AccessSeeder` membaca katalog ini
dan bersifat idempoten (`updateOrCreate` + `syncPermissions`), hanya memberi role Spatie
kepada user yang belum punya role (tidak menimpa penugasan manual).

### Model & tabel baru

| Model | Tabel | Fungsi |
|-------|-------|--------|
| `App\Models\Role` | `roles` (diperluas) | label, deskripsi, `is_system`, `is_active`, `sort_order` |
| `App\Models\Permission` | `permissions` (diperluas) | module, label, `is_dangerous`, `sort_order`, `isWrite()` |
| `App\Models\UserDataScope` | `user_data_scopes` | scope `all` / `period` / `wave` / `study_program` |
| `App\Models\StaffAssignment` | `staff_assignments` | penugasan per pendaftaran + status + tenggat |
| `App\Support\Audit` | `activity_logs` (diperluas) | audit terpusat (actor, IP, before/after, subject) |

Kolom baru pada `users`: `user_type` (`camaba`/`internal`/`external`), `unit_name`,
`access_expires_at`, `scope_mode` (`all`/`scoped`).

---

## 4. Paket & Versi

| Komponen | Versi |
|----------|-------|
| PHP | 8.4.28 |
| Laravel Framework | 12.42.0 |
| Livewire | 3.7.1 |
| spatie/laravel-permission | 8.5.0 |
| DB test | MySQL `pmb_unmaris_testing` |

Konfigurasi Spatie (`config/permission.php`) diarahkan ke `App\Models\Role` dan
`App\Models\Permission`.

---

## 5. Daftar Permission (34, semuanya terpakai)

### Pendaftaran
- `applications.viewAny` — Melihat daftar pendaftar
- `applications.view` — Melihat detail pendaftaran
- `applications.view_sensitive` — Melihat data sensitif (NIK/NISN/alamat/HP)
- `applications.verify` — Memverifikasi data pendaftaran

### Berkas
- `documents.view` — Melihat dokumen
- `documents.view_sensitive` — Melihat dokumen identitas sensitif (KTP/KK/akta)
- `documents.download` — Mengunduh dokumen
- `documents.verify` — Menyetujui dokumen
- `documents.reject` — Menolak dokumen

### Pembayaran
- `payments.view` — Melihat pembayaran
- `payments.verify` — Memverifikasi pembayaran
- `payments.reject` — Menolak pembayaran

### Seleksi
- `selection.view` — Melihat seleksi
- `selection.assess` — Menilai komponen seleksi (nilai ujian tulis)
- `selection.manage` — Menetapkan keputusan seleksi
- `selection.publish` — Mengumumkan hasil seleksi
- `wawancara.assess` — Menilai wawancara

### Ujian
- `exam.schedules.manage` — Mengelola jadwal ujian
- `exam.attendance.manage` — Mengelola kehadiran ujian

### Master Data
- `master.manage` — Mengelola master data PMB
- `committees.manage` — Mengelola kepanitiaan

### Pengguna
- `users.view` — Melihat pengguna
- `users.create` — Menambah pengguna
- `users.update` — Mengubah pengguna
- `users.deactivate` — Mengaktifkan/menonaktifkan pengguna
- `users.assign_roles` — Menetapkan role pengguna

### Role & Permission
- `roles.manage` — Mengelola role
- `permissions.manage` — Mengelola permission
- `scopes.manage` — Mengelola data scope pengguna

### Penugasan
- `assignments.view` — Melihat penugasan
- `assignments.manage` — Mengelola penugasan

### Pengaturan & Audit
- `settings.view` — Melihat pengaturan
- `settings.update` — Mengubah pengaturan
- `activity.view` — Melihat log aktivitas

Permission bertanda **berbahaya** (perlu kehati-hatian saat memberi): view_sensitive,
documents.download/reject, payments.reject, selection.manage/publish, master/committees,
users.assign_roles, roles/permissions/scopes.manage, settings.update.

---

## 6. Daftar Role (16 template)

| Role | Deskripsi singkat | Kategori |
|------|-------------------|----------|
| `super_admin` | Akses penuh, tidak dapat dihapus/diubah | sistem |
| `admin_sistem` | Kelola pengguna, role, permission, scope, pengaturan | internal |
| `admin_pmb` | Operasional PMB penuh (verifikasi, seleksi, ujian, penugasan) | internal |
| `operator_pmb` | Bantu verifikasi berkas/pembayaran & administrasi peserta | internal |
| `verifikator_berkas` | Verifikasi dokumen yang ditugaskan | internal |
| `verifikator_keuangan` | Verifikasi pembayaran yang ditugaskan | internal |
| `panitia_seleksi` | Nilai, tetapkan, umumkan seleksi | internal |
| `penguji_ujian_tulis` | Kelola & nilai ujian tulis | internal |
| `pewawancara` | Lakukan & nilai wawancara | internal |
| `rektor` | Pantau data PMB & seleksi (read-only) | internal |
| `wakil_rektor` | Pantau data PMB & seleksi (read-only) | internal |
| `ketua_prodi` | Pantau pendaftar pada prodi lingkupnya | internal |
| `operator_pddikti` | Pelaporan PDDikti (read-only) | **eksternal** |
| `operator_akademik` | Bantu verifikasi berkas & administrasi akademik | internal |
| `auditor` | Audit baca + unduh | **eksternal** |
| `pengawas` | Pengawasan baca | **eksternal** |

Role eksternal (`auditor`, `pengawas`, `operator_pddikti`) ditandai di
`AccessCatalog::externalRoles()`; akun eksternal selalu read-only.

### Pemetaan legacy (menjaga akses awal)

| `users.role` lama | Role Spatie |
|-------------------|-------------|
| `admin` | `super_admin` |
| `akademik` | `verifikator_berkas` + `panitia_seleksi` + `penguji_ujian_tulis` |
| `keuangan` | `verifikator_keuangan` |
| `camaba` | (tanpa role staf; tetap akun pendaftar) |

Staf lama diberi `scope_mode = all` agar akses tidak menyusut saat migrasi; admin
dapat mempersempit lewat UI.

---

## 7. Migrasi

Baru:

| File | Isi |
|------|-----|
| `2026_12_05_093251_create_permission_tables.php` | Tabel standar Spatie (roles, permissions, pivot). |
| `2026_12_10_100000_extend_users_and_create_access_tables.php` | Kolom `users` (user_type, unit_name, access_expires_at, scope_mode); tabel `user_data_scopes`, `staff_assignments`; kolom audit (`subject_type/id`, `before`, `after`); kolom `roles` & `permissions`. |

Seluruh migrasi **aditif** dan memiliki `down()` yang sesuai. Tidak ada penghapusan
kolom/tabel lama, tidak ada `migrate:fresh` atau `db:wipe`.

Catatan `down()`: indeks `activity_logs_subject_index` di-drop eksplisit sebelum kolomnya.

---

## 8. File yang Diubah / Ditambah

### Ditambah (baru)
- `app/Enums/UserType.php`, `AssignmentTaskType.php`, `AssignmentStatus.php`
- `app/Models/Role.php`, `Permission.php`, `UserDataScope.php`, `StaffAssignment.php`
- `app/Support/AccessCatalog.php`, `app/Support/Audit.php`
- `app/Http/Middleware/EnsurePermission.php`, `EnsureStaff.php`
- `app/Http/Controllers/ActiveRoleController.php`
- `app/Livewire/Auth/RoleSwitcher.php`
- `app/Livewire/Admin/Roles/Index.php`, `Permissions/Index.php`, `Assignments/Index.php`
- `resources/views/livewire/auth/role-switcher.blade.php`
- `resources/views/livewire/admin/roles/index.blade.php`
- `resources/views/livewire/admin/permissions/index.blade.php`
- `resources/views/livewire/admin/assignments/index.blade.php`
- `database/seeders/AccessSeeder.php`
- `database/migrations/2026_12_05_093251_create_permission_tables.php`
- `database/migrations/2026_12_10_100000_extend_users_and_create_access_tables.php`
- `config/permission.php`
- `tests/Feature/AccessControlTest.php`
- `docs/PMB_ACCESS_CONTROL_FINAL_REPORT.md` (dokumen ini)

### Diubah (utama)
- `app/Models/User.php` — HasRoles, `hasPermission`, `activeRole`, data scope,
  assignment, expiry, read-only, fallback legacy.
- `app/Models/Application.php` — `scopeVisibleTo()`, `staffAssignments()`.
- `app/Models/ApplicationDocument.php` — `isSensitive()` + daftar requirement sensitif.
- `app/Models/ActivityLog.php` — fillable/casts `subject_*`, `before`, `after`.
- `app/Policies/*` — Application, ApplicationDocument(+Version), Payment,
  PaymentSubmission, SelectionResult: scope + assignment + sensitive.
- `app/Services/DocumentService.php`, `PaymentService.php`, `SelectionService.php`,
  `ExamPlacementService.php` — cek izin/assignment; `selection.assess`,
  `wawancara.assess`, `selection.publish`, `documents.reject`.
- `app/Http/Controllers/PrivateFileController.php` — policy + audit unduhan.
- `app/Http/Middleware/EnsureActiveUser.php`, `CheckRole.php` — expiry & role Spatie.
- `app/Providers/AppServiceProvider.php` — Gate untuk tiap permission + listener auth.
- `app/Livewire/Admin/*` — Dashboard, Applications Index/Show, Documents/Payments
  Queue, Selection, Exam Participants/Attendance, Logs, Users, Settings, Committees:
  permission + `visibleTo`/scope + UI gating.
- `app/Livewire/Forms/LoginForm.php` — tolak login akun nonaktif/kedaluwarsa + audit.
- `routes/web.php` — middleware `staff` + `permission:...`, route role/permission/
  assignment/switch-role.
- `bootstrap/app.php` — alias middleware `staff`, `permission`.
- `resources/views/components/admin-sidebar.blade.php` — nav sadar-permission.
- `resources/views/layouts/admin.blade.php` — role switcher.
- `resources/views/livewire/admin/applications/show.blade.php` — sembunyikan data
  sensitif tanpa izin.
- `resources/views/livewire/admin/documents|payments/verification-queue.blade.php`
  — tombol Tolak digating `@can`.
- `resources/views/livewire/admin/users/index.blade.php`, `selection/index.blade.php`.
- `database/seeders/AdminUserSeeder.php`, `DatabaseSeeder.php`.
- `tests/Pest.php` — `makeUser()` multi-role + `user_type`/`scope_mode`.
- `tests/Feature/AdminWorkflowTest.php` — render halaman role/permission/assignment.
- `composer.json`, `composer.lock` — tambah Spatie.

---

## 9. Pengujian

`tests/Feature/AccessControlTest.php` mencakup:

1. Katalog permission & template role ter-seed **idempoten**; jumlah izin tiap role sesuai;
   super admin memegang semua izin.
2. Multi-role: union izin saat tanpa role aktif; pembatasan saat role aktif dipilih.
3. Larangan switch ke role tak dimiliki; super admin tetap otoritatif.
4. Role dinonaktifkan berhenti memberi izin & tidak bisa menjadi role aktif.
5. Akun nonaktif/kedaluwarsa tidak punya izin efektif.
6. Akun eksternal tetap read-only walau role diberi izin tulis.
7. Data scope membatasi tabel & URL langsung; assignment membuka akses selama aktif.
8. Assignment menggerbangi policy verifikasi dokumen & pembayaran.
9. Staf ter-scope tidak bisa mengunduh berkas privat di luar scope.
10. Akun eksternal bisa lihat/unduh tetapi tidak bisa verifikasi via policy.
11. Switch role tervalidasi & tercatat di audit.
12. Login/logout/login gagal tercatat.
13. Akun kedaluwarsa di-logout & diaudit pada request berikutnya.
14. Super admin bisa membuat role granular; role super admin tidak bisa diubah.
15. Manajemen akses pengguna (multi-role, scope mode, data scope) + audit.
16. Manajemen penugasan (buat, ubah status, audit).

Hasil akhir: **159 test, 970 assertion, semua lulus** (termasuk test konten publik dan
kontak kepanitiaan pada `tests/Feature/PublicContentTest.php` &
`tests/Feature/CommitteeManagementTest.php`).

---

## 10. Risiko & Catatan

- **Migrasi pada data produksi**: jalankan `php artisan migrate` (bukan fresh). Seeder
  aman dijalankan berulang. Backup DB sebelum deploy tetap disarankan.
- **`scope_mode` default `scoped`** untuk user baru; staf lama di-set `all`. Jika admin
  mempersempit scope, pastikan data scope diisi agar petugas tidak kehilangan akses.
- **Union role tanpa role aktif** sengaja dipertahankan untuk kompatibilitas. Untuk
  kontrol lebih ketat, admin dapat mewajibkan pemilihan role aktif (kebijakan operasional).
- **Super Admin otoritatif** juga via legacy `users.role = admin`; jangan memberi nilai itu
  ke akun non-admin.
- **Eksternal read-only** bergantung pada klasifikasi `isWrite()`; jika menambah permission
  tulis baru, tambahkan ke `Permission::isWrite()`.
- **Permission legacy** `users.manage` & `settings.manage` masih ada di enum sebagai alias
  lama, **tidak di-seed** dan tidak dipakai — tidak menimbulkan permission hantu.
- **API/export/global search** belum ada di aplikasi; hook izin tidak di-seed untuk fitur
  yang belum diimplementasikan. Bila fitur ditambah, gunakan `visibleTo()` + permission yang ada.
- Unduhan berkas privat & data sensitif diaudit; pertimbangkan retensi log sesuai kebijakan.
- **PENTING (lingkungan saat ini)**: `DB_DATABASE` di `.env` sama dengan database test
  (`pmb_unmaris_testing`). Menjalankan `php artisan test` memakai `migrate:fresh` sehingga
  **menghapus data**. Untuk produksi/development nyata, pisahkan database test (mis. buat
  `.env.testing` dengan `DB_DATABASE=pmb_unmaris_test`) agar data tidak terhapus.

---

## 11. Panduan Super Admin

1. **Jalankan migrasi & seeder** (deploy):
   ```
   php artisan migrate
   php artisan db:seed --class=AccessSeeder
   ```
   (Seeder idempoten; aman diulang.)
2. **Kelola Role** — menu *Sistem → Role & Izin*:
   - Buat role baru, pilih permission per grup, simpan (teraudit).
   - Role `super_admin` tidak dapat diubah/dinonaktifkan/dihapus.
   - Role yang masih dipakai pengguna tidak dapat dihapus.
3. **Kelola Pengguna** — *Manajemen Pengguna → Kelola Akses*:
   - Pilih tipe akun (internal/eksternal), status aktif, masa berlaku.
   - Tetapkan **beberapa role** sekaligus.
   - Pilih mode scope (`all` atau `scoped`) lalu pilih periode/gelombang/prodi.
   - Akun eksternal otomatis read-only.
4. **Penugasan** — *Sistem → Penugasan Petugas*:
   - Tugaskan petugas ke pendaftaran untuk tugas tertentu (verifikasi berkas/pembayaran,
     ujian tulis, wawancara, seleksi) + tenggat & catatan.
   - Ubah status (Ditugaskan → Dikerjakan → Selesai/Dibatalkan).
5. **Audit** — *Sistem → Log Aktivitas* menampilkan login/logout/gagal login, ganti role,
   perubahan role/permission/scope, penugasan, verifikasi, seleksi, dan unduhan sensitif.
6. **Katalog Izin** — *Sistem → Katalog Izin* untuk melihat daftar permission, modul,
   dan penanda berbahaya.

## 12. Panduan Pengguna (Petugas)

- **Ganti role aktif**: gunakan dropdown *Role aktif* di topbar (muncul bila akun punya
  >1 role). Pilih "Gabungan semua role" untuk memakai seluruh izin yang dimiliki.
  Role yang tidak dimiliki tidak akan bisa dipilih.
- **Menu** hanya menampilkan fitur sesuai izin (sidebar sadar-permission).
- **Verifikasi**: hanya pendaftar dalam scope/penugasan Anda yang tampil. Tombol
  *Setujui*/*Tolak* mengikuti izin `documents.verify`/`documents.reject`
  (dan `payments.*` untuk pembayaran).
- **Data sensitif** (NIK, NISN, alamat, HP, dokumen identitas) hanya tampil bila Anda
  memiliki izin sensitif; jika tidak, ditampilkan "Disembunyikan".
- **Penugasan**: tugas Anda tampil di *Penugasan Petugas*; selesaikan agar akses
  ke pendaftaran terkait tetap sesuai kebijakan.
- Akun nonaktif atau kedaluwarsa akan otomatis dikeluarkan dan diminta menghubungi panitia.

---

## 13. Status

- Seluruh perubahan **belum di-commit** dan **belum di-push**.
- Tidak ada `migrate:fresh`, `db:wipe`, atau penghapusan data.
- Test suite: **159 passed, 970 assertions**.

---

## 14. Tindak Lanjut: Kontak Panitia & Konten Publik per Tahun Akademik

### 14.1 Kontak Panitia: Satu Sumber dari Modul Kepanitiaan

- **Masalah lama**: ada dua sumber kontak (tab *Kontak Panitia* di Pengaturan Situs dan
  modul Kepanitiaan). Tab Settings memakai `updateOrCreate(['id' => null], ...)` sehingga
  setiap simpan membuat baris baru tanpa validasi nomor unik → duplikat.
- **Keputusan**: modul **Kepanitiaan menjadi satu-satunya sumber kontak publik**. Tab
  *Kontak Panitia* di Pengaturan Situs dihapus beserta CRUD, route, dan seeder-nya.
- **Penanda publik**: kolom aditif `committee_members.is_public_contact` (default `false`).
  Di menu Kepanitiaan, tiap anggota aktif punya tombol **Jadikan Kontak Publik** /
  **Kontak Publik**; hanya anggota aktif pada kepanitiaan aktif (tidak diarsipkan) yang
  boleh ditandai. Perubahan diaudit (`committees.public_contact_toggled`).
- **Halaman publik `/kontak`**: mengambil anggota **aktif** dari kepanitiaan **aktif** pada
  **tahun akademik aktif** yang `is_public_contact = true`, diurutkan menurut jabatan
  (Ketua → Anggota). WhatsApp memakai `users.nomor_hp` (dinormalisasi ke `62…`); bila tidak
  ada nomor, ditampilkan email.
- **Data lama**: migrasi `2026_12_12_100000_add_public_contact_flag_to_committee_members`
  menambah kolom dan **mengosongkan** `contact_persons` (sesuai keputusan). Tabel
  `contact_persons` dibiarkan ada (deprecated) agar rollback aman; dapat di-drop di migrasi
  terpisah setelah yakin. Migrasi `2026_12_11_100000_...` (dedupe + unique index) tetap
  tersimpan sebagai riwayat tetapi tidak lagi dipakai.
- **Fallback**: bila belum ada anggota yang ditandai, halaman kontak tetap menampilkan
  alamat/email/WhatsApp utama kampus dari pengaturan situs.
- **Seeder demo**: `database/seeders/CommitteeContactSeeder.php` membuat 4 kontak panitia
  (Pak Yolen, Ibu Ritha, Pak Alex Popo, Ibu Ningsi) sebagai akun staf + anggota kepanitiaan
  aktif bertanda publik. Idempoten. Dijalankan manual:
  `php artisan db:seed --class=CommitteeContactSeeder`. Seeder ini **tidak** didaftarkan di
  `DatabaseSeeder` karena membuat akun pengguna; jalankan hanya saat diperlukan.

### 14.2 Konten Publik Mengikuti Tahun Akademik Aktif

- `AdmissionPeriod::current()` sekarang **mendahulukan tahun akademik aktif**
  (`AcademicYear::active()`): di dalam tahun itu dipilih periode terbuka, lalu periode
  `is_active`, lalu yang terbaru. Bila tahun aktif belum punya periode, fallback lama
  dipertahankan agar situs tidak kosong. Ini otomatis memperbaiki halaman beranda,
  persyaratan, biaya, dan jadwal.
- `AdmissionPeriod::activeWave()` menambahkan gelombang yang sedang terbuka (fallback ke
  gelombang aktif pertama). Beranda menampilkan **nama + tanggal gelombang** pada kartu
  status pendaftaran.
- **Halaman Pengumuman publik** baru: `/pengumuman` (daftar, paginasi) dan
  `/pengumuman/{slug}` (detail). Hanya pengumuman `is_published` dengan `published_at`
  yang sudah lewat yang tampil (scope `Announcement::published()`). Tautan "Lihat semua"
  ditambahkan di beranda dan menu navigasi desktop/seluler.
- `PublicController` menurunkan `contacts` dari kepanitiaan (bukan lagi `contact_persons`).

### 14.3 Berkas yang Diubah/Ditambah (tindak lanjut)

- `app/Models/AdmissionPeriod.php` — resolusi periode per tahun aktif + `activeWave()`.
- `app/Models/Announcement.php` — `published()` scope, route key `slug`.
- `app/Models/CommitteeMember.php` — `is_public_contact`, scope `publicContact()`,
  `whatsappNumber()`.
- `app/Enums/CommitteePosition.php` — `weight()` untuk urutan tampil.
- `app/Livewire/Admin/Committees/Index.php` — `togglePublicContact()` + audit.
- `app/Http/Controllers/PublicController.php` — pengumuman publik, `activeWave`, kontak
  dari kepanitiaan.
- `app/Livewire/Admin/Settings/Index.php` — hapus seluruh CRUD kontak.
- `routes/web.php` — route `public.announcements`, `public.announcement`.
- `resources/views/layouts/public.blade.php` — menu Pengumuman.
- `resources/views/public/home.blade.php` — gelombang aktif + tautan pengumuman.
- `resources/views/public/announcements.blade.php`, `announcement.blade.php` — halaman baru.
- `resources/views/public/contact.blade.php` — render anggota kepanitiaan.
- `resources/views/livewire/admin/committees/index.blade.php` — tombol kontak publik + info HP.
- `resources/views/livewire/admin/settings/index.blade.php` — hapus tab Kontak Panitia.
- `database/migrations/2026_12_12_100000_add_public_contact_flag_to_committee_members.php`.
- `database/seeders/DatabaseSeeder.php` — hapus `ContactPersonSeeder`.
- `database/seeders/CommitteeContactSeeder.php` — seeder kontak panitia berbasis
  kepanitiaan (dijalankan manual, idempoten).
- **Dihapus**: `app/Models/ContactPerson.php`, `app/Services/ContactPersonService.php`,
  `database/seeders/ContactPersonSeeder.php`.
- `tests/Feature/PublicContentTest.php` — test konten publik & kontak kepanitiaan.
- `tests/Feature/CommitteeManagementTest.php` — test toggle kontak publik.
- `tests/Feature/PublicPortalTest.php` — render halaman pengumuman.
