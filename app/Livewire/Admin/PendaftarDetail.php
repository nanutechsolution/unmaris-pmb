<?php

namespace App\Livewire\Admin;

use Livewire\Component;
use Livewire\WithFileUploads;
use App\Models\Pendaftar;
use App\Models\StudyProgram;
use App\Services\Logger;
use Illuminate\Support\Facades\Mail;
use App\Mail\PmbNotification;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Livewire\Attributes\Layout;
use Carbon\Carbon;

#[Layout('layouts.admin')]
class PendaftarDetail extends Component
{
    use WithFileUploads;

    public $pendaftar_id;

    // --- PROPERTI AKADEMIK & SELEKSI ---
    public $catatan_seleksi = 'Tidak ada catatan.';
    public $rekomendasi_prodi;
    public $nilai_ujian = 80;
    public $jadwal_ujian = "2024-07-01T09:00";
    public $lokasi_ujian = "A3";
    public $nilai_wawancara = 90;
    public $jadwal_wawancara = "2024-07-01T10:00";

    // --- PROPERTI EDIT BIODATA & ORANG TUA ---
    public $isEditingBiodata = false;
    public $edit_name, $edit_nik, $edit_tempat_lahir, $edit_tgl_lahir, $edit_jenis_kelamin, $edit_agama, $edit_alamat, $edit_nomor_hp, $edit_asal_sekolah;

    public $edit_nama_ayah, $edit_nik_ayah, $edit_status_ayah, $edit_pendidikan_ayah, $edit_pekerjaan_ayah;
    public $edit_nama_ibu, $edit_nik_ibu, $edit_status_ibu, $edit_pendidikan_ibu, $edit_pekerjaan_ibu;

    // --- PROPERTI GANTI BERKAS ---
    public $showUploadModal = false;
    public $upload_tipe;
    public $upload_label;
    public $upload_file;



    // --- PROPERTI UBAH PRODI PILIHAN ---
    public $isEditingProdi = false;
    public $edit_pilihan_prodi_1;
    public $edit_pilihan_prodi_2;
    public function mount($id)
    {

        $user = auth()->user();

        $allowedRoles = ['admin', 'akademik', 'keuangan'];

        if (!in_array($user->role, $allowedRoles)) {
            abort(403, 'Unauthorized');
        }

        $this->pendaftar_id = $id;
        $pendaftar = Pendaftar::findOrFail($id);

        $this->catatan_seleksi = $pendaftar->catatan_seleksi;
        $this->rekomendasi_prodi = $pendaftar->rekomendasi_prodi;

        $this->nilai_ujian = $pendaftar->nilai_ujian;
        $this->jadwal_ujian = $pendaftar->jadwal_ujian ? Carbon::parse($pendaftar->jadwal_ujian)->format('Y-m-d\TH:i') : null;
        $this->lokasi_ujian = $pendaftar->lokasi_ujian;
        $this->nilai_wawancara = $pendaftar->nilai_wawancara;
        $this->jadwal_wawancara = $pendaftar->jadwal_wawancara ? Carbon::parse($pendaftar->jadwal_wawancara)->format('Y-m-d\TH:i') : null;
    }


    // ==========================================
    // FITUR UBAH PRODI PILIHAN
    // ==========================================
    public function editProdi()
    {
        $this->edit_pilihan_prodi_1 = $this->pendaftar->pilihan_prodi_1;
        $this->edit_pilihan_prodi_2 = $this->pendaftar->pilihan_prodi_2;
        $this->isEditingProdi = true;
    }

    public function batalEditProdi()
    {
        $this->isEditingProdi = false;
        $this->resetValidation();
    }

    public function simpanProdi()
    {
        // Validasi input
        $this->validate([
            'edit_pilihan_prodi_1' => 'required|string|max:255',
            'edit_pilihan_prodi_2' => 'nullable|string|max:255',
        ]);

        $pendaftar = $this->pendaftar;

        // Simpan pembaruan ke database
        $pendaftar->update([
            'pilihan_prodi_1' => $this->edit_pilihan_prodi_1,
            'pilihan_prodi_2' => $this->edit_pilihan_prodi_2,
        ]);

        $this->isEditingProdi = false;

        // Catat ke log aktivitas
        Logger::record('UPDATE', 'Ubah Prodi Pilihan', "Admin merubah pilihan prodi untuk pendaftar #{$pendaftar->id}");

        session()->flash('success', 'Pilihan Program Studi berhasil diperbarui!');
    }
    public function getPendaftarProperty()
    {
        return Pendaftar::with(['user', 'gelombang'])->findOrFail($this->pendaftar_id);
    }

    // ==========================================
    // 1. FITUR BIODATA & DATA ORANG TUA
    // ==========================================
    public function editBiodata()
    {
        $pendaftar = $this->pendaftar;

        $this->edit_name = $pendaftar->user->name;
        $this->edit_nik = $pendaftar->nik;
        $this->edit_tempat_lahir = $pendaftar->tempat_lahir;
        $this->edit_tgl_lahir = $pendaftar->tgl_lahir ? Carbon::parse($pendaftar->tgl_lahir)->format('Y-m-d') : null;
        $this->edit_jenis_kelamin = $pendaftar->jenis_kelamin;
        $this->edit_agama = $pendaftar->agama;
        $this->edit_alamat = $pendaftar->alamat;
        $this->edit_nomor_hp = $pendaftar->nomor_hp;
        $this->edit_asal_sekolah = $pendaftar->asal_sekolah;

        $this->edit_nama_ayah = $pendaftar->nama_ayah;
        $this->edit_nik_ayah = $pendaftar->nik_ayah;
        $this->edit_status_ayah = $pendaftar->status_ayah ?? 'Hidup';
        $this->edit_pendidikan_ayah = $pendaftar->pendidikan_ayah;
        $this->edit_pekerjaan_ayah = $pendaftar->pekerjaan_ayah;

        $this->edit_nama_ibu = $pendaftar->nama_ibu;
        $this->edit_nik_ibu = $pendaftar->nik_ibu;
        $this->edit_status_ibu = $pendaftar->status_ibu ?? 'Hidup';
        $this->edit_pendidikan_ibu = $pendaftar->pendidikan_ibu;
        $this->edit_pekerjaan_ibu = $pendaftar->pekerjaan_ibu;

        $this->isEditingBiodata = true;
    }

    public function simpanBiodata()
    {
        $this->edit_nik = preg_replace('/[^0-9]/', '', (string) $this->edit_nik);
        $this->edit_nomor_hp = preg_replace('/[^0-9]/', '', (string) $this->edit_nomor_hp);
        $this->edit_nik_ayah = preg_replace('/[^0-9]/', '', (string) $this->edit_nik_ayah);
        $this->edit_nik_ibu = preg_replace('/[^0-9]/', '', (string) $this->edit_nik_ibu);

        $this->validate([
            'edit_name' => 'required|string|max:255',
            'edit_nomor_hp' => 'required|string|min:10|max:15',
            'edit_nik' => 'required|digits:16',
            'edit_jenis_kelamin' => 'required|in:L,P',
            'edit_tempat_lahir' => 'required|string|max:255',
            'edit_tgl_lahir' => 'required|date|before_or_equal:today',
            'edit_agama' => 'nullable|string|max:50',
            'edit_alamat' => 'required|string',
            'edit_asal_sekolah' => 'required|string|max:255',
            'edit_nama_ayah' => 'required|string|max:255',
            'edit_status_ayah' => 'required|in:Hidup,Meninggal',
            'edit_nik_ayah' => 'nullable|required_if:edit_status_ayah,Hidup|digits:16',
            'edit_pendidikan_ayah' => 'nullable|string|max:50',
            'edit_pekerjaan_ayah' => 'nullable|string|max:255',
            'edit_nama_ibu' => 'required|string|max:255',
            'edit_status_ibu' => 'required|in:Hidup,Meninggal',
            'edit_nik_ibu' => 'nullable|required_if:edit_status_ibu,Hidup|digits:16',
            'edit_pendidikan_ibu' => 'nullable|string|max:50',
            'edit_pekerjaan_ibu' => 'nullable|string|max:255',
        ]);

        $pendaftar = $this->pendaftar;

        try {
            DB::transaction(function () use ($pendaftar) {
                $pendaftar->user->update([
                    'name' => $this->edit_name,
                    'nomor_hp' => $this->edit_nomor_hp
                ]);

                $pendaftar->update([
                    'nik' => $this->edit_nik,
                    'tempat_lahir' => $this->edit_tempat_lahir,
                    'tgl_lahir' => $this->edit_tgl_lahir,
                    'jenis_kelamin' => $this->edit_jenis_kelamin,
                    'agama' => $this->edit_agama,
                    'alamat' => $this->edit_alamat,
                    'nomor_hp' => $this->edit_nomor_hp,
                    'asal_sekolah' => $this->edit_asal_sekolah,
                    'nama_ayah' => $this->edit_nama_ayah,
                    'nik_ayah' => empty($this->edit_nik_ayah) ? null : $this->edit_nik_ayah,
                    'status_ayah' => $this->edit_status_ayah,
                    'pendidikan_ayah' => $this->edit_pendidikan_ayah,
                    'pekerjaan_ayah' => $this->edit_pekerjaan_ayah,
                    'nama_ibu' => $this->edit_nama_ibu,
                    'nik_ibu' => empty($this->edit_nik_ibu) ? null : $this->edit_nik_ibu,
                    'status_ibu' => $this->edit_status_ibu,
                    'pendidikan_ibu' => $this->edit_pendidikan_ibu,
                    'pekerjaan_ibu' => $this->edit_pekerjaan_ibu,
                ]);
            });

            $this->isEditingBiodata = false;
            Logger::record('UPDATE', 'Edit Biodata', "Admin mengubah biodata pendaftar #{$pendaftar->id}");
            session()->flash('success', 'Data Biodata dan Orang Tua berhasil diperbarui!');
        } catch (\Exception $e) {
            Logger::record('ERROR', 'Gagal Edit Biodata', "DB Error pada #{$pendaftar->id}: " . $e->getMessage());
            session()->flash('error', 'Terjadi kesalahan sistem saat menyimpan data.');
        }
    }

    // ==========================================
    // 2. FITUR AKADEMIK & NILAI
    // ==========================================
    public function simpanAkademik()
    {
        $this->jadwal_ujian = empty($this->jadwal_ujian) ? null : $this->jadwal_ujian;
        $this->jadwal_wawancara = empty($this->jadwal_wawancara) ? null : $this->jadwal_wawancara;

        $this->validate([
            'nilai_ujian' => 'required|numeric|min:0|max:100',
            'jadwal_ujian' => 'nullable|date',
            'lokasi_ujian' => 'nullable|string|max:255',
            'nilai_wawancara' => 'nullable|numeric|min:0|max:100',
            'jadwal_wawancara' => 'nullable|date',
            'rekomendasi_prodi' => 'nullable|string|max:255',
            'catatan_seleksi' => 'nullable|string',
        ]);

        $pendaftar = $this->pendaftar;

        $pendaftar->update([
            'nilai_ujian' => $this->nilai_ujian,
            'jadwal_ujian' => $this->jadwal_ujian,
            'lokasi_ujian' => $this->lokasi_ujian,
            'nilai_wawancara' => empty($this->nilai_wawancara) ? 0 : $this->nilai_wawancara,
            'jadwal_wawancara' => $this->jadwal_wawancara,
            'rekomendasi_prodi' => $this->rekomendasi_prodi,
            'catatan_seleksi' => $this->catatan_seleksi,
        ]);

        Logger::record('UPDATE', 'Input Akademik', "Admin mengupdate nilai/rekomendasi pendaftar #{$pendaftar->id}");
        session()->flash('success', 'Data Akademik & Rekomendasi Prodi berhasil disimpan!');
    }

    // ==========================================
    // 3. FITUR UBAH BERKAS OLEH ADMIN
    // ==========================================
    public function openUploadModal($id, $label)
    {
        $this->upload_tipe = $id;
        $this->upload_label = $label;
        $this->showUploadModal = true;
        $this->reset('upload_file');
    }

    public function closeUploadModal()
    {
        $this->showUploadModal = false;
        $this->reset('upload_file');
    }

    public function gantiBerkasAdmin()
    {
        $this->validate([
            'upload_file' => 'required|file|mimes:pdf,jpg,jpeg,png,webp|max:5120'
        ]);

        $map = [
            'ktp' => 'ktp_path',
            'akta' => 'akta_path',
            'ijazah' => 'ijazah_path',
            'transkrip' => 'transkrip_path',
            'beasiswa' => 'file_beasiswa',
            'foto' => 'foto_path',
        ];

        if (!array_key_exists($this->upload_tipe, $map)) return;

        $pendaftar = $this->pendaftar;
        $field = $map[$this->upload_tipe];

        if ($pendaftar->$field && Storage::disk('public')->exists($pendaftar->$field)) {
            Storage::disk('public')->delete($pendaftar->$field);
        }

        // Tentukan folder: pisahkan pas foto agar lebih rapih di direktori
        $folder = $this->upload_tipe === 'foto' ? 'uploads/foto_pendaftar' : 'uploads/dokumen_pendaftar';
        $path = $this->upload_file->store($folder, 'public');
        $pendaftar->$field = $path;

        // Hanya tambahkan ke "doc_status" jika bukan foto
        // (agar sistem validasi persentase verifikasi berkas tidak ikut tertimpa foto)
        if ($this->upload_tipe !== 'foto') {
            $currentStatus = $pendaftar->doc_status ?? [];
            $currentStatus[$this->upload_tipe] = [
                'status' => 'approved',
                'reason' => 'Diunggah dan divalidasi langsung oleh Admin',
                'date' => now()->toDateTimeString()
            ];
            $pendaftar->doc_status = $currentStatus;
        }

        $pendaftar->save();

        Logger::record('UPDATE', 'Ganti Berkas Admin', "Admin mengganti berkas {$this->upload_tipe} milik #{$pendaftar->id}");

        $this->closeUploadModal();
        session()->flash('success', "Sukses: Berkas {$this->upload_label} telah diunggah dan otomatis tervalidasi.");
    }

    public function rejectDocument($docId, $reason)
    {
        if (empty(trim($reason))) {
            session()->flash('error', 'Alasan penolakan mutlak wajib diisi!');
            return;
        }

        $map = ['ktp' => 'ktp_path', 'akta' => 'akta_path', 'ijazah' => 'ijazah_path', 'transkrip' => 'transkrip_path', 'beasiswa' => 'file_beasiswa'];
        $field = $map[$docId];
        $pendaftar = $this->pendaftar;
        $path = $pendaftar->$field;

        if ($path) {
            DB::transaction(function () use ($pendaftar, $path, $docId, $reason, $field) {
                if (Storage::disk('public')->exists($path)) {
                    Storage::disk('public')->delete($path);
                }

                $currentStatus = $pendaftar->doc_status ?? [];
                $currentStatus[$docId] = [
                    'status' => 'rejected',
                    'reason' => trim($reason),
                    'date' => now()->toDateTimeString()
                ];

                $pendaftar->doc_status = $currentStatus;
                $pendaftar->$field = null;
                $pendaftar->status_pendaftaran = 'perbaikan';
                $pendaftar->save();
            });

            try {
                Mail::to($pendaftar->user->email)->send(new PmbNotification(
                    $pendaftar->user,
                    'Perbaikan Dokumen Diperlukan',
                    'STATUS: PERBAIKAN BERKAS',
                    "Dokumen ($docId) Anda ditolak oleh panitia PMB. Alasan penolakan: \"$reason\".",
                    'PERBAIKI SEKARANG',
                    route('camaba.formulir'),
                    'error'
                ));
            } catch (\Exception $e) {
            }

            Logger::record('UPDATE', 'Tolak Dokumen', "Menolak dokumen $docId milik #{$pendaftar->id}.");
            session()->flash('success', "Dokumen berhasil ditolak. Pendaftar telah diminta memperbaiki.");
        }
    }

    // ==========================================
    // 4. KEPUTUSAN KELULUSAN & STATUS
    // ==========================================
    public function updateStatus($status, array $checkedDocs = [])
    {
        $pendaftar = $this->pendaftar;
        $oldStatus = $pendaftar->status_pendaftaran;

        if ($status == 'lulus' && $pendaftar->status_pembayaran !== 'lunas') {
            session()->flash('error', 'Validasi Gagal: Pendaftar yang belum lunas tidak dapat diluluskan!');
            return;
        }

        if ($status == 'lulus' && $pendaftar->nilai_ujian <= 0) {
            session()->flash('error', 'Validasi Gagal: Nilai ujian pendaftar belum diinput atau 0.');
            return;
        }

        // Validasi dokumen untuk melanjutkan ke tahap verifikasi
        // Minimal 2 dokumen wajib harus valid: Ijazah/SKL dan Transkrip Nilai
        // (KTP/KK dan Akta Kelahiran tidak wajib diisi/diunggah)
        if ($status == 'verifikasi') {
            $requiredDocs = ['ijazah', 'transkrip'];
            $missingDocs = [];
            foreach ($requiredDocs as $docId) {
                $path = match ($docId) {
                    'ktp' => $pendaftar->ktp_path,
                    'akta' => $pendaftar->akta_path,
                    'ijazah' => $pendaftar->ijazah_path,
                    'transkrip' => $pendaftar->transkrip_path,
                    default => null,
                };
                if (empty($path) || !in_array($docId, $checkedDocs)) {
                    $missingDocs[] = $docId;
                }
            }
            if (!empty($missingDocs)) {
                session()->flash('error', 'Validasi Gagal: Dokumen wajib belum lengkap. Unggah dan tandai valid Ijazah/SKL serta Transkrip sebelum melanjutkan.');
                return;
            }
        }

        $pendaftar->status_pendaftaran = $status;
        if ($status == 'gagal') $pendaftar->is_locked = true;
        $pendaftar->save();

        Logger::record('UPDATE', 'Ubah Status Proses', "Status pendaftaran #{$pendaftar->id} diubah: $oldStatus -> $status");
        session()->flash('success', 'Status pendaftaran berhasil diperbarui!');
    }

    public function lulusPilihan($pilihan)
    {
        $pendaftar = $this->pendaftar;
        if ($pendaftar->status_pembayaran !== 'lunas') return;
        if ($pendaftar->nilai_ujian <= 0) return;
        if ($pendaftar->is_locked) return;

        $prodi = $pilihan == 1 ? $pendaftar->pilihan_prodi_1 : $pendaftar->pilihan_prodi_2;

        DB::transaction(function () use ($pendaftar, $prodi) {
            $pendaftar->status_pendaftaran = 'lulus';
            $pendaftar->prodi_diterima = $prodi;
            $pendaftar->is_locked = true;
            $pendaftar->save();
        });

        try {
            Mail::to($pendaftar->user->email)->send(new PmbNotification(
                $pendaftar->user,
                'Hasil Seleksi PMB Diumumkan',
                'SELAMAT! ANDA LULUS 🎉',
                "Berdasarkan hasil seleksi akademik, Anda dinyatakan secara resmi diterima di program studi $prodi.",
                'LOGIN KE DASHBOARD',
                route('login'),
                'success'
            ));
        } catch (\Exception $e) {
        }

        Logger::record('UPDATE', 'Keputusan Lulus', "Meluluskan #{$pendaftar->id} di prodi $prodi");
        session()->flash('success', "Mahasiswa secara resmi dinyatakan LULUS di prodi $prodi.");
    }

    public function lulusRekomendasi()
    {
        $pendaftar = $this->pendaftar;
        if ($pendaftar->status_pembayaran !== 'lunas') return;
        if ($pendaftar->nilai_ujian <= 0) return;
        if ($pendaftar->is_locked) return;
        if (empty($pendaftar->rekomendasi_prodi)) return;

        DB::transaction(function () use ($pendaftar) {
            $pendaftar->status_pendaftaran = 'lulus';
            $pendaftar->prodi_diterima = $pendaftar->rekomendasi_prodi;
            $pendaftar->is_locked = true;
            $pendaftar->save();
        });

        Logger::record('UPDATE', 'Keputusan Lulus Rekomendasi', "Meluluskan #{$pendaftar->id} di prodi rekomendasi {$pendaftar->prodi_diterima}");
        session()->flash('success', "Mahasiswa berhasil diluluskan di prodi Rekomendasi: {$pendaftar->prodi_diterima}");
    }

    public function unlockData()
    {
        $pendaftar = $this->pendaftar;
        $pendaftar->is_locked = false;
        $pendaftar->status_pendaftaran = 'verifikasi';
        $pendaftar->prodi_diterima = null;
        $pendaftar->save();

        Logger::record('WARNING', 'Reset Kelulusan', "Super Admin mereset status kelulusan #{$pendaftar->id}");
        session()->flash('success', 'Status pendaftar di-reset kembali ke tahap Verifikasi.');
    }

    // ==========================================
    // 5. INTEGRASI PUSH KE SIAKAD API
    // ==========================================
    public function syncToSiakad()
    {
        $pendaftar = $this->pendaftar;

        if ($pendaftar->status_pendaftaran !== 'lulus' || empty($pendaftar->prodi_diterima)) {
            session()->flash('error', 'Gagal Sync: Pendaftar belum dinyatakan lulus dan belum ada prodi yang diterima.');
            return;
        }
        if ($pendaftar->is_synced) {
            session()->flash(
                'warning',
                'Pendaftar ini sudah pernah di-sync ke SIAKAD.'
            );
            return;
        }
        // Siapkan Payload sesuai dengan API SIAKAD
        // Tahun masuk mengikuti periode pendaftaran (gelombang)
        $tahunMasuk = $pendaftar->gelombang?->tahun_akademik
            ? (int) substr($pendaftar->gelombang->tahun_akademik, 0, 4)
            : (int) date('Y', strtotime($pendaftar->created_at));

        $payload = [
            'nomor_pendaftaran' => 'PMB' . $tahunMasuk . str_pad($pendaftar->id, 4, '0', STR_PAD_LEFT),
            'nama_lengkap'      => $pendaftar->user->name,
            'nik'               => $pendaftar->nik,
            'email'             => $pendaftar->user->email,
            'nomor_hp'          => $pendaftar->nomor_hp,
            'kode_prodi'        => $pendaftar->prodi_diterima,
            'nama_prodi'        => $pendaftar->prodi_diterima,
            'kode_program'      => 'REG', // Default Reguler, sesuaikan jika ada field kelas malam
            'tahun_masuk'       => $tahunMasuk,
            'jenis_kelamin'     => $pendaftar->jenis_kelamin,

            // Core Data Identitas
            'tanggal_lahir'     => $pendaftar->tgl_lahir instanceof \DateTime ? $pendaftar->tgl_lahir->format('Y-m-d') : $pendaftar->tgl_lahir,
            'tempat_lahir'      => $pendaftar->tempat_lahir,

            // Data Tambahan (Sesuai kesepakatan)
            'agama'             => $pendaftar->agama,
            'alamat'            => $pendaftar->alamat,
            'asal_sekolah'      => $pendaftar->asal_sekolah,
            'nisn'              => $pendaftar->nisn,
            'tahun_lulus'       => $pendaftar->tahun_lulus,

            // Data Orang Tua
            'nama_ayah'         => $pendaftar->nama_ayah,
            'nik_ayah'          => $pendaftar->nik_ayah,
            'pekerjaan_ayah'    => $pendaftar->pekerjaan_ayah,
            'pendidikan_ayah'   => $pendaftar->pendidikan_ayah,

            'nama_ibu'          => $pendaftar->nama_ibu,
            'nik_ibu'           => $pendaftar->nik_ibu,
            'pekerjaan_ibu'     => $pendaftar->pekerjaan_ibu,
            'pendidikan_ibu'    => $pendaftar->pendidikan_ibu,

            'jalur_pendaftaran' => $pendaftar->jalur_pendaftaran,
        ];

        try {
            // Tembak API SIAKAD. Gunakan env() agar domain tujuan bisa diganti
            $apiUrl = config('services.siakad.url');
            $token  = config('services.siakad.token'); // API Key untuk verifikasi
            $response = Http::timeout(15)
                ->withToken($token)
                ->acceptJson()
                ->post($apiUrl, $payload);
            if ($response->successful()) {
                $pendaftar->is_synced = true;
                $pendaftar->save();

                Logger::record('API', 'Sync SIAKAD Success', "Data PMB #{$pendaftar->id} berhasil di-push ke SIAKAD.");
                session()->flash('success', 'Sinkronisasi Berhasil: Data mahasiswa telah masuk ke antrean SIAKAD!');
            } else {
                $errorMsg = $response->json('message') ?? 'Terjadi kesalahan pada respon Server SIAKAD.';
                session()->flash('error', "Gagal Sinkronisasi: " . $errorMsg);
            }
        } catch (\Exception $e) {
            session()->flash('error', "Koneksi ke API SIAKAD Gagal / Time Out: " . $e->getMessage());
        }
    }
    public function getFileType($path)
    {
        if (empty($path)) return 'unknown';
        $ext = strtolower(pathinfo($path, PATHINFO_EXTENSION));
        if (in_array($ext, ['jpg', 'jpeg', 'png', 'webp'])) return 'image';
        if ($ext === 'pdf') return 'pdf';
        return 'unknown';
    }

    public function render()
    {
        return view('livewire.admin.pendaftar-detail', [
            'pendaftar' => $this->pendaftar,
            'prodiList' => StudyProgram::allList()
        ]);
    }
}
