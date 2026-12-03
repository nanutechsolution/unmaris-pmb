<?php

namespace App\Livewire;

use Livewire\Component;
use Livewire\WithFileUploads;
use App\Models\Pendaftar;
use App\Models\Gelombang;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\Log; // Tambahkan Log untuk merekam error
use App\Mail\PmbNotification;
use App\Models\ReferralReward;
use App\Models\ReferralScheme;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Exception;
use Livewire\Attributes\Url;
use Livewire\Attributes\Layout;

#[Layout('layouts.camaba')]
class PendaftaranWizard extends Component
{
    use WithFileUploads;

    #[Url(keep: true)]
    public $currentStep = 1;

    public $totalSteps = 5;

    /**
     * Persetujuan akhir CAMABA sebelum data dikirim.
     */
    public $agreed = false;

    // STEP 1: Biodata
    public $jalur_pendaftaran = 'reguler';
    public $scholarship_id;
    public $sumber_informasi;
    public $nama_referensi;
    public $nomor_hp_referensi;

    // Periode PMB (gelombang) tempat pendaftaran ini dibuat
    public $gelombang_id;

    public $nisn, $nik, $tempat_lahir, $tgl_lahir, $jenis_kelamin, $alamat, $agama, $nomor_hp;

    // Komponen tanggal lahir terpisah (tanggal / bulan / tahun).
    // Nilai akhir tetap disimpan pada $tgl_lahir (format Y-m-d).
    public $tanggal_lahir, $bulan_lahir, $tahun_lahir;

    // STEP 2: Akademik
    public $asal_sekolah, $tahun_lulus;
    public $pilihan_prodi_1, $pilihan_prodi_2;

    // STEP 3: Berkas & Ortu
    public $nama_ayah, $nik_ayah, $status_ayah = 'Hidup', $pendidikan_ayah, $pekerjaan_ayah;
    public $nama_ibu, $nik_ibu, $status_ibu = 'Hidup', $pendidikan_ibu, $pekerjaan_ibu;

    // Logika Dokumen Baru
    public $jenis_dokumen = 'ijazah';

    // File Uploads
    public $foto, $ijazah, $transkrip, $file_ktp, $file_akta, $file_beasiswa;

    // Path Existing
    public $existingFotoPath;
    public $existingIjazahPath;
    public $existingTranskripPath;
    public $existingKtpPath;
    public $existingAktaPath;
    public $existingFileBeasiswaPath;

    // Flag Mode Revisi
    public $isRevision = false;

    // Dokumen yang sudah Valid dan tidak boleh diubah lagi
    public $lockedDocs = [];

    public function getWarnaLatarProperty()
    {
        return 'BIRU';
    }

    public function mount()
    {
        $pendaftar = Auth::user()->pendaftar;

        if ($pendaftar) {
            if (!in_array($pendaftar->status_pendaftaran, ['draft', 'perbaikan'])) {
                session()->flash('message', 'Formulir sudah dikirim dan sedang diproses.');
                return redirect()->route('camaba.dashboard');
            }

            if ($pendaftar->status_pendaftaran === 'perbaikan') {
                $this->isRevision = true;
                session()->flash('warning', 'Anda dalam mode perbaikan. Silakan perbaiki data/dokumen yang ditolak.');
            }

            $this->fill($pendaftar->toArray());

            if (empty($this->nomor_hp)) {
                $this->nomor_hp = Auth::user()->nomor_hp;
            }

            // Fallback status default
            $this->status_ayah = $pendaftar->status_ayah ?? 'Hidup';
            $this->status_ibu = $pendaftar->status_ibu ?? 'Hidup';

            $this->existingFotoPath = $pendaftar->foto_path;
            $this->existingIjazahPath = $pendaftar->ijazah_path;
            $this->existingTranskripPath = $pendaftar->transkrip_path;
            $this->existingKtpPath = $pendaftar->ktp_path;
            $this->existingAktaPath = $pendaftar->akta_path;
            $this->existingFileBeasiswaPath = $pendaftar->file_beasiswa;

            // Kunci dokumen yang sudah divalidasi admin. Perubahan hanya
            // diizinkan untuk dokumen berstatus belum unggah atau ditolak.
            $docStatus = $pendaftar->doc_status ?? [];
            $this->lockedDocs = [];

            foreach (['foto', 'ktp', 'akta', 'ijazah', 'transkrip', 'beasiswa'] as $docKey) {
                if (in_array($docStatus[$docKey]['status'] ?? null, ['approved', 'verified'], true)) {
                    $this->lockedDocs[$docKey] = true;
                }
            }

            $this->jenis_dokumen = $pendaftar->jenis_dokumen ?? 'ijazah';

            // Normalisasi ke Y-m-d (hindari pergeseran zona waktu dari
            // serialisasi toArray) lalu pecah menjadi tiga pilihan.
            if ($pendaftar->tgl_lahir) {
                $this->tgl_lahir = $pendaftar->tgl_lahir->format('Y-m-d');
            }

            $this->splitTanggalLahir();

            // FITUR SMART RESUME: Cek user sudah sampai tahap mana saat refresh
            if (!empty($pendaftar->nama_ayah) && $pendaftar->nama_ayah !== '-') {
                $this->currentStep = 4;
            } elseif (!empty($pendaftar->asal_sekolah) && $pendaftar->asal_sekolah !== '-') {
                $this->currentStep = 3;
            } elseif (!empty($pendaftar->tempat_lahir)) {
                $this->currentStep = 2;
            } else {
                $this->currentStep = 1;
            }
        } else {
            $this->nomor_hp = Auth::user()->nomor_hp;
            $this->currentStep = 1;
        }

        // Kunci periode pendaftaran: pakai periode milik draft yang ada,
        // atau periode aktif saat ini (fallback: periode terbaru).
        if (empty($this->gelombang_id)) {
            $this->gelombang_id = $this->resolveGelombangId();
        }
    }

    /**
     * Resolve the admission period (gelombang) for this registration.
     *
     * The open period wins; only when nothing is open today do we fall back
     * to the nearest published upcoming period, then to the newest row.
     */
    protected function resolveGelombangId(): ?int
    {
        $today = now()->toDateString();

        $id = Gelombang::query()
            ->where('is_active', true)
            ->whereDate('tgl_mulai', '<=', $today)
            ->whereDate('tgl_selesai', '>=', $today)
            ->orderByDesc('tgl_mulai')
            ->value('id');

        if (!$id) {
            $id = Gelombang::query()
                ->where('is_active', true)
                ->whereDate('tgl_mulai', '>', $today)
                ->orderBy('tgl_mulai')
                ->value('id');
        }

        if (!$id) {
            $id = Gelombang::query()->orderByDesc('tgl_mulai')->value('id');
        }

        return $id ? (int) $id : null;
    }

    /**
     * Period link to persist.
     *
     * Uses the link already stored for this applicant (never client input);
     * a new registration is linked to the active (or newest) period.
     */
    protected function gelombangIdForPersist(): ?int
    {
        $existing = Pendaftar::query()
            ->where('user_id', Auth::id())
            ->value('gelombang_id');

        return $existing ? (int) $existing : $this->resolveGelombangId();
    }

    /**
     * Normalisasi NIK/NISN: hanya angka.
     */
    protected function normalizeNik($value): string
    {
        return preg_replace('/[^0-9]/', '', (string) $value);
    }

    /**
     * Normalisasi nomor HP Indonesia ke format 08xxxxxxxxxx.
     *
     * Menerima 08..., 628..., +62 8..., atau 8... agar data CAMABA konsisten
     * dengan halaman register dan mudah dihubungi lewat WhatsApp.
     */
    protected function normalizePhone($value): string
    {
        $digits = preg_replace('/[^0-9]/', '', (string) $value);

        if (str_starts_with($digits, '62')) {
            $digits = '0' . substr($digits, 2);
        } elseif (str_starts_with($digits, '8') && strlen($digits) >= 9 && strlen($digits) <= 13) {
            $digits = '0' . $digits;
        }

        return $digits;
    }

    /**
     * Bersihkan seluruh input kontak sebelum validasi/disimpan.
     */
    protected function normalizeContactFields(): void
    {
        $this->nik = $this->normalizeNik($this->nik);
        $this->nomor_hp = $this->normalizePhone($this->nomor_hp);
        $this->nik_ayah = $this->normalizeNik($this->nik_ayah);
        $this->nik_ibu = $this->normalizeNik($this->nik_ibu);

        $nisn = $this->normalizeNik($this->nisn);
        $this->nisn = $nisn !== '' ? $nisn : null;

        $referralPhone = $this->normalizePhone($this->nomor_hp_referensi);
        $this->nomor_hp_referensi = $referralPhone !== '' ? $referralPhone : null;
    }

    /**
     * Aturan validasi Langkah 1 (Biodata).
     */
    protected function step1Rules(): array
    {
        $rules = [
            'jalur_pendaftaran' => 'required',
            'nisn' => ['nullable', 'numeric', Rule::unique('pendaftars', 'nisn')->ignore(Auth::id(), 'user_id')],
            'nik' => ['required', 'numeric', 'digits:16', Rule::unique('pendaftars', 'nik')->ignore(Auth::id(), 'user_id')],
            'nomor_hp' => 'required|numeric|digits_between:10,15',
            'tempat_lahir' => 'required|string',
            'tgl_lahir' => 'required|date|before_or_equal:-15 years|before_or_equal:today',
            'jenis_kelamin' => 'required|in:L,P',
            'agama' => 'required',
            'alamat' => 'required|string|min:5',
            'sumber_informasi' => 'required',
            'nama_referensi' => 'nullable|string|max:100',
            'nomor_hp_referensi' => 'nullable|numeric|digits_between:10,15',
        ];

        if (in_array($this->sumber_informasi, ['mahasiswa', 'alumni', 'dosen', 'kerabat'])) {
            $rules['nama_referensi'] = 'required|string|min:3';
            $rules['nomor_hp_referensi'] = 'required|numeric|digits_between:10,15';
        }

        if ($this->jalur_pendaftaran === 'beasiswa') {
            $rules['scholarship_id'] = 'required|exists:scholarships,id';
        }

        return $rules;
    }

    /**
     * Pesan validasi Langkah 1.
     */
    protected function step1Messages(): array
    {
        return [
            'jalur_pendaftaran.required' => 'Mohon pilih jalur pendaftaran Anda.',
            'nisn.numeric' => 'NISN hanya boleh berisi angka.',
            'nisn.unique' => 'NISN ini sudah dipakai mendaftar oleh orang lain.',
            'nik.required' => 'Nomor KTP (NIK) wajib diisi.',
            'nik.numeric' => 'Nomor KTP (NIK) hanya boleh berisi angka.',
            'nik.digits' => 'Nomor KTP (NIK) harus berjumlah tepat 16 angka.',
            'nik.unique' => 'Nomor KTP (NIK) ini sudah dipakai mendaftar.',
            'nomor_hp.required' => 'Nomor HP / WA wajib diisi agar kami bisa menghubungi Anda.',
            'nomor_hp.numeric' => 'Nomor HP / WA hanya boleh berisi angka.',
            'nomor_hp.digits_between' => 'Nomor HP / WA tidak valid (harus 10-15 angka).',
            'tempat_lahir.required' => 'Tempat lahir sesuai ijazah wajib diisi.',
            'tgl_lahir.required' => 'Tanggal lahir wajib diisi.',
            'tgl_lahir.before_or_equal' => 'Calon mahasiswa harus berusia minimal 15 tahun.',
            'jenis_kelamin.required' => 'Mohon pilih jenis kelamin Anda.',
            'agama.required' => 'Mohon pilih agama Anda.',
            'alamat.required' => 'Alamat lengkap wajib diisi.',
            'alamat.min' => 'Alamat terlalu singkat, mohon tulis lebih detail.',
            'sumber_informasi.required' => 'Mohon beritahu kami dari mana Anda mengetahui kampus ini.',
            'nama_referensi.required' => 'Nama pemberi rekomendasi wajib diisi.',
            'nama_referensi.min' => 'Nama pemberi rekomendasi terlalu singkat.',
            'nomor_hp_referensi.required' => 'Nomor WA pemberi rekomendasi wajib diisi.',
            'nomor_hp_referensi.numeric' => 'Nomor WA pemberi rekomendasi hanya boleh berisi angka.',
            'nomor_hp_referensi.digits_between' => 'Nomor WA pemberi rekomendasi tidak valid (harus 10-15 angka).',
            'scholarship_id.required' => 'Mohon pilih jenis beasiswa yang ingin Anda lamar.',
        ];
    }

    /**
     * Aturan validasi Langkah 2 (Akademik).
     */
    protected function step2Rules(): array
    {
        return [
            'asal_sekolah' => 'required|string|min:5',
            'tahun_lulus' => 'required|numeric|digits:4|min:2000|max:' . (date('Y') + 1),
            'pilihan_prodi_1' => 'required',
            'pilihan_prodi_2' => 'required|different:pilihan_prodi_1',
        ];
    }

    /**
     * Pesan validasi Langkah 2.
     */
    protected function step2Messages(): array
    {
        return [
            'asal_sekolah.required' => 'Nama sekolah asal wajib diisi.',
            'asal_sekolah.min' => 'Nama sekolah terlalu pendek. Ketik nama lengkap sekolah.',
            'tahun_lulus.required' => 'Tahun lulus wajib diisi.',
            'tahun_lulus.numeric' => 'Tahun lulus hanya boleh berupa angka.',
            'tahun_lulus.digits' => 'Tahun lulus harus berupa 4 angka (contoh: 2024).',
            'tahun_lulus.min' => 'Tahun lulus yang Anda masukkan terlalu lama.',
            'tahun_lulus.max' => 'Tahun lulus tidak boleh melebihi tahun depan.',
            'pilihan_prodi_1.required' => 'Silakan pilih Program Studi utama Anda.',
            'pilihan_prodi_2.required' => 'Silakan pilih Program Studi alternatif (pilihan 2).',
            'pilihan_prodi_2.different' => 'Pilihan ke-2 tidak boleh sama dengan Pilihan Utama.',
        ];
    }

    /**
     * Aturan validasi Langkah 3 (Orang Tua).
     */
    protected function step3Rules(): array
    {
        $rules = [
            'nama_ayah' => 'required|string|min:2',
            'status_ayah' => 'required|in:Hidup,Meninggal',
            'nama_ibu' => 'required|string|min:2',
            'status_ibu' => 'required|in:Hidup,Meninggal',
        ];

        if ($this->status_ayah === 'Hidup') {
            $rules['nik_ayah'] = 'required|digits:16';
            $rules['pendidikan_ayah'] = 'required|string';
            $rules['pekerjaan_ayah'] = 'required|string';
        }

        if ($this->status_ibu === 'Hidup') {
            $rules['nik_ibu'] = 'required|digits:16';
            $rules['pendidikan_ibu'] = 'required|string';
            $rules['pekerjaan_ibu'] = 'required|string';
        }

        return $rules;
    }

    /**
     * Pesan validasi Langkah 3.
     */
    protected function step3Messages(): array
    {
        return [
            'nama_ayah.required' => 'Nama ayah wajib diisi.',
            'nama_ayah.min' => 'Nama ayah terlalu singkat.',
            'status_ayah.required' => 'Silakan pilih status ayah saat ini.',
            'nik_ayah.required' => 'NIK KTP ayah wajib diisi.',
            'nik_ayah.digits' => 'NIK KTP ayah harus berjumlah tepat 16 angka.',
            'pendidikan_ayah.required' => 'Pendidikan terakhir ayah wajib dipilih.',
            'pekerjaan_ayah.required' => 'Pekerjaan utama ayah wajib diisi.',

            'nama_ibu.required' => 'Nama ibu kandung wajib diisi.',
            'nama_ibu.min' => 'Nama ibu terlalu singkat.',
            'status_ibu.required' => 'Silakan pilih status ibu saat ini.',
            'nik_ibu.required' => 'NIK KTP ibu wajib diisi.',
            'nik_ibu.digits' => 'NIK KTP ibu harus berjumlah tepat 16 angka.',
            'pendidikan_ibu.required' => 'Pendidikan terakhir ibu wajib dipilih.',
            'pekerjaan_ibu.required' => 'Pekerjaan utama ibu wajib diisi.',
        ];
    }

    /**
     * Aturan validasi dokumen Langkah 4.
     */
    protected function documentRules(): array
    {
        $rules = [
            'jenis_dokumen' => 'required|in:ijazah,skl',
        ];

        if (!$this->existingFotoPath) {
            $rules['foto'] = 'required|mimes:jpg,jpeg,png|max:5120';
        }
        if (!$this->existingKtpPath) {
            $rules['file_ktp'] = 'required|mimes:pdf,jpg,jpeg,png|max:5120';
        }
        if ($this->file_akta) {
            $rules['file_akta'] = 'mimes:pdf,jpg,jpeg,png|max:5120';
        }
        if (!$this->existingIjazahPath) {
            $rules['ijazah'] = 'required|mimes:pdf,jpg,jpeg,png|max:5120';
        }
        if ($this->jenis_dokumen === 'ijazah' && !$this->existingTranskripPath) {
            $rules['transkrip'] = 'required|mimes:pdf,jpg,jpeg,png|max:5120';
        }
        if ($this->jalur_pendaftaran === 'beasiswa' && !$this->existingFileBeasiswaPath) {
            $rules['file_beasiswa'] = 'required|mimes:pdf,jpg,png|max:5120';
        }

        return $rules;
    }

    /**
     * Pesan validasi dokumen Langkah 4.
     */
    protected function documentMessages(): array
    {
        return [
            'jenis_dokumen.required' => 'Tentukan jenis dokumen kelulusan yang Anda gunakan.',
            'foto.required' => 'Pas foto resmi wajib diunggah.',
            'foto.mimes' => 'Format foto harus berupa JPG atau PNG.',
            'foto.max' => 'Ukuran foto maksimal adalah 5 MB.',

            'file_ktp.required' => 'Scan KTP/KK wajib diunggah.',
            'file_ktp.mimes' => 'File KTP/KK harus berformat PDF, JPG, atau PNG.',
            'file_ktp.max' => 'Ukuran file KTP/KK maksimal 5 MB.',

            'file_akta.mimes' => 'File Akta Kelahiran harus berformat PDF, JPG, atau PNG.',
            'file_akta.max' => 'Ukuran Akta Kelahiran maksimal 5 MB.',

            'ijazah.required' => 'Scan dokumen Ijazah / SKL wajib diunggah.',
            'ijazah.mimes' => 'File Ijazah / SKL harus berformat PDF, JPG, atau PNG.',
            'ijazah.max' => 'Ukuran file Ijazah / SKL maksimal 5 MB.',

            'transkrip.required' => 'Scan nilai (Transkrip/Belakang Ijazah) wajib diunggah.',
            'transkrip.mimes' => 'File nilai harus berformat PDF, JPG, atau PNG.',
            'transkrip.max' => 'Ukuran file nilai maksimal 5 MB.',

            'file_beasiswa.required' => 'Dokumen pendukung beasiswa wajib diunggah.',
            'file_beasiswa.mimes' => 'Dokumen beasiswa harus berformat PDF, JPG, atau PNG.',
            'file_beasiswa.max' => 'Ukuran dokumen beasiswa maksimal 5 MB.',
        ];
    }

    /**
     * Tentukan langkah pertama yang memiliki error.
     */
    protected function stepForErrors(array $errors): int
    {
        $step1 = ['jalur_pendaftaran', 'nisn', 'nik', 'nomor_hp', 'tempat_lahir', 'tgl_lahir', 'jenis_kelamin', 'agama', 'alamat', 'sumber_informasi', 'nama_referensi', 'nomor_hp_referensi', 'scholarship_id'];
        $step2 = ['asal_sekolah', 'tahun_lulus', 'pilihan_prodi_1', 'pilihan_prodi_2'];
        $step4 = ['jenis_dokumen', 'foto', 'file_ktp', 'file_akta', 'ijazah', 'transkrip', 'file_beasiswa'];

        foreach (array_keys($errors) as $field) {
            if (in_array($field, $step1, true)) {
                return 1;
            }
            if (in_array($field, $step2, true)) {
                return 2;
            }
            if (in_array($field, $step4, true)) {
                return 4;
            }
        }

        return 3;
    }

    public function updatedJalurPendaftaran($value)
    {
        if ($value !== 'reguler') {
            $this->resetErrorBag('nisn');
        }
        if ($value !== 'beasiswa') {
            $this->scholarship_id = null;
        }
    }

    public function updatedJenisDokumen($value)
    {
        if ($value == 'skl') {
            $this->transkrip = null;
            $this->resetErrorBag('transkrip');
        }
    }

    public function updatedTanggalLahir()
    {
        $this->syncTanggalLahir();
    }

    public function updatedBulanLahir()
    {
        $this->syncTanggalLahir();
    }

    public function updatedTahunLahir()
    {
        $this->syncTanggalLahir();
    }

    /**
     * Gabungkan tanggal/bulan/tahun menjadi $tgl_lahir.
     */
    protected function syncTanggalLahir(): void
    {
        $tanggal = (int) $this->tanggal_lahir;
        $bulan = (int) $this->bulan_lahir;
        $tahun = (int) $this->tahun_lahir;

        if ($tanggal <= 0 || $bulan <= 0 || $tahun <= 0) {
            $this->tgl_lahir = null;
            $this->resetErrorBag('tgl_lahir');

            return;
        }

        if (! checkdate($bulan, $tanggal, $tahun)) {
            $this->tgl_lahir = null;
            $this->addError('tgl_lahir', 'Tanggal lahir tidak valid. Periksa kembali tanggal, bulan, dan tahun.');

            return;
        }

        $this->tgl_lahir = sprintf('%04d-%02d-%02d', $tahun, $bulan, $tanggal);
        $this->resetErrorBag('tgl_lahir');
    }

    /**
     * Pisahkan $tgl_lahir (Y-m-d) menjadi tiga pilihan saat form dibuka.
     */
    protected function splitTanggalLahir(): void
    {
        if (empty($this->tgl_lahir)) {
            return;
        }

        try {
            $tanggal = \Illuminate\Support\Carbon::parse($this->tgl_lahir);
        } catch (\Throwable $e) {
            return;
        }

        $this->tanggal_lahir = (string) $tanggal->day;
        $this->bulan_lahir = (string) $tanggal->month;
        $this->tahun_lahir = (string) $tanggal->year;
    }

    public function updatedStatusAyah($value)
    {
        if ($value === 'Meninggal') {
            $this->reset(['nik_ayah', 'pendidikan_ayah', 'pekerjaan_ayah']);
            $this->resetErrorBag(['nik_ayah', 'pendidikan_ayah', 'pekerjaan_ayah']);
        }
    }

    public function updatedStatusIbu($value)
    {
        if ($value === 'Meninggal') {
            $this->reset(['nik_ibu', 'pendidikan_ibu', 'pekerjaan_ibu']);
            $this->resetErrorBag(['nik_ibu', 'pendidikan_ibu', 'pekerjaan_ibu']);
        }
    }

    public function updatedPilihanProdi1($value)
    {
        // Jika prodi pilihan 2 sama dengan pilihan 1 yang baru, kosongkan
        // agar CAMABA tidak melihat dropdown kosong tanpa penjelasan.
        if ($this->pilihan_prodi_2 === $value) {
            $this->pilihan_prodi_2 = null;
            $this->resetErrorBag('pilihan_prodi_2');
        }
    }

    public function validateStep1()
    {
        $this->normalizeContactFields();

        $this->validate($this->step1Rules(), $this->step1Messages());

        $this->saveDraft();
        $this->currentStep = 2;
    }

    public function validateStep2()
    {
        $this->validate($this->step2Rules(), $this->step2Messages());

        $this->saveDraft();
        $this->currentStep = 3;
    }

    public function validateStep3()
    {
        $this->normalizeContactFields();

        $this->validate($this->step3Rules(), $this->step3Messages());

        $this->saveDraft();
        $this->currentStep = 4;
    }

    /**
     * Validasi berkas lalu masuk ke halaman review (Langkah 5).
     */
    public function validateStep4()
    {
        $this->normalizeContactFields();

        $this->validate($this->documentRules(), $this->documentMessages());

        $this->saveDraft();
        $this->currentStep = 5;
    }

    public function submit()
    {
        $this->normalizeContactFields();

        // Jangan izinkan penimpaan dokumen yang sudah Valid, meskipun ada
        // file baru yang dikirim lewat request.
        $lockedProperties = [
            'foto' => 'foto',
            'ktp' => 'file_ktp',
            'akta' => 'file_akta',
            'ijazah' => 'ijazah',
            'transkrip' => 'transkrip',
            'beasiswa' => 'file_beasiswa',
        ];

        foreach (array_keys($this->lockedDocs) as $docKey) {
            if (isset($lockedProperties[$docKey])) {
                $this->{$lockedProperties[$docKey]} = null;
            }
        }

        // Validasi ulang seluruh data inti. Ini mencegah data tidak lengkap
        // terkirim jika pengguna membuka Langkah 5 lewat URL/refresh.
        try {
            $this->validate($this->step1Rules(), $this->step1Messages());
            $this->validate($this->step2Rules(), $this->step2Messages());
            $this->validate($this->step3Rules(), $this->step3Messages());
        } catch (ValidationException $e) {
            $this->currentStep = $this->stepForErrors($e->errors());
            throw $e;
        }

        if (! $this->agreed) {
            $this->currentStep = 5;
            $this->addError('agreed', 'Centang pernyataan bahwa data yang Anda isi sudah benar sebelum mengirim.');
            return;
        }

        try {
            $this->validate($this->documentRules(), $this->documentMessages());
        } catch (ValidationException $e) {
            $this->currentStep = 4;
            throw $e;
        }

        DB::beginTransaction();
        try {
            $userId = Auth::id();
            $user = Auth::user();

            // Secure file upload: generate randomized filenames
            $uploadDir = 'uploads/pendaftar';
            $fotoName = $this->foto ? Str::uuid() . '.' . $this->foto->getClientOriginalExtension() : $this->existingFotoPath;
            $ktpName = $this->file_ktp ? Str::uuid() . '.' . $this->file_ktp->getClientOriginalExtension() : $this->existingKtpPath;
            $aktaName = $this->file_akta ? Str::uuid() . '.' . $this->file_akta->getClientOriginalExtension() : $this->existingAktaPath;
            $ijazahName = $this->ijazah ? Str::uuid() . '.' . $this->ijazah->getClientOriginalExtension() : $this->existingIjazahPath;
            $transkripName = $this->transkrip ? Str::uuid() . '.' . $this->transkrip->getClientOriginalExtension() : $this->existingTranskripPath;
            $beasiswaName = $this->file_beasiswa && $this->jalur_pendaftaran == 'beasiswa' ? Str::uuid() . '.' . $this->file_beasiswa->getClientOriginalExtension() : $this->existingFileBeasiswaPath;

            $paths = [
                'foto_path' => $fotoName,
                'ktp_path' => $ktpName,
                'akta_path' => $aktaName,
                'ijazah_path' => $ijazahName,
                'transkrip_path' => $transkripName,
                'file_beasiswa' => $beasiswaName,
            ];

            if ($this->foto) $paths['foto_path'] = $this->foto->storeAs('uploads/pendaftar', $fotoName, 'public');
            if ($this->file_ktp) $paths['ktp_path'] = $this->file_ktp->storeAs('uploads/pendaftar', $ktpName, 'public');
            if ($this->file_akta) $paths['akta_path'] = $this->file_akta->storeAs('uploads/pendaftar', $aktaName, 'public');
            if ($this->ijazah) $paths['ijazah_path'] = $this->ijazah->storeAs('uploads/pendaftar', $ijazahName, 'public');
            if ($this->transkrip) $paths['transkrip_path'] = $this->transkrip->storeAs('uploads/pendaftar', $transkripName, 'public');
            if ($this->file_beasiswa && $this->jalur_pendaftaran == 'beasiswa') {
                $paths['file_beasiswa'] = $this->file_beasiswa->storeAs('uploads/pendaftar', $beasiswaName, 'public');
            }

            $pendaftar = Pendaftar::updateOrCreate(
                ['user_id' => $userId],
                array_merge([
                    'gelombang_id' => $this->gelombangIdForPersist(),
                    'jalur_pendaftaran' => $this->jalur_pendaftaran,
                    'scholarship_id' => ($this->jalur_pendaftaran == 'beasiswa') ? $this->scholarship_id : null,
                    'sumber_informasi' => $this->sumber_informasi,
                    'nama_referensi' => $this->nama_referensi ?: null,
                    'nomor_hp_referensi' => $this->nomor_hp_referensi ?: null,
                    'nisn' => $this->nisn ?: null,
                    'nik' => $this->nik,
                    'tempat_lahir' => $this->tempat_lahir,
                    'tgl_lahir' => $this->tgl_lahir,
                    'jenis_kelamin' => $this->jenis_kelamin,
                    'alamat' => $this->alamat,
                    'agama' => $this->agama,
                    'nomor_hp' => $this->nomor_hp,
                    'asal_sekolah' => $this->asal_sekolah,
                    'tahun_lulus' => $this->tahun_lulus,
                    'pilihan_prodi_1' => $this->pilihan_prodi_1,
                    'pilihan_prodi_2' => $this->pilihan_prodi_2,

                    'nama_ayah' => $this->nama_ayah,
                    'nik_ayah' => $this->status_ayah === 'Hidup' ? $this->nik_ayah : null,
                    'status_ayah' => $this->status_ayah,
                    'pendidikan_ayah' => $this->status_ayah === 'Hidup' ? $this->pendidikan_ayah : null,
                    'pekerjaan_ayah' => $this->status_ayah === 'Hidup' ? $this->pekerjaan_ayah : null,

                    'nama_ibu' => $this->nama_ibu,
                    'nik_ibu' => $this->status_ibu === 'Hidup' ? $this->nik_ibu : null,
                    'status_ibu' => $this->status_ibu,
                    'pendidikan_ibu' => $this->status_ibu === 'Hidup' ? $this->pendidikan_ibu : null,
                    'pekerjaan_ibu' => $this->status_ibu === 'Hidup' ? $this->pekerjaan_ibu : null,

                    'jenis_dokumen' => $this->jenis_dokumen,
                ], $paths)
            );

            // status_pendaftaran ada di $guarded, jadi mass assignment di atas
            // tidak mengubahnya. Set eksplisit agar pendaftaran benar-benar
            // masuk ke antrean verifikasi admin.
            $pendaftar->status_pendaftaran = 'submit';
            $pendaftar->save();

            if ($user->nomor_hp !== $this->nomor_hp) {
                $user->update(['nomor_hp' => $this->nomor_hp]);
            }

            if ($this->nama_referensi && $this->nomor_hp_referensi) {
                $scheme = ReferralScheme::where('is_active', 1)
                    ->where('jalur', $this->jalur_pendaftaran)
                    ->whereDate('start_date', '<=', now())
                    ->where(function ($q) {
                        $q->whereNull('end_date')->orWhere('end_date', '>=', now());
                    })
                    ->first();

                if ($scheme) {
                    ReferralReward::updateOrCreate(
                        ['pendaftar_id' => $pendaftar->id, 'referral_scheme_id' => $scheme->id],
                        ['reward_amount' => $scheme->reward_amount, 'status' => 'eligible']
                    );
                }
            }
            DB::commit();

            try {
                Mail::to($user->email)->send(new PmbNotification(
                    $user,
                    $this->isRevision ? 'Perbaikan Data Dikirim' : 'Pendaftaran Berhasil Dikirim',
                    $this->isRevision ? 'REVISI DITERIMA' : 'Terima Kasih Telah Mendaftar!',
                    'Data formulir Anda telah kami terima. Silakan tunggu verifikasi admin.',
                    'CEK STATUS',
                    route('camaba.dashboard'),
                    'info'
                ));
            } catch (Exception $mailError) {
                Log::error('Gagal mengirim email PMB: ' . $mailError->getMessage());
            }

            session()->flash('message', 'Pendaftaran berhasil dikirim!');
            return redirect()->route('camaba.dashboard');
        } catch (Exception $e) {
            DB::rollBack();
            Log::error('Gagal Submit Form PMB: ' . $e->getMessage(), ['user_id' => Auth::id()]);
            $this->currentStep = 5;
            $this->addError('submit', 'Maaf, pendaftaran belum bisa dikirim karena kendala teknis. Data Anda masih tersimpan. Silakan coba lagi beberapa saat lagi.');
            $this->dispatch('validation-error');
        }
    }

    public function saveDraft()
    {
        $this->normalizeContactFields();

        try {
            $pendaftar = Auth::user()->pendaftar;
            $statusToSave = ($pendaftar && $pendaftar->status_pendaftaran == 'perbaikan') ? 'perbaikan' : 'draft';

            Pendaftar::updateOrCreate(
                ['user_id' => Auth::id()],
                [
                    'gelombang_id' => $this->gelombangIdForPersist(),
                    'sumber_informasi' => $this->sumber_informasi ?: null,
                    'nama_referensi' => $this->nama_referensi ?: null,
                    'nomor_hp_referensi' => $this->nomor_hp_referensi ?: null,
                    'jalur_pendaftaran' => $this->jalur_pendaftaran,
                    'scholarship_id' => ($this->jalur_pendaftaran == 'beasiswa' && $this->scholarship_id) ? $this->scholarship_id : null,

                    'nisn' => $this->nisn ?: null,
                    'nik' => $this->nik ?: null,
                    'tempat_lahir' => $this->tempat_lahir,
                    'tgl_lahir' => $this->tgl_lahir ?: null,
                    'jenis_kelamin' => $this->jenis_kelamin ?: null,
                    'alamat' => $this->alamat,
                    'agama' => $this->agama ?: null,
                    'nomor_hp' => $this->nomor_hp,
                    'asal_sekolah' => $this->asal_sekolah ?? '-',
                    'tahun_lulus' => $this->tahun_lulus ?? date('Y'),
                    'pilihan_prodi_1' => $this->pilihan_prodi_1 ?? '-',
                    'pilihan_prodi_2' => $this->pilihan_prodi_2 ?: null,

                    'nama_ayah' => $this->nama_ayah ?? '-',
                    'nik_ayah' => $this->status_ayah === 'Hidup' ? ($this->nik_ayah ?: null) : null,
                    'status_ayah' => $this->status_ayah,
                    'pendidikan_ayah' => $this->status_ayah === 'Hidup' ? ($this->pendidikan_ayah ?: null) : null,
                    'pekerjaan_ayah' => $this->status_ayah === 'Hidup' ? ($this->pekerjaan_ayah ?: null) : null,

                    'nama_ibu' => $this->nama_ibu ?? '-',
                    'nik_ibu' => $this->status_ibu === 'Hidup' ? ($this->nik_ibu ?: null) : null,
                    'status_ibu' => $this->status_ibu,
                    'pendidikan_ibu' => $this->status_ibu === 'Hidup' ? ($this->pendidikan_ibu ?: null) : null,
                    'pekerjaan_ibu' => $this->status_ibu === 'Hidup' ? ($this->pekerjaan_ibu ?: null) : null,

                    'jenis_dokumen' => $this->jenis_dokumen,
                    'status_pendaftaran' => $statusToSave,
                ]
            );
        } catch (Exception $e) {
            // Log error agar tidak silent (diam-diam gagal)
            Log::error('Draft PMB Gagal Disimpan: ' . $e->getMessage() . ' di baris ' . $e->getLine());
        }
    }

    public function back($step)
    {
        $this->currentStep = $step;
    }

    /// ====================================================
// 🛡️ FILE UPLOAD SECURITY
// ====================================================

// Virus scanning integration point
// TODO: Integrate ClamAV or third-party antivirus SDK
// - Scan file content before finalizing upload
// - Return SCAN_PASS, SCAN_FAIL, or SCAN_ERROR
// - On SCAN_FAIL: move to quarantine, notify admin, reject upload
// - On SCAN_ERROR: retry, log, and reject to prevent unknown files

// Quarantine workflow
// - Quarantine directory: storage/app/quarantine/pendaftar/
// - Files pending scan have 'pending' status
// - Files that pass scan are moved to final location
// - Files that fail scan are renamed with '.quarantine' suffix
// - Admin can review quarantined files via admin panel

// Secure filename generation
// - Uses Str::uuid() to prevent path traversal/filename attacks
// - Preserves original extension for MIME type compatibility
// - Stores in: storage/app/public/uploads/pendaftar/

/**
 * Menentukan status scan file
 *
 * @return string 'pass' | 'fail' | 'error'
 */
protected function scanFileSecurity($file)
{
    // TODO: Implement virus scanning
    // Contoh integrasi ClamAV:
    // $result = ClamAV::scan($file->path());
    // return $result === 'OK' ? 'pass' : 'fail';

    // Untuk saat ini: return 'pass' sebagai fallback
    // Peringatan: Produksi harus Mengimplementasikan scanning nyata
    return 'pass';
}

/**
 * Memindahkan file ke quarantine jika perlu
 *
 * @param \Illuminate\Http\UploadedFile $file
 * @return string Path ke file quarantine atau false jika tidak perlu
 */
protected function quarantineFile($file)
{
    // TODO: Implement quarantine logic
    // - Move file ke direktori quarantine
    // - Tambahkan ekstensi .quarantine
    // - Return path ke file quarantine
    return false;
}

public function render()
    {
        $gelombangAktif = Gelombang::aktifSaatIni();

        $pendaftar = Auth::user()->pendaftar;
        $sudahPunyaData = $pendaftar && $pendaftar->created_at;

        if (!$gelombangAktif && !$sudahPunyaData) {
            return view('livewire.pendaftaran-tutup');
        }

        return view('livewire.pendaftaran-wizard', [
            'gelombangAktif' => $gelombangAktif,
        ]);
    }
}
