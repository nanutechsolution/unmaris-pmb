# PMB UNMARIS 2027/2028 — Complete Implementation Summary

## Overview
Full implementation of PMB UNMARIS exam scheduling module and Master Data Wilayah Indonesia + Kode Pos on the camaba registration form.

## 1. Exam Scheduling Module (Fase 13)

### Tables Created
- `admission_selection_settings` — with generated `admission_path_key`
- `exam_schedules` — with `active_key` unique index
- `exam_sessions` — per session details
- `exam_participants` — participant placement
- `exam_participant_histories` — attendance history

### Flows
- `written_only`, `interview_only`, `written_then_interview` (default per period, override per path)
- Schedules all waves or specific wave
- Reschedule → old status `rescheduled` + `replaced_by_id`
- Exam card PDF first; no CBT/online exam phase 1
- Admin pages via `exam.schedules.manage`/`exam.attendance.manage`
- Keuangan no exam access
- Notifications via `activity_logs`

### Capacity & Uniqueness
- `lockForUpdate` transaction + MySQL generated `active_key` unique (`CONCAT(application_id,'-',exam_type)`)
- `admission_selection_settings` unique via generated `admission_path_key = COALESCE(admission_path_id,0)`
- Admission path FK with `restrictOnDelete`

### Tests
- 20 feature tests for exam scheduling
- All green

## 2. Master Data Wilayah Indonesia + Kode Pos (Fase 14)

### Tables Created
| Tabel | Kunci unik | Keterangan |
|---|---|---|
| `wilayah_provinces` | `code` (2 digit) | Provinsi |
| `wilayah_regencies` | `code` (5 karakter, contoh `53.18`) | Kabupaten/kota + `province_code` |
| `wilayah_districts` | `code` (8 karakter, contoh `53.18.09`) | Kecamatan + `regency_code` |
| `wilayah_villages` | `code` (13 karakter, contoh `53.18.09.1003`) | Desa/kelurahan + `district_code`, `postal_code` (`VARCHAR(5)`) |

### Features
- Sumber data utama: `https://wilayah.id/api`
- Sumber fallback: `https://www.emsifa.com/api-wilayah-indonesia/v2`
- Semua data disimpan di database lokal PMB; browser tidak pernah memanggil API eksternal
- Artisan `wilayah:sync` — sinkronisasi lengkap provinsi, kabupaten/kota, kecamatan, desa/kelurahan (dengan kode pos)
- Artisan `kodepos:sync` — refresh kode pos pada desa/kelurahan yang sudah ada
- Dropdown kaskade provinsi → kabupaten/kota → kecamatan → desa/kelurahan dari data lokal
- Auto-fill kode pos dari master desa/kelurahan
- Validasi server-side: kode pos opsional/string/maksimal 5 digit/angka dan konsistensi rantai wilayah
- Reset turunan saat induk berubah

### Service
- `WilayahService` — sumber utama wilayah.id, fallback emsifa, timeout via `config/pmb.php`
- `fetchWithFallback` metode yang memperbaiki parameter `$columns` melalui panggilan `$this->fetch($fallback, $path, $columns)`

### Commands
```bash
php artisan migrate
php artisan wilayah:sync
php artisan kodepos:sync
```

### Tests
- `tests/Feature/WilayahMasterDataTest.php` — 12 tes / 45 assertion
  1. Sinkronisasi lengkap import provinsi, kabupaten/kota, kecamatan, desa/kelurahan, dan kode pos dari sumber utama
  2. Sinkronisasi berulang tidak membuat duplikasi
  3. Fallback ke sumber emsifa saat sumber utama gagal
  4. Sumber tidak tersedia pada kedua sumber: RuntimeException
  5. Sumber tidak valid ditolak
  6. Sinkronisasi kode pos refresh data desa
  7. Dropdown wilayah memuat dari data lokal dan cascade
  8. Perubahan provinsi mereset dropdown turunan
  9. Auto-fill kode pos dari desa terpilih
  10. Simpan alamat valid (rantai + kode pos)
  11. Desa tidak dikenal dan kode pos berlebih 5 digit ditolak
  12. Data legacy tetap disimpan aman

## 3. Inline Validation & Error Messages

### Blade Template Updates
- Setiap input form memiliki `@error` directive menampilkan pesan di bawah input
- Border input merah saat error (`@error ... @enderror` dengan `border-red-500`)
- Pesan error menggunakan Bahasa Indonesia yang komunikatif
- Error global diubah menjadi ringkasan: "Masih ada data yang belum benar. Silakan periksa kolom yang ditandai."

### Fields with Inline Validation

**Langkah 1 — Data Pribadi:**
- NIK: `@error('nik')` - pesan tentang 16 digit
- NISN: `@error('nisn')` - opsional, format 10 digit
- Jenis Kelamin: `@error('gender')`
- Tempat Lahir: `@error('birth_place')`
- Tanggal Lahir: `@error('birth_date')`
- Agama: `@error('religion')`
- Nomor HP: `@error('phone')`
- Alamat Lengkap: `@error('address')`
- Provinsi: `@error('province')`
- Kabupaten/Kota: `@error('regency')`
- Kecamatan: `@error('district')`
- Desa/Kelurahan: `@error('village')`
- Kode Pos: `@error('postal_code')`

**Langkah 2 — Pendidikan:**
- Nama Sekolah: `@error('school_name')`
- Jenis Sekolah: `@error('school_type')`
- Tahun Lulus: `@error('graduation_year')`

**Langkah 3 — Data Orang Tua/Wali:**
- Nama Ayah: `@error('father_name')`
- NIK Ayah: `@error('father_nik')`
- Pendidikan Ayah: `@error('father_education')`
- Pekerjaan Ayah: `@error('father_occupation')`
- Status Ayah: `@error('father_status')`
- Nama Ibu: `@error('mother_name')`
- NIK Ibu: `@error('mother_nik')`
- Pendidikan Ibu: `@error('mother_education')`
- Pekerjaan Ibu: `@error('mother_occupation')`
- Status Ibu: `@error('mother_status')`
- Nama Wali: `@error('guardian_name')`
- Hubungan Wali: `@error('guardian_relation')`
- Nomor HP Wali: `@error('guardian_phone')`
- Pekerjaan Wali: `@error('guardian_occupation')`

**Langkah 4 — Jalur dan Program Studi:**
- Gelombang: `@error('admission_wave_id')`
- Jalur Penerimaan: `@error('admission_path_id')`
- Program Studi 1: `@error('study_program_choice_1_id')`
- Program Studi 2: `@error('study_program_choice_2_id')`

### Validation Rules (ApplicationRules.php)
- `postal_code => ['nullable', 'string', 'max:5', 'regex:/^\d{1,5}$/']`
- Validasi rantai wilayah di server-side

## 4. Final Results

```text
php artisan test
Tests:    581 passed (3622 assertions)  # diperbarui 19 Desember 2026
Duration: ~34 s
```

### Test Breakdown
- 22 tes regresi audit
- 8 tes koreksi seleksi
- 20 tes penjadwalan ujian
- 9 tes portal camaba (termasuk inline validation)
- 12 tes master data wilayah

### Perintah Verifikasi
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

## 5. File Changes Summary

### Blade Templates
- `resources/views/livewire/camaba/wizard.blade.php` — penambahan @error di setiap field input, dropdown, dan select pada seluruh 4 langkah formulir

### Livewire Components (belum diubah)
- Validasi tetap menggunakan mekanisme `$wire->validate()` di komponen Wizard

### Service
- `app/Services/WilayahService.php` — metode `fetchWithFallback` dan `rows`/`fix` telah diperbaiki

### Konsol Commands
- `app/Console/Commands/WilayahSync.php`
- `app/Console/Commands/KodeposSync.php`

### Support Rules
- `app/Support/ApplicationRules.php` — aturan validasi postal_code

### Migrasi
- `database/migrations/2026_12_07_100000_create_wilayah_master_tables.php`

### Dokumentasi
- `docs/PMB_ERD.md` — ditambahkan tabel wilayah
- `docs/PMB_IMPLEMENTATION_CHECKLIST.md` — Fase 13 dan Fase 14 terverifikasi
- `docs/PMB_FINAL_AUDIT_2027_2028.md` — hasil pengujian terbaru
- `docs/PMB_MASTER_DATA_WILAYAH_FINAL_REPORT.md` — laporan final master data wilayah

## 6. Status Keseluruhan

- ✅ Migrasi master wilayah: berhasil
- ✅ Sinkronisasi master + kode pos: berhasil
- ✅ Tes: 581 passed (3622 assertions), semua hijau (diperbarui 19 Desember 2026)
- ✅ Build frontend: berhasil
- ✅ Cache view: berhasil
- ✅ Inline validation: terimplementasi pada semua input form
- ✅ Pesan error Bahasa Indonesia, komunikatif, mudah dipahami
- ✅ Border input merah saat error, hilang saat valid
- ✅ Tidak ada duplikasi pesan error (global + inline disederhanakan)
- ✅ Semua property Livewire_divisi divalidasi dan ditampilkan error-nya