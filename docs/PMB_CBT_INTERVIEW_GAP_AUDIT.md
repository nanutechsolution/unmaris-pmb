# PMB UNMARIS 2027/2028 — Audit Gap: CBT & Interview

Tanggal audit: 4 Desember 2026
Tahap setelah: Fase 13 — Exam Scheduling (selesai, terverifikasi: 82 tes lulus, 444 assertions).
Tahap saat ini: **Audit dan perencanaan saja.** Tidak ada implementasi Fase 14–17 pada tahap ini.

Berdasarkan peninjauan terhadap source of truth di repository ini:

1. `database/migrations/` aktif.
2. Hasil `php artisan migrate:status` dan tabel aktif pada `pmb_unmaris_testing`.
3. `app/Models`, `app/Services`, `app/Livewire`, `app/Http/Controllers`, `app/Policies`, `routes/*`.
4. `resources/views`, `resources/views/livewire`, `resources/views/pdf`.
5. `tests/Feature`.
6. Dokumentasi di `docs/`.

## 1. Ringkasan Status 20 Fitur

| No | Fitur | Status | Catatan |
|---|---|---|---|
| 1 | Bank soal CBT | BELUM ADA | Engine CBT lama dihapus pada pembersihan fase. |
| 2 | Kategori dan mata ujian | BELUM ADA | Tidak ada entitas sama sekali. |
| 3 | Pilihan jawaban dan kunci jawaban | BELUM ADA | Tidak ada entitas sama sekali. |
| 4 | Paket soal | BELUM ADA | `UjianPaket` dihapus dari working tree. |
| 5 | Randomisasi soal | BELUM ADA | Tidak ada kode. |
| 6 | Snapshot soal | BELUM ADA | Tidak ada kode. |
| 7 | Portal pengerjaan CBT | BELUM ADA | Tidak ada kode/route/test. |
| 8 | Timer berbasis server | BELUM ADA | Tidak ada kode. |
| 9 | Autosave jawaban | BELUM ADA | Tidak ada kode. |
| 10 | Attempt dan riwayat pengerjaan | BELUM ADA | Tidak ada kode. |
| 11 | Penilaian otomatis | BELUM ADA | Tidak ada kode. |
| 12 | Penilaian esai manual | BELUM ADA | Tidak ada kode. |
| 13 | Dashboard dosen pewawancara | BELUM ADA | Tidak ada role/permission dosen. |
| 14 | Profil pendaftar untuk wawancara | SUDAH ADA TETAPI BELUM LENGKAP | Data snapshot interview-ready tersedia; alur penilaian dosen belum. |
| 15 | Penugasan dosen | BELUM ADA | Tidak ada mekanisme penugasan. |
| 16 | Antrean wawancara | BELUM ADA | Tidak ada antre queue. |
| 17 | Form penilaian wawancara | SUDAH ADA TETAPI BELUM LENGKAP | Nilai interview hanya dapat dimasukkan admin via keputusan seleksi. |
| 18 | Rekomendasi dosen | BELUM ADA | Tidak ada mekanisme rekomendasi. |
| 19 | Rekap hasil seleksi | SUDAH ADA TETAPI BELUM LENGKAP | Skor final (rata-rata) ada; integrasi CBT/bobot belum. |
| 20 | Keputusan akhir kelulusan | SUDAH ADA TETAPI BELUM LENGKAP | Alur keputusan final ada & teruji; integrasi nilai CBT/wawancara belum. |

## 2. Hasil Detail Per Fitur

### Fitur CBT (No. 1–12): SEMUA **BELUM ADA**

Bukti bersama untuk seluruh fitur CBT: pada working tree saat ini **tidak ada** satu pun komponen CBT — tidak ada migration tabel CBT (`create_cbt_tables`), tidak ada model `Ujian*`, tidak ada service, tidak ada route, tidak ada Livewire, tidak ada view, tidak ada test, dan tabel `cbt_*` tidak ada pada database uji `pmb_unmaris_testing`.

- **No. 1 — Bank soal CBT — Status: BELUM ADA.**
  - Bukti: `database/migrations/2026_06_15_030549_create_cbt_tables.php`, `app/Models/UjianSoal.php`, `app/Models/UjianPaket.php`, `app/Models/UjianPilihan.php`, `app/Models/UjianPeserta.php`, `app/Models/UjianJawaban.php`, `app/Http/Controllers/Api/CbtController.php`, `app/Notifications/Admin/ExamNotification.php` tercatat di git (`HEAD`) namun **di-hapus** dari working tree (status `D` pada `git status --porcelain`); tidak ada tabel CBT aktif di DB uji.
  - E2E: TIDAK ADA.
  - Gap: engine bank soal harus dibangun baru pada fondasi Fase 14.

- **No. 2 — Kategori dan mata ujian — Status: BELUM ADA.**
  - Bukti: tidak ada entitas/kategori/mata ujian di `app/`, `database/`, `routes/`, `tests/`, atau `resources/views/`.
  - E2E: TIDAK ADA.

- **No. 3 — Pilihan jawaban dan kunci jawaban — Status: BELUM ADA.**
  - Bukti: tidak ada entitas pilihan/kunci di working tree aktif.
  - E2E: TIDAK ADA.

- **No. 4 — Paket soal — Status: BELUM ADA.**
  - Bukti: `app/Models/UjianPaket.php` dihapus dari working tree; tidak ada migration/paket aktif.
  - E2E: TIDAK ADA.

- **No. 5 — Randomisasi soal — Status: BELUM ADA.**
  - Bukti: tidak ada kode randomisasi di service/helper/enum.
  - E2E: TIDAK ADA.

- **No. 6 — Snapshot soal — Status: BELUM ADA.**
  - Bukti: tidak ada snapshot soal; menyesuaikan dengan snapshot aplikasi yang ada, namun tidak ada snapshot per soal/paket.
  - E2E: TIDAK ADA.

- **No. 7 — Portal pengerjaan CBT — Status: BELUM ADA.**
  - Bukti: tidak ada route (`routes/web.php` hanya berisi route ujian PMB baru; CBT controller/route dihapus), tidak ada Livewire, tidak ada view peserta.
  - E2E: TIDAK ADA.

- **No. 8 — Timer berbasis server — Status: BELUM ADA.**
  - Bukti: tidak ada timer/attempt service.
  - E2E: TIDAK ADA.

- **No. 9 — Autosave jawaban — Status: BELUM ADA.**
  - Bukti: tidak ada autosave service/queue.
  - E2E: TIDAK ADA.

- **No. 10 — Attempt dan riwayat pengerjaan — Status: BELUM ADA.**
  - Bukti: tidak ada attempt/riwayat.
  - E2E: TIDAK ADA.

- **No. 11 — Penilaian otomatis — Status: BELUM ADA.**
  - Bukti: tidak ada kode penilaian otomatis; penilaian memerlukan nilai CBT (No. 1–12) terlebih dahulu.
  - E2E: TIDAK ADA.

- **No. 12 — Penilaian esai manual — Status: BELUM ADA.**
  - Bukti: tidak ada penilaian esai; skor CBT harus ada dulu.
  - E2E: TIDAK ADA.

### Fitur Interview & Integrasi Seleksi (No. 13–20)

- **No. 13 — Dashboard dosen pewawancara — Status: BELUM ADA.**
  - Bukti: `App\Enums\Role` saat ini hanya `admin`, `akademik`, `keuangan`, `camaba`; tidak ada role/permission untuk dosen; Livewire lama `app/Livewire/Admin/WawancaraManager.php` dihapus dari working tree; tidak ada dashboard dosen.
  - E2E: TIDAK ADA.

- **No. 14 — Profil pendaftar untuk wawancara — Status: SUDAH ADA TETAPI BELUM LENGKAP.**
  - Bukti: data per aplikasi tersedia — snapshot biodata/pendidikan/keluarga (`application_profiles`, `application_educations`, `application_families`, koreksi via `application_data_corrections`) dan nilai wawancara (`selection_results.interview_score`, kolom pada `2026_12_04_100200_create_application_workflow_tables`).
  - E2E: PARSIAL. Data tersedia untuk admin/akademik; belum ada alur penilaian/interaksi dosen berbasis profil lengkap.
  - Gap: profil lengkap + catatan penilaian dosen untuk wawancara belum ada di UI.

- **No. 15 — Penugasan dosen — Status: BELUM ADA.**
  - Bukti: tidak ada tabel/model/role/permission penugasan dosen ↔ peserta wawancara.
  - E2E: TIDAK ADA.

- **No. 16 — Antrean wawancara — Status: BELUM ADA.**
  - Bukti: tidak ada antre queue wawancara (per dosen/ruang/jadwal).
  - E2E: TIDAK ADA.

- **No. 17 — Form penilaian wawancara — Status: SUDAH ADA TETAPI BELUM LENGKAP.**
  - Bukti: nilai wawancara dapat dimasukkan melalui `app/Livewire/Admin/Selection/Index.php` (`interview_score`, `written_score`, `notes`, `accepted_program_id`) dan `app/Services/SelectionService.php::decide(...)`.
  - E2E: PARSIAL. Alur penilaian inti admin ada; belum ada form penilaian khusus dosen per template/kriteria dan catatan dosen.
  - Gap: workflow penilaian dosen belum ada; keputusan final mengacu nilai admin.

- **No. 18 — Rekomendasi dosen — Status: BELUM ADA.**
  - Bukti: tidak ada mekanisme rekomendasi dosen.
  - E2E: TIDAK ADA.

- **No. 19 — Rekap hasil seleksi — Status: SUDAH ADA TETAPI BELUM LENGKAP.**
  - Bukti: `SelectionService` menghitung `final_score` sebagai rata-rata nilai yang ada (`written_score`, `interview_score`) dan menyimpannya di `selection_results.final_score`; bobot `interview_weight` disimpan di `admission_selection_settings` namun **belum dipakai** dalam perhitungan final score.
  - E2E: PARSIAL. Rekap nilai CBT (No. 1–12) belum ada; konsistensi bobot belum.
  - Gap: final score harus menggunakan bobot konfigurasi (Fase 16) dan nilai CBT/temuan wawancara.

- **No. 20 — Keputusan akhir kelulusan — Status: SUDAH ADA TETAPI BELUM LENGKAP.**
  - Bukti: `SelectionService::decide()` (keputusan Lulus/Tidak Lulus), `announce()`, sinkron status aplikasi (`Accepted`/`Rejected`), notifikasi, audit — sudah terimplementasi dan diuji (`tests/Feature/SelectionCorrectionTest.php`, `tests/Feature/AdminWorkflowTest.php`, Fase 11/13).
  - E2E: PARSIAL. Alur keputusan final inti sudah berjalan; belum ada integrasi penuh nilai CBT + wawancara + bobot untuk menghasilkan keputusan final.
  - Gap: pipeline penilaian CBT/wawancara harus menghasilkan nilai sebelum keputusan final.

## 3. Temuan Lintas-Fitur

1. **Sisa alur interview yang sudah ada:** alur `written_then_interview` memakai hadirnya ujian tulis + ambang nilai (`written_pass_enabled`/`written_pass_score`) — bukan nilai CBT — dan `SelectionFlow`/`ExamType::Interview` sudah ada. Ini menegaskan bahwa Fase 13 membangun fondasi alur, sementara engine CBT memang belum ada.
2. **Bobot penilaian:** `admission_selection_settings.interview_weight` tersedia, tetapi `SelectionService` menghitung final score sebagai rata-rata sederhana; bobot belum terpakai. Ini menghalangi Fase 16 (bobot penilaian dapat dikonfigurasi).
3. **Model role:** tidak ada role dosen/peneliti; interview management membutuhkan role baru atau perluasan permission (`exam.interview.manage`, dsb.) tanpa menghapus permission existing.
4. **Pembersihan fase:** modul CBT lama ikut terhapus pada fase pembersihan; penanda (`D`) di `git status` mencakup migrasi CBT, model `Ujian*`, controller CBT, notification interview, Livewire `WawancaraManager`, view wawancara, dan PDF kartu lama — sehingga fitur-fitur CBT tidak bisa "dikembalikan" tanpa reimplementasi.
5. **PDF kartu:** PDF kartu lama (`resources/views/pdf/kartu-ujian.blade.php`) juga terhapus dan telah digantikan oleh PDF baru Fase 13 (`resources/views/pdf/exam-card.blade.php`) — ini konsisten dengan arsitektur baru.

## 4. Rencana Implementasi

### Fase 14 — CBT Engine

- **Scope:** bank soal (No. 1), kategori & mata ujian (No. 2), pilihan/kunci (No. 3), paket soal (No. 4), randomisasi (No. 5), snapshot soal (No. 6), portal peserta (No. 7), timer server-side (No. 8), autosave (No. 9), attempt/riwayat (No. 10), penilaian otomatis (No. 11), penilaian esai manual (No. 12).
- **Dependensi:** tidak bergantung pada modul lama (dibatalkan); harus reuse pola transaksi, policy, notification, audit yang ada pada Fase 13.
- **Deliverables:** migration additive (bank soal, paket, attempt, jawaban), models/services/Livewire/route/view, notifikasi & audit, PDF kartu ujian.

### Fase 15 — Interview Management

- **Scope:** dashboard dosen (No. 13), profil wawancara (No. 14), penugasan (No. 15), antrean (No. 16), form penilaian (No. 17), rekomendasi dosen (No. 18).
- **Dependensi:** memakai `exam_participants`, `exam_schedules`, `exam_sessions`, `selection_results.interview_score`, role/permission baru atau perluasan.
- **Deliverables:** dashboard dosen, profil lengkap, penugasan dosen, antre queue, form penilaian, rekomendasi dosen.

### Fase 16 — Final Selection

- **Scope:** integrasi CBT + interview, bobot penilaian (No. 19), keputusan final (No. 20).
- **Dependensi:** nilai CBT (Fase 14) + nilai wawancara (Fase 15) + `SelectionService`.
- **Deliverables:** perhitungan final score memakai bobot, rekap nilai, keputusan final terintegrasi, pengumuman.

### Fase 17 — Testing

- **Scope:** automated tests untuk seluruh pipeline baru, security/authorization, simulasi volume, uji autosave/koneksi/pengumpulan, akses lintas peserta.
- **Dependensi:** Fase 14–16 selesai.
- **Deliverables:** `tests/Feature/*CBT*`, `tests/Feature/*Interview*`, integrasi selection.

## 5. Rekomendasi Urutan Implementasi Berdasarkan Kondisi Nyata Repository

1. **Fase 14 (CBT Engine) dulu** — tanpa nilai CBT, tidak ada skor yang dapat dihitung/dikoreksi untuk Fase 16; alur `written_then_interview` saat ini sudah menunggu nilai/interaksi CBT.
2. **Fase 15 (Interview Management) di tengah** — setelah skema nilai CBT/attempt tersedia, interview management dapat menempel pada `exam_*` yang sudah ada; namun interview management juga bisa dibangun paralel karena tidak bergantung nilai CBT.
3. **Fase 16 (Final Selection)** — setelah nilai CBT dan interview keduanya ada; wajib memutuskan dulu apakah bobot `interview_weight` dipakai pada final score.
4. **Fase 17 (Testing)** — menutup setelah ketiga fase di atas.

Prioritas rekomendasi: **CBT Engine → Interview Management → Final Selection → Testing**, dengan Fase 16 hanya dimulai setelah nilai CBT dan wawancara benar-benar tersedia.
