<div class="max-w-4xl mx-auto py-6 md:py-10 font-sans px-4 md:px-0" x-data="{ showConfirmModal: false }"
    @validation-error.window="showConfirmModal = false"
    @keydown.escape.window="showConfirmModal = false">

    <!-- DEV TOOL: AUTO FILL BUTTON (Hanya muncul di environment local) -->
    @if (app()->environment('local'))
    <button type="button" title="Klik untuk isi data dummy otomatis"
        class="fixed bottom-4 left-4 z-50 inline-flex min-h-[44px] items-center gap-2 rounded-lg bg-slate-900 px-4 py-2 text-xs font-medium text-white opacity-80 transition hover:opacity-100 focus:outline-none focus-visible:ring-2 focus-visible:ring-brand-500 focus-visible:ring-offset-2"
        @click="
                // STEP 1
                $wire.set('jalur_pendaftaran', 'reguler');
                $wire.set('nisn', '0051234567');
                $wire.set('nik', '5301012301050001');
                $wire.set('tempat_lahir', 'Tambolaka');
                $wire.set('tanggal_lahir', '20');
                $wire.set('bulan_lahir', '5');
                $wire.set('tahun_lahir', '2005');
                $wire.set('jenis_kelamin', 'L');
                $wire.set('agama', 'Katolik');
                $wire.set('nomor_hp', '081234567890');
                $wire.set('alamat', 'Jl. Testing Developer No. 404, Localhost');
                $wire.set('sumber_informasi', 'brosur');
                
                // STEP 2
                $wire.set('asal_sekolah', 'SMA Negeri 1 Testing');
                $wire.set('tahun_lulus', '2024');
                $wire.set('pilihan_prodi_1', 'Teknik Informatika');
                $wire.set('pilihan_prodi_2', 'Bisnis Digital');

                // STEP 3
                $wire.set('nama_ayah', 'Bapak Developer');
                $wire.set('status_ayah', 'Hidup');
                $wire.set('nik_ayah', '1234567890123456');
                $wire.set('pendidikan_ayah', 'S1/D4');
                $wire.set('pekerjaan_ayah', 'PNS');
                
                $wire.set('nama_ibu', 'Ibu Developer');
                $wire.set('status_ibu', 'Hidup');
                $wire.set('nik_ibu', '6543210987654321');
                $wire.set('pendidikan_ibu', 'SMA');
                $wire.set('pekerjaan_ibu', 'Ibu Rumah Tangga');

                // STEP 4
                $wire.set('jenis_dokumen', 'skl');
            ">
        Isi otomatis formulir
    </button>
    @endif

    <!-- CSS FIX: HILANGKAN SPINNER NUMBER INPUT -->
    <style>
        /* Chrome, Safari, Edge, Opera */
        input::-webkit-outer-spin-button,
        input::-webkit-inner-spin-button {
            -webkit-appearance: none;
            margin: 0;
        }

        /* Firefox */
        input[type=number] {
            -moz-appearance: textfield;
        }

        /* Modal Animation */
        [x-cloak] {
            display: none !important;
        }
    </style>

    <!-- HEADER -->
    <div class="mb-8 text-center md:mb-10">
        <img src="{{ asset('images/logo.png') }}"
            onerror="this.style.display='none'"
            alt="Logo UNMARIS"
            class="mx-auto h-20 w-20 rounded-full object-cover ring-1 ring-slate-200 md:h-24 md:w-24">

        <h1 class="mt-4 text-2xl font-semibold tracking-tight text-slate-900 md:text-3xl">
            PMB UNMARIS 2026
        </h1>
        <p class="mt-1 text-sm text-slate-600 md:text-base">
            Formulir Pendaftaran Online
        </p>
    </div>

    @php
        $stepLabels = [
            1 => 'Biodata',
            2 => 'Akademik',
            3 => 'Ortu',
            4 => 'Berkas',
            5 => 'Review',
        ];
    @endphp

    <!-- PROGRESS BAR -->
    <div class="mb-8 md:mb-10">
        <x-camaba.stepper :steps="$stepLabels" :current="$currentStep" />

        <p class="mt-3 text-center text-xs text-slate-600 sm:hidden">
            Langkah {{ $currentStep }} dari {{ $totalSteps }}: {{ $stepLabels[$currentStep] ?? '' }}
        </p>
    </div>

    <!-- PESAN GAGAL SUBMIT / REVISI -->
    @if ($errors->has('submit'))
        <div class="mb-5 flex items-start gap-3 rounded-xl border-2 border-red-300 bg-red-50 px-4 py-3 validation-error"
            role="alert" aria-live="assertive">
            <svg class="mt-0.5 h-5 w-5 shrink-0 text-red-600" fill="none" viewBox="0 0 24 24" stroke="currentColor"
                aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                    d="M12 9v4m0 4h.01M10.29 3.86l-8.2 14.2A1.5 1.5 0 003.38 20h17.24a1.5 1.5 0 001.3-2.24l-8.2-14.2a1.5 1.5 0 00-2.6 0z" />
            </svg>
            <div>
                <p class="text-sm font-semibold text-red-800">Pendaftaran belum terkirim</p>
                <p class="mt-1 text-sm leading-relaxed text-red-700">{{ $errors->first('submit') }}</p>
            </div>
        </div>
    @endif

    @if ($isRevision)
        <div class="mb-5 flex items-start gap-3 rounded-xl border-2 border-amber-300 bg-amber-50 px-4 py-3" role="status">
            <svg class="mt-0.5 h-5 w-5 shrink-0 text-amber-600" fill="none" viewBox="0 0 24 24" stroke="currentColor"
                aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                    d="M12 9v4m0 4h.01M12 3l9 18H3L12 3z" />
            </svg>
            <div>
                <p class="text-sm font-semibold text-amber-900">Mode perbaikan</p>
                <p class="mt-1 text-sm leading-relaxed text-amber-800">
                    Perbaiki data atau dokumen yang ditolak, lalu kirim ulang pendaftaran Anda.
                </p>
            </div>
        </div>
    @endif

    <!-- MAIN CARD -->
    <div class="rounded-2xl border border-slate-200 bg-white p-5 md:p-8">

        <div class="mb-6">
            <span class="text-xs font-bold text-red-500 bg-red-50 px-2 py-1 rounded border border-red-200">(*) Wajib
                Diisi</span>
        </div>

        <!-- ==================== STEP 1 ==================== -->
        @if ($currentStep == 1)
        <div class=" space-y-6">
            <!-- ... existing step 1 content ... -->
            <h2
                class="mb-6 text-lg font-semibold text-slate-900 md:text-xl">
                Langkah 1: Identitas & Jalur
            </h2>

            <div class="bg-red-50 border-l-4 border-red-500 p-4 rounded-r-lg">
                <p class="text-sm font-semibold text-red-700">PENTING: Data Nama, Tempat, dan Tanggal Lahir WAJIB
                    SESUAI DENGAN IJAZAH.</p>
            </div>

            <!-- Fields Step 1 -->
            <div class="space-y-4">
                <div class="@error('jalur_pendaftaran') has-error @enderror">
                    <label class="block text-sm font-semibold text-brand-700 mb-2 uppercase">Jalur Pendaftaran
                        *</label>
                    <select wire:model.live="jalur_pendaftaran"
                        class="w-full bg-white border-2 border-slate-300 rounded-lg py-3 px-4 font-bold cursor-pointer text-brand-700 text-sm md:text-base transition-all">
                        <option value="reguler">Reguler (Umum)</option>
                        <option value="pindahan">Ekstensi</option>
                    </select>
                </div>

                @if ($jalur_pendaftaran == 'beasiswa')
                <div
                    class="bg-brand-50 p-4 border-2 border-brand-200 rounded-lg @error('scholarship_id') has-error @enderror">
                    <label class="block text-sm font-semibold text-brand-800 mb-2">Pilih Program Beasiswa
                        *</label>
                    <select wire:model="scholarship_id"
                        class="w-full bg-white border-2 border-slate-300 rounded-lg py-3 px-4 font-bold text-slate-800">
                        <option value="">-- Pilih Beasiswa --</option>
                        @foreach (\App\Models\Scholarship::where('is_active', true)->get() as $s)
                        <option value="{{ $s->id }}">{{ $s->name }} (Sisa:
                            {{ max(0, $s->quota - $s->pendaftars_count) }})
                        </option>
                        @endforeach
                    </select>
                    @error('scholarship_id')
                    <span
                        class="validation-error text-red-600 text-xs font-bold block mt-1">{{ $message }}</span>
                    @enderror
                </div>
                @endif

                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    @if ($jalur_pendaftaran === 'reguler')
                    <div class="@error('nisn') has-error @enderror">
                        <label for="nisn" class="block text-sm font-bold text-brand-700 mb-1">
                            NISN <span class="font-medium text-slate-500">(Opsional)</span>
                        </label>
                        <input id="nisn" type="text" inputmode="numeric" maxlength="10" wire:model="nisn"
                            placeholder="10 digit NISN"
                            @if ($errors->has('nisn')) aria-invalid="true" aria-describedby="nisn-error" @endif
                            class="w-full bg-slate-50 border-2 border-slate-300 rounded-lg py-3 px-4 font-medium text-brand-700 text-sm">
                        <p class="mt-1 text-xs text-slate-500">Nomor Induk Siswa Nasional. Kosongkan jika belum tersedia.</p>
                        @error('nisn')
                        <span id="nisn-error"
                            class="validation-error text-red-600 font-bold text-xs mt-1 block">{{ $message }}</span>
                        @enderror
                    </div>
                    @endif

                    <div class="@error('nik') has-error @enderror">
                        <label for="nik" class="block text-sm font-bold text-brand-700 mb-1">NIK (KTP) *</label>
                        <input id="nik" type="text" inputmode="numeric" maxlength="16" wire:model="nik"
                            placeholder="16 angka sesuai KTP"
                            @if ($errors->has('nik')) aria-invalid="true" aria-describedby="nik-error" @endif
                            class="w-full bg-slate-50 border-2 border-slate-300 rounded-lg py-3 px-4 font-medium text-brand-700 text-sm">
                        <p class="mt-1 text-xs text-slate-500">Tepat 16 angka, sesuai KTP/KK.</p>
                        @error('nik')
                        <span id="nik-error"
                            class="validation-error text-red-600 font-bold text-xs mt-1 block">{{ $message }}</span>
                        @enderror
                    </div>
                    <div class="@error('tempat_lahir') has-error @enderror">
                        <label for="tempat_lahir" class="block text-sm font-bold text-brand-700 mb-1">Tempat Lahir *</label>
                        <input id="tempat_lahir" type="text" wire:model="tempat_lahir"
                            placeholder="Contoh: Tambolaka"
                            @if ($errors->has('tempat_lahir')) aria-invalid="true" aria-describedby="tempat-lahir-error" @endif
                            class="w-full bg-slate-50 border-2 border-slate-300 rounded-lg py-3 px-4 font-medium text-brand-700 text-sm">
                        <p class="mt-1 text-xs text-slate-500">Sesuai ijazah/akta kelahiran.</p>
                        @error('tempat_lahir')
                        <span id="tempat-lahir-error"
                            class="validation-error text-red-600 font-bold text-xs mt-1 block">{{ $message }}</span>
                        @enderror
                    </div>
                    <div class="@error('tgl_lahir') has-error @enderror">
                        <fieldset>
                            <legend class="block text-sm font-bold text-brand-700 mb-1">Tanggal Lahir *</legend>

                            <div class="grid grid-cols-2 gap-3 sm:grid-cols-3">
                                <div>
                                    <label for="tanggal_lahir" class="sr-only">Tanggal</label>
                                    <select id="tanggal_lahir" wire:model.live="tanggal_lahir"
                                        aria-label="Tanggal lahir"
                                        @if ($errors->has('tgl_lahir')) aria-invalid="true" aria-describedby="tgl-lahir-error" @endif
                                        class="w-full bg-slate-50 border-2 border-slate-300 rounded-lg py-3 px-3 font-medium text-brand-700 text-sm focus:border-slate-300 focus:ring-2 focus:ring-brand-500 focus:outline-none">
                                        <option value="">Tanggal</option>
                                        @for ($hari = 1; $hari <= 31; $hari++)
                                            <option value="{{ $hari }}">{{ $hari }}</option>
                                        @endfor
                                    </select>
                                </div>

                                <div>
                                    <label for="bulan_lahir" class="sr-only">Bulan</label>
                                    <select id="bulan_lahir" wire:model.live="bulan_lahir"
                                        aria-label="Bulan lahir"
                                        @if ($errors->has('tgl_lahir')) aria-invalid="true" aria-describedby="tgl-lahir-error" @endif
                                        class="w-full bg-slate-50 border-2 border-slate-300 rounded-lg py-3 px-3 font-medium text-brand-700 text-sm focus:border-slate-300 focus:ring-2 focus:ring-brand-500 focus:outline-none">
                                        <option value="">Bulan</option>
                                        @foreach ([
                                            1 => 'Januari',
                                            2 => 'Februari',
                                            3 => 'Maret',
                                            4 => 'April',
                                            5 => 'Mei',
                                            6 => 'Juni',
                                            7 => 'Juli',
                                            8 => 'Agustus',
                                            9 => 'September',
                                            10 => 'Oktober',
                                            11 => 'November',
                                            12 => 'Desember',
                                        ] as $nomorBulan => $namaBulan)
                                            <option value="{{ $nomorBulan }}">{{ $namaBulan }}</option>
                                        @endforeach
                                    </select>
                                </div>

                                <div class="col-span-2 sm:col-span-1">
                                    <label for="tahun_lahir" class="sr-only">Tahun</label>
                                    <select id="tahun_lahir" wire:model.live="tahun_lahir"
                                        aria-label="Tahun lahir"
                                        @if ($errors->has('tgl_lahir')) aria-invalid="true" aria-describedby="tgl-lahir-error" @endif
                                        class="w-full bg-slate-50 border-2 border-slate-300 rounded-lg py-3 px-3 font-medium text-brand-700 text-sm focus:border-slate-300 focus:ring-2 focus:ring-brand-500 focus:outline-none">
                                        <option value="">Tahun</option>
                                        @foreach (range((int) now()->year - 15, (int) now()->year - 80) as $tahun)
                                            <option value="{{ $tahun }}">{{ $tahun }}</option>
                                        @endforeach
                                    </select>
                                </div>
                            </div>

                            <p class="mt-1 text-xs text-slate-500">Calon mahasiswa minimal berusia 15 tahun.</p>
                            <p class="mt-1 text-[10px] text-slate-500">Pilih tanggal lahir sesuai yang tercantum pada Kartu Keluarga (KK) atau ijazah.</p>

                            @error('tgl_lahir')
                            <span id="tgl-lahir-error"
                                class="validation-error text-red-600 font-semibold text-xs mt-1 block">{{ $message }}</span>
                            @enderror
                        </fieldset>
                    </div>
                    <div class="@error('jenis_kelamin') has-error @enderror">
                        <label for="jenis_kelamin" class="block text-sm font-bold text-brand-700 mb-1">Jenis Kelamin *</label>
                        <select id="jenis_kelamin" wire:model="jenis_kelamin"
                            @if ($errors->has('jenis_kelamin')) aria-invalid="true" aria-describedby="jenis-kelamin-error" @endif
                            class="w-full bg-slate-50 border-2 border-slate-300 rounded-lg py-3 px-4 font-medium text-brand-700 text-sm">
                            <option value="">-- Pilih --</option>
                            <option value="L">Laki-laki</option>
                            <option value="P">Perempuan</option>
                        </select>
                        @error('jenis_kelamin')
                        <span id="jenis-kelamin-error"
                            class="validation-error text-red-600 font-bold text-xs mt-1 block">{{ $message }}</span>
                        @enderror
                    </div>
                    <div class="@error('agama') has-error @enderror">
                        <label for="agama" class="block text-sm font-bold text-brand-700 mb-1">Agama *</label>
                        <select id="agama" wire:model="agama"
                            @if ($errors->has('agama')) aria-invalid="true" aria-describedby="agama-error" @endif
                            class="w-full bg-slate-50 border-2 border-slate-300 rounded-lg py-3 px-4 font-medium text-brand-700 text-sm">
                            <option value="">-- Pilih --</option>
                            <option value="Katolik">Katolik</option>
                            <option value="Kristen">Kristen</option>
                            <option value="Islam">Islam</option>
                            <option value="Hindu">Hindu</option>
                            <option value="Buddha">Buddha</option>
                            <option value="Konghucu">Konghucu</option>
                        </select>
                        @error('agama')
                        <span id="agama-error"
                            class="validation-error text-red-600 font-bold text-xs mt-1 block">{{ $message }}</span>
                        @enderror
                    </div>
                    <div class="md:col-span-2 @error('nomor_hp') has-error @enderror">
                        <label for="nomor_hp" class="block text-sm font-bold text-brand-700 mb-1">No. HP / WA *</label>
                        <input id="nomor_hp" type="tel" inputmode="tel" maxlength="15" wire:model="nomor_hp"
                            placeholder="08xxxxxxxxxx"
                            @if ($errors->has('nomor_hp')) aria-invalid="true" aria-describedby="nomor-hp-error" @endif
                            class="w-full bg-slate-50 border-2 border-slate-300 rounded-lg py-3 px-4 font-medium text-brand-700 text-sm">
                        <p class="mt-1 text-xs text-slate-500">Nomor aktif WhatsApp, 10-15 angka. Format +62 otomatis disesuaikan.</p>
                        @error('nomor_hp')
                        <span id="nomor-hp-error"
                            class="validation-error text-red-600 font-bold text-xs mt-1 block">{{ $message }}</span>
                        @enderror
                    </div>
                    <div class="md:col-span-2 @error('alamat') has-error @enderror">
                        <label for="alamat" class="block text-sm font-bold text-brand-700 mb-1">Alamat Lengkap (Sesuai KTP)
                            *</label>
                        <textarea id="alamat" wire:model="alamat" rows="3"
                            placeholder="Jalan, RT/RW, kelurahan, kecamatan, kabupaten/kota"
                            @if ($errors->has('alamat')) aria-invalid="true" aria-describedby="alamat-error" @endif
                            class="w-full bg-slate-50 border-2 border-slate-300 rounded-lg py-3 px-4 font-medium text-brand-700 text-sm"></textarea>
                        <p class="mt-1 text-xs text-slate-500">Tulis alamat lengkap agar kartu ujian dan data akademik tidak salah.</p>
                        @error('alamat')
                        <span id="alamat-error"
                            class="validation-error text-red-600 font-bold text-xs mt-1 block">{{ $message }}</span>
                        @enderror
                    </div>
                </div>
                <!-- REFERRAL SECTION -->
                <div class="md:col-span-2 border-t-2 border-dashed border-slate-300 my-4 pt-4">
                    <h3 class="mb-4 text-sm font-semibold text-slate-900">Sumber Informasi</h3>

                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                        <div class="@error('sumber_informasi') has-error @enderror">
                            <label class="block text-sm font-bold text-brand-700 mb-1">Tahu UNMARIS dari mana?
                                *</label>
                            <select wire:model.live="sumber_informasi"
                                class="w-full bg-white border-2 border-slate-300 rounded-lg py-3 px-4 font-bold cursor-pointer text-brand-700 text-sm">
                                <option value="">-- Pilih Sumber --</option>
                                <option value="brosur">Brosur / Baliho</option>
                                <option value="medsos">Media Sosial</option>
                                <option value="sekolah">Sosialisasi Sekolah</option>
                                <option value="mahasiswa">Mahasiswa Aktif UNMARIS</option>
                                <option value="alumni">Alumni</option>
                                <option value="dosen">Dosen / Staf UNMARIS</option>
                                <option value="kerabat">Keluarga / Teman Lainnya</option>
                            </select>
                            @error('sumber_informasi')
                            <span
                                class="validation-error text-red-600 font-bold text-xs mt-1 block">{{ $message }}</span>
                            @enderror
                        </div>

                        <!-- Input Nama & HP Perekomendasi (Muncul Dinamis) -->
                        @if (in_array($sumber_informasi, ['mahasiswa', 'alumni', 'dosen', 'kerabat']))
                        <div
                            class="col-span-1 md:col-span-2 rounded-lg border border-brand-200 bg-brand-50 p-4">
                            <h4 class="mb-3 flex items-center gap-2 text-sm font-semibold text-brand-800">
                                <x-camaba.icon name="user" size="sm" />
                                Data Pemberi Rekomendasi
                            </h4>

                            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                                <div class="@error('nama_referensi') has-error @enderror">
                                    <label for="nama_referensi" class="block text-xs font-bold text-green-700 mb-1">
                                        Nama Lengkap Pemberi Rekomendasi *
                                    </label>
                                    <input id="nama_referensi" type="text" wire:model="nama_referensi"
                                        placeholder="Contoh: Pak Budi Santoso"
                                        @if ($errors->has('nama_referensi')) aria-invalid="true" aria-describedby="nama-referensi-error" @endif
                                        class="w-full bg-white border-2 border-brand-300 rounded-lg py-2 px-3 font-semibold text-sm text-slate-900 focus:ring-brand-500 focus:border-brand-500">
                                    @error('nama_referensi')
                                    <span id="nama-referensi-error"
                                        class="validation-error text-red-600 font-bold text-xs mt-1 block">{{ $message }}</span>
                                    @enderror
                                </div>

                                <div class="@error('nomor_hp_referensi') has-error @enderror">
                                    <label for="nomor_hp_referensi" class="block text-xs font-bold text-green-700 mb-1">
                                        Nomor WA Pemberi Rekomendasi * <span
                                            class="text-slate-500 font-normal">(untuk verifikasi reward)</span>
                                    </label>
                                    <input id="nomor_hp_referensi" type="tel" inputmode="tel" maxlength="15"
                                        wire:model="nomor_hp_referensi" placeholder="08xxxxxxxxxx"
                                        @if ($errors->has('nomor_hp_referensi')) aria-invalid="true" aria-describedby="nomor-hp-referensi-error" @endif
                                        class="w-full bg-white border-2 border-brand-300 rounded-lg py-2 px-3 font-semibold text-sm text-slate-900 focus:ring-brand-500 focus:border-brand-500">
                                    @error('nomor_hp_referensi')
                                    <span id="nomor-hp-referensi-error"
                                        class="validation-error text-red-600 font-bold text-xs mt-1 block">{{ $message }}</span>
                                    @enderror
                                </div>
                            </div>
                        </div>
                        @endif
                    </div>

                    <div class="mt-8 flex justify-end">
                        <button wire:click="validateStep1" wire:loading.attr="disabled"
                            class="w-full md:w-auto bg-brand-600 hover:bg-brand-700 text-white font-semibold py-3 px-8 rounded-lg border-2 border-slate-300  transition-all transform uppercase tracking-wider flex items-center justify-center gap-2">
                            <span wire:loading.remove wire:target="validateStep1">Lanjut ke Akademik</span>
                            <span wire:loading wire:target="validateStep1">Memproses...</span>
                        </button>
                    </div>
                </div>
            </div>
        </div>
        @endif

        <!-- ==================== STEP 2 ==================== -->
        @if ($currentStep == 2)
        <div class=" space-y-6">
            <h2
                class="mb-6 text-lg font-semibold text-slate-900 md:text-xl">
                Langkah 2: Data Akademik
            </h2>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <div class="md:col-span-2 @error('asal_sekolah') has-error @enderror">
                    <label for="asal_sekolah" class="block text-sm font-bold text-brand-700 mb-1">Nama Asal Sekolah *</label>
                    <input id="asal_sekolah" type="text" wire:model="asal_sekolah"
                        placeholder="Contoh: SMA Negeri 1 Tambolaka"
                        @if ($errors->has('asal_sekolah')) aria-invalid="true" aria-describedby="asal-sekolah-error" @endif
                        class="w-full bg-slate-50 border-2 border-slate-300 rounded-lg py-3 px-4 font-medium text-brand-700 text-sm">
                    <p class="mt-1 text-xs text-slate-500">Tulis nama lengkap sekolah, bukan singkatan.</p>
                    @error('asal_sekolah')
                    <span id="asal-sekolah-error" class="validation-error text-red-600 text-xs font-bold block">{{ $message }}</span>
                    @enderror
                </div>
                <div class="@error('tahun_lulus') has-error @enderror">
                    <label for="tahun_lulus" class="block text-sm font-bold text-brand-700 mb-1">Tahun Lulus *</label>
                    <input id="tahun_lulus" type="text" inputmode="numeric" maxlength="4" wire:model="tahun_lulus"
                        placeholder="Contoh: 2024"
                        @if ($errors->has('tahun_lulus')) aria-invalid="true" aria-describedby="tahun-lulus-error" @endif
                        class="w-full bg-slate-50 border-2 border-slate-300 rounded-lg py-3 px-4 font-medium text-brand-700 text-sm">
                    <p class="mt-1 text-xs text-slate-500">4 angka tahun kelulusan SMA/SMK/MA.</p>
                    @error('tahun_lulus')
                    <span id="tahun-lulus-error" class="validation-error text-red-600 text-xs font-bold block">{{ $message }}</span>
                    @enderror
                </div>

                <div class="md:col-span-2 bg-blue-50 p-4 border-2 border-slate-300 rounded-xl space-y-4">
                    <div class="@error('pilihan_prodi_1') has-error @enderror">
                        <label for="pilihan_prodi_1" class="block text-sm font-semibold text-brand-700 mb-2 uppercase">Pilihan 1 (Utama)
                            *</label>
                        <select id="pilihan_prodi_1" wire:model.live="pilihan_prodi_1"
                            @if ($errors->has('pilihan_prodi_1')) aria-invalid="true" aria-describedby="pilihan-prodi-1-error" @endif
                            class="w-full bg-white border-2 border-slate-300 rounded-lg py-3 px-4 font-bold cursor-pointer text-brand-700">
                            <option value="">-- PILIH PRODI UTAMA --</option>
                            @foreach (\App\Models\StudyProgram::activeList() as $p)
                            <option value="{{ $p->name }}">{{ $p->name }} ({{ $p->degree }})
                            </option>
                            @endforeach
                        </select>
                        @error('pilihan_prodi_1')
                        <span id="pilihan-prodi-1-error"
                            class="validation-error text-red-600 text-xs font-bold block mt-1">{{ $message }}</span>
                        @enderror
                    </div>

                    <div class="@error('pilihan_prodi_2') has-error @enderror">
                        <label for="pilihan_prodi_2" class="block text-sm font-semibold text-brand-700 mb-2 uppercase">Pilihan 2 (Wajib)
                            *</label>
                        <select id="pilihan_prodi_2" wire:model="pilihan_prodi_2"
                            @if ($errors->has('pilihan_prodi_2')) aria-invalid="true" aria-describedby="pilihan-prodi-2-error" @endif
                            class="w-full bg-white border-2 border-slate-300 rounded-lg py-3 px-4 font-bold cursor-pointer text-brand-700 text-sm">
                            <option value="">-- PILIH PRODI KEDUA --</option>
                            @foreach (\App\Models\StudyProgram::activeList() as $p)
                            @if ($p->name != $pilihan_prodi_1)
                            <option value="{{ $p->name }}">{{ $p->name }}
                                ({{ $p->degree }})
                            </option>
                            @endif
                            @endforeach
                        </select>
                        @error('pilihan_prodi_2')
                        <span id="pilihan-prodi-2-error"
                            class="validation-error text-red-600 text-xs font-bold block mt-1">{{ $message }}</span>
                        @enderror
                        <p class="text-xs text-slate-600 mt-1">Pilihan kedua digunakan jika kuota pilihan utama penuh. Tidak boleh sama dengan pilihan 1.</p>
                    </div>
                </div>
            </div>

            <div class="mt-8 flex flex-col-reverse md:flex-row justify-between gap-3">
                <button wire:click="back(1)" wire:loading.attr="disabled"
                    class="w-full md:w-auto bg-white border-2 border-slate-300 font-bold py-3 px-6 rounded-lg hover:bg-slate-50 transition">Kembali</button>
                <button wire:click="validateStep2" wire:loading.attr="disabled"
                    class="w-full md:w-auto bg-brand-600 text-white font-semibold py-3 px-8 rounded-lg border-2 border-slate-300  transition-all flex items-center justify-center gap-2 disabled:opacity-70">
                    <span wire:loading.remove wire:target="validateStep2">Lanjut ke Data Ortu</span>
                    <span wire:loading wire:target="validateStep2">Memproses...</span>
                </button>
            </div>
        </div>
        @endif

        <!-- ==================== STEP 3: DATA ORANG TUA ==================== -->
        @if ($currentStep == 3)
        <div class=" space-y-6">

            <h2
                class="mb-6 text-lg font-semibold text-slate-900 md:text-xl">
                Langkah 3: Data Orang Tua
            </h2>

            <div class="bg-green-50 p-4 md:p-6 border-2 border-slate-300 border-dashed rounded-xl space-y-6">
                <div class="flex items-start gap-3 border-b-2 border-green-200 pb-3">
                    <div class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl border-2 border-slate-300 bg-white text-green-700">
                        <svg class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke="currentColor" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                d="M17 20h5v-2a4 4 0 00-3-3.87M9 20H4v-2a4 4 0 013-3.87m6-1.13a4 4 0 10-4-4 4 4 0 004 4zm6-4a3 3 0 11-3-3m6 11v-2a4 4 0 00-3-3.87" />
                        </svg>
                    </div>
                    <div>
                        <h3 class="font-semibold text-slate-900 text-lg">Data Lengkap Orang Tua</h3>
                        <p class="text-xs font-bold text-green-700">Diperlukan untuk pengajuan beasiswa dan laporan PDDikti.</p>
                    </div>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-2 gap-5 md:gap-8">
                    <div class="space-y-4 rounded-xl border-2 border-green-200 bg-white p-4" x-data="{ statusAyah: @entangle('status_ayah').live }">
                        <h4 class="inline-block rounded border border-slate-300 bg-blue-50 px-3 py-1 text-xs font-semibold uppercase text-brand-700">Data Ayah Kandung</h4>

                        <div class="@error('nama_ayah') has-error @enderror">
                            <label for="nama_ayah" class="block text-xs font-bold text-slate-700 mb-1">Nama Ayah (Sesuai KK) *</label>
                            <input id="nama_ayah" type="text" wire:model="nama_ayah" placeholder="Nama lengkap ayah"
                                @if ($errors->has('nama_ayah')) aria-invalid="true" aria-describedby="nama-ayah-error" @endif
                                class="w-full border-2 border-slate-300 rounded-lg px-3 py-2.5 text-sm focus:ring-brand-600">
                            @error('nama_ayah') <span id="nama-ayah-error" class="validation-error text-red-600 text-xs font-bold">{{ $message }}</span> @enderror
                        </div>

                        <div class="@error('status_ayah') has-error @enderror">
                            <label for="status_ayah" class="block text-xs font-bold text-slate-700 mb-1">Status Ayah *</label>
                            <select id="status_ayah" wire:model="status_ayah"
                                @if ($errors->has('status_ayah')) aria-invalid="true" aria-describedby="status-ayah-error" @endif
                                class="w-full border-2 border-slate-300 rounded-lg px-3 py-2.5 text-sm font-bold">
                                <option value="Hidup">Masih Hidup</option>
                                <option value="Meninggal">Sudah Meninggal</option>
                            </select>
                            @error('status_ayah') <span id="status-ayah-error" class="validation-error text-red-600 text-xs font-bold">{{ $message }}</span> @enderror
                        </div>

                        <div x-show="statusAyah === 'Hidup'" x-transition class="space-y-4">
                            <div class="@error('nik_ayah') has-error @enderror">
                                <label for="nik_ayah" class="block text-xs font-bold text-slate-700 mb-1">NIK Ayah (16 Digit) *</label>
                                <input id="nik_ayah" type="text" inputmode="numeric" maxlength="16" wire:model="nik_ayah" placeholder="16 angka sesuai KTP"
                                    @if ($errors->has('nik_ayah')) aria-invalid="true" aria-describedby="nik-ayah-error" @endif
                                    class="w-full border-2 border-slate-300 rounded-lg px-3 py-2.5 text-sm font-mono tracking-wider focus:ring-brand-600">
                                @error('nik_ayah') <span id="nik-ayah-error" class="validation-error text-red-600 text-xs font-bold">{{ $message }}</span> @enderror
                            </div>
                            <div class="@error('pendidikan_ayah') has-error @enderror">
                                <label for="pendidikan_ayah" class="block text-xs font-bold text-slate-700 mb-1">Pendidikan Terakhir *</label>
                                <select id="pendidikan_ayah" wire:model="pendidikan_ayah"
                                    @if ($errors->has('pendidikan_ayah')) aria-invalid="true" aria-describedby="pendidikan-ayah-error" @endif
                                    class="w-full border-2 border-slate-300 rounded-lg px-3 py-2.5 text-sm">
                                    <option value="">-- Pilih --</option>
                                    <option value="Tidak Sekolah">Tidak Sekolah</option>
                                    <option value="SD">SD Sederajat</option>
                                    <option value="SMP">SMP Sederajat</option>
                                    <option value="SMA">SMA Sederajat</option>
                                    <option value="D1/D2/D3">D1/D2/D3</option>
                                    <option value="S1/D4">S1/D4</option>
                                    <option value="S2/S3">S2 / S3</option>
                                </select>
                                @error('pendidikan_ayah') <span id="pendidikan-ayah-error" class="validation-error text-red-600 text-xs font-bold">{{ $message }}</span> @enderror
                            </div>
                            <div class="@error('pekerjaan_ayah') has-error @enderror">
                                <label for="pekerjaan_ayah" class="block text-xs font-bold text-slate-700 mb-1">Pekerjaan Utama *</label>
                                <input id="pekerjaan_ayah" type="text" wire:model="pekerjaan_ayah" placeholder="Contoh: Petani, PNS, Wiraswasta"
                                    @if ($errors->has('pekerjaan_ayah')) aria-invalid="true" aria-describedby="pekerjaan-ayah-error" @endif
                                    class="w-full border-2 border-slate-300 rounded-lg px-3 py-2.5 text-sm">
                                @error('pekerjaan_ayah') <span id="pekerjaan-ayah-error" class="validation-error text-red-600 text-xs font-bold">{{ $message }}</span> @enderror
                            </div>
                        </div>
                    </div>

                    <div class="space-y-4 rounded-xl border-2 border-green-200 bg-white p-4" x-data="{ statusIbu: @entangle('status_ibu').live }">
                        <h4 class="inline-block rounded border border-slate-300 bg-blue-50 px-3 py-1 text-xs font-semibold uppercase text-brand-700">Data Ibu Kandung</h4>

                        <div class="@error('nama_ibu') has-error @enderror">
                            <label for="nama_ibu" class="block text-xs font-bold text-slate-700 mb-1">Nama Ibu Kandung (Sesuai KK) *</label>
                            <input id="nama_ibu" type="text" wire:model="nama_ibu" placeholder="Nama lengkap ibu"
                                @if ($errors->has('nama_ibu')) aria-invalid="true" aria-describedby="nama-ibu-error" @endif
                                class="w-full border-2 border-slate-300 rounded-lg px-3 py-2.5 text-sm focus:ring-brand-600">
                            @error('nama_ibu') <span id="nama-ibu-error" class="validation-error text-red-600 text-xs font-bold">{{ $message }}</span> @enderror
                        </div>

                        <div class="@error('status_ibu') has-error @enderror">
                            <label for="status_ibu" class="block text-xs font-bold text-slate-700 mb-1">Status Ibu *</label>
                            <select id="status_ibu" wire:model="status_ibu"
                                @if ($errors->has('status_ibu')) aria-invalid="true" aria-describedby="status-ibu-error" @endif
                                class="w-full border-2 border-slate-300 rounded-lg px-3 py-2.5 text-sm font-bold">
                                <option value="Hidup">Masih Hidup</option>
                                <option value="Meninggal">Sudah Meninggal</option>
                            </select>
                            @error('status_ibu') <span id="status-ibu-error" class="validation-error text-red-600 text-xs font-bold">{{ $message }}</span> @enderror
                        </div>

                        <div x-show="statusIbu === 'Hidup'" x-transition class="space-y-4">
                            <div class="@error('nik_ibu') has-error @enderror">
                                <label for="nik_ibu" class="block text-xs font-bold text-slate-700 mb-1">NIK Ibu (16 Digit) *</label>
                                <input id="nik_ibu" type="text" inputmode="numeric" maxlength="16" wire:model="nik_ibu" placeholder="16 angka sesuai KTP"
                                    @if ($errors->has('nik_ibu')) aria-invalid="true" aria-describedby="nik-ibu-error" @endif
                                    class="w-full border-2 border-slate-300 rounded-lg px-3 py-2.5 text-sm font-mono tracking-wider focus:ring-brand-600">
                                @error('nik_ibu') <span id="nik-ibu-error" class="validation-error text-red-600 text-xs font-bold">{{ $message }}</span> @enderror
                            </div>
                            <div class="@error('pendidikan_ibu') has-error @enderror">
                                <label for="pendidikan_ibu" class="block text-xs font-bold text-slate-700 mb-1">Pendidikan Terakhir *</label>
                                <select id="pendidikan_ibu" wire:model="pendidikan_ibu"
                                    @if ($errors->has('pendidikan_ibu')) aria-invalid="true" aria-describedby="pendidikan-ibu-error" @endif
                                    class="w-full border-2 border-slate-300 rounded-lg px-3 py-2.5 text-sm">
                                    <option value="">-- Pilih --</option>
                                    <option value="Tidak Sekolah">Tidak Sekolah</option>
                                    <option value="SD">SD Sederajat</option>
                                    <option value="SMP">SMP Sederajat</option>
                                    <option value="SMA">SMA Sederajat</option>
                                    <option value="D1/D2/D3">D1/D2/D3</option>
                                    <option value="S1/D4">S1/D4</option>
                                    <option value="S2/S3">S2 / S3</option>
                                </select>
                                @error('pendidikan_ibu') <span id="pendidikan-ibu-error" class="validation-error text-red-600 text-xs font-bold">{{ $message }}</span> @enderror
                            </div>
                            <div class="@error('pekerjaan_ibu') has-error @enderror">
                                <label for="pekerjaan_ibu" class="block text-xs font-bold text-slate-700 mb-1">Pekerjaan Utama *</label>
                                <input id="pekerjaan_ibu" type="text" wire:model="pekerjaan_ibu" placeholder="Contoh: Ibu Rumah Tangga, PNS"
                                    @if ($errors->has('pekerjaan_ibu')) aria-invalid="true" aria-describedby="pekerjaan-ibu-error" @endif
                                    class="w-full border-2 border-slate-300 rounded-lg px-3 py-2.5 text-sm">
                                @error('pekerjaan_ibu') <span id="pekerjaan-ibu-error" class="validation-error text-red-600 text-xs font-bold">{{ $message }}</span> @enderror
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="mt-8 flex flex-col-reverse md:flex-row justify-between gap-3">
                <button wire:click="back(2)" wire:loading.attr="disabled"
                    class="w-full md:w-auto bg-white border-2 border-slate-300 font-bold py-3 px-6 rounded-lg hover:bg-slate-50 transition">Kembali</button>
                <button wire:click="validateStep3" wire:loading.attr="disabled"
                    class="w-full md:w-auto bg-brand-600 text-white font-semibold py-3 px-8 rounded-lg border-2 border-slate-300  transition-all flex items-center justify-center gap-2 disabled:opacity-70">
                    <span wire:loading.remove wire:target="validateStep3">Lanjut ke Berkas</span>
                    <span wire:loading wire:target="validateStep3">Memproses...</span>
                </button>
            </div>
        </div>
        @endif

        <!-- ==================== STEP 4: UNGGAH BERKAS ==================== -->
        @if ($currentStep == 4)
        <div x-data="{ uploading: false, progress: 0, uploadError: '' }"
            x-on:livewire-upload-start="uploading = true; progress = 0; uploadError = ''"
            x-on:livewire-upload-finish="uploading = false; progress = 100"
            x-on:livewire-upload-error="uploading = false; uploadError = 'Gagal mengunggah file. Simpan file ke memori HP terlebih dahulu, pastikan sinyal stabil, lalu coba lagi.'"
            x-on:livewire-upload-progress="progress = $event.detail.progress"
            class=" space-y-6">

            <h2
                class="mb-6 text-lg font-semibold text-slate-900 md:text-xl">
                Langkah 4: Unggah Berkas
            </h2>

            @if (! empty($lockedDocs))
                @php
                    $labelTerkunci = [
                        'foto' => 'Pas Foto',
                        'ktp' => 'KTP/KK',
                        'akta' => 'Akta Kelahiran',
                        'ijazah' => 'Ijazah/SKL',
                        'transkrip' => 'Transkrip Nilai',
                        'beasiswa' => 'Dokumen Beasiswa',
                    ];
                @endphp
                <div class="rounded-xl border border-emerald-200 bg-emerald-50 p-4 text-sm text-emerald-900" role="status">
                    <p class="flex items-center gap-2 font-semibold">
                        <x-camaba.icon name="lock-closed" size="sm" />
                        Sebagian dokumen sudah Valid
                    </p>
                    <p class="mt-1">
                        Dokumen berikut terkunci dan tidak dapat diubah:
                        {{ collect(array_keys($lockedDocs))->map(fn ($key) => $labelTerkunci[$key] ?? $key)->implode(', ') }}.
                    </p>
                </div>
            @endif

            <div x-show="uploadError" x-cloak
                class="flex items-start gap-3 rounded-xl border-2 border-red-300 bg-red-50 px-4 py-3"
                role="alert" aria-live="assertive">
                <svg class="mt-0.5 h-5 w-5 shrink-0 text-red-600" fill="none" viewBox="0 0 24 24" stroke="currentColor"
                    aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                        d="M12 8v4m0 4h.01M12 3l9 18H3L12 3z" />
                </svg>
                <div>
                    <p class="text-sm font-semibold text-red-800">Upload gagal</p>
                    <p class="mt-1 text-sm leading-relaxed text-red-700" x-text="uploadError"></p>
                </div>
            </div>

            <div x-show="uploading"
                class="fixed top-0 left-0 w-full z-50 bg-black/80 flex items-center justify-center h-full">
                <div class="bg-white p-6 rounded-xl w-64 text-center">
                    <div class="mb-2 font-bold text-brand-700 ">Mengunggah... <span
                            x-text="progress + '%'"></span></div>
                    <div class="w-full bg-slate-200 rounded-full h-4">
                        <div class="bg-brand-600 h-4 rounded-full transition-all duration-300"
                            :style="'width: ' + progress + '%'"></div>
                    </div>
                    <p class="text-xs text-slate-600 mt-2">Mohon tunggu, jangan refresh halaman.</p>
                </div>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                @if ($jalur_pendaftaran == 'beasiswa')
                <div
                    class="md:col-span-2 bg-brand-50 p-6 border border-brand-200 rounded-xl relative shadow-sm @error('file_beasiswa') has-error @enderror">
                    <label class="block text-lg font-semibold text-brand-800 mb-1">Upload Berkas Beasiswa *</label>
                    <p class="text-xs font-bold text-brand-700 mb-4">Gabungan KIP/SKTM/Rapor (PDF, Max 5MB)</p>
                    @if (empty($lockedDocs['beasiswa']))
                        <input type="file" wire:model="file_beasiswa" wire:key="beasiswa_input"
                            class="block w-full text-sm text-slate-600 file:mr-4 file:py-2 file:px-4 file:rounded-full file:border-0 file:text-sm file:font-semibold file:bg-brand-50 file:text-brand-700 hover:file:bg-brand-50 transition" />
                    @else
                        <p class="mt-2 inline-flex items-center gap-1.5 text-xs font-medium text-emerald-800">
                            <x-camaba.icon name="lock-closed" size="sm" />
                            Sudah valid dan terkunci.
                        </p>
                    @endif
                    @error('file_beasiswa')
                    <span class="validation-error text-red-600 font-bold text-xs mt-1 block bg-red-50 p-1 border border-red-200 rounded text-center">{{ $message }}</span>
                    @enderror
                </div>
                @endif

                <div
                    class="bg-white border-2 border-slate-300 rounded-xl p-6 text-center hover:bg-brand-50 transition  group relative @error('foto') has-error @enderror">
                    <label class="block text-lg font-semibold text-brand-700 mb-1">Pas Foto (Latar Biru) *</label>
                    <div
                        class="mb-4 inline-block px-3 py-1 rounded-full text-xs font-semibold uppercase tracking-wider text-white bg-black ">
                        WAJIB LATAR: {{ $this->warnaLatar }} (BIRU)
                    </div>

                    <div class="mt-2 flex justify-center relative">
                        @if ($foto && method_exists($foto, 'temporaryUrl') && str_starts_with($foto->getMimeType(), 'image/'))
                        <img src="{{ $foto->temporaryUrl() }}"
                            class="h-32 w-32 object-cover rounded-full border border-slate-300 shadow-sm">
                        @elseif($existingFotoPath)
                        <img src="{{ asset('storage/' . $existingFotoPath) }}"
                            class="h-32 w-32 object-cover rounded-full border border-slate-300">
                        @else
                        <div
                            class="w-32 h-32 bg-slate-200 rounded-full border border-slate-300 border-dashed flex items-center justify-center text-slate-500">
                            <x-camaba.icon name="photo" size="lg" />
                        </div>
                        @endif
                    </div>
                    @if (empty($lockedDocs['foto']))
                        <input type="file" wire:model="foto" wire:key="foto_input"
                            class="absolute inset-0 w-full h-full opacity-0 cursor-pointer"
                            accept=".jpg,.jpeg,.png,image/jpeg,image/png">
                    @else
                        <p class="mt-2 inline-flex items-center gap-1.5 text-xs font-medium text-emerald-800">
                            <x-camaba.icon name="lock-closed" size="sm" />
                            Sudah valid dan terkunci.
                        </p>
                    @endif
                    @error('foto')
                    <span
                        class="validation-error text-red-600 font-bold text-xs block mt-2 bg-red-50 p-1 border border-red-200 rounded">{{ $message }}</span>
                    @enderror

                    @php
                    $isImage = false;
                    try {
                    if ($foto) {
                    $mime = $foto->getMimeType();
                    $isImage = str_starts_with($mime, 'image/');
                    }
                    } catch (\Exception $e) {
                    $isImage = false;
                    }
                    @endphp
                    @if ($foto && !$isImage)
                    <span
                        class="text-red-600 font-bold text-xs block mt-2 bg-red-50 p-1 border border-red-200 rounded">
                        File harus berupa gambar (JPG/PNG)!
                    </span>
                    @endif

                    <p class="text-[11px] text-slate-600 mt-2">Format: JPG/PNG. Maks 5 MB. Wajah harus terlihat jelas.</p>
                </div>

                <div
                    class="bg-white border-2 border-slate-300 rounded-xl p-6 text-center  relative group @error('file_ktp') has-error @enderror">
                    <label class="block text-lg font-semibold text-brand-700 mb-1">Scan KTP/KK *</label>
                    <span class="text-xs font-bold text-slate-500 block mb-4">PDF / JPG</span>
                    <div class="mt-2 flex justify-center relative h-20 mb-4">
                        @if ($file_ktp)
                        <div
                            class="bg-green-100 text-green-700 p-2 rounded flex items-center gap-2 border border-green-300">
                            <x-camaba.icon name="check-circle" size="sm" class="text-green-700" />
                            <span class="text-xs font-semibold truncate max-w-[8rem]">{{ $file_ktp->getClientOriginalName() }}</span>
                        </div>
                        @elseif($existingKtpPath)
                        <div
                            class="bg-brand-50 text-brand-700 p-2 rounded flex items-center gap-2 border border-brand-200">
                            <x-camaba.icon name="folder" size="sm" />
                            <span class="text-xs font-semibold">File tersimpan</span>
                        </div>
                        @else
                        <div
                            class="w-full h-full border-2 border-dashed border-slate-300 rounded flex items-center justify-center">
                            <span class="text-slate-500 text-xs">Klik Upload</span>
                        </div>
                        @endif
                    </div>
                    @if (empty($lockedDocs['ktp']))
                        <input type="file" wire:model="file_ktp" wire:key="ktp_input"
                            class="absolute inset-0 w-full h-full opacity-0 cursor-pointer"
                            accept=".pdf,.jpg,.jpeg,.png">
                    @else
                        <p class="mt-2 inline-flex items-center gap-1.5 text-xs font-medium text-emerald-800">
                            <x-camaba.icon name="lock-closed" size="sm" />
                            Sudah valid dan terkunci.
                        </p>
                    @endif
                    @error('file_ktp')
                    <span
                        class="validation-error text-red-600 font-bold text-xs block mt-2 bg-red-50 p-1 border border-red-200 rounded">{{ $message }}</span>
                    @enderror
                    <p class="text-[11px] text-slate-600 mt-2">Format: PDF/JPG/PNG. Maks 5 MB.</p>
                </div>

                <div
                    class="md:col-span-2 bg-brand-50 border-2 border-brand-200 border-dashed rounded-xl p-6 text-center relative group">
                    <label class="block text-lg font-semibold text-brand-700 mb-1">Scan Akta Kelahiran
                        (Opsional)</label>
                    <span
                        class="text-xs font-bold text-green-600 block mb-4 bg-white px-2 py-1 inline-block rounded border border-green-500 uppercase">Opsional
                        (Jika Ada)</span>
                    <div class="mt-2 flex justify-center relative h-12 mb-2">
                        @if ($file_akta)
                        <span
                            class="text-xs font-bold text-green-600 bg-white px-2 py-1 rounded border border-green-500">File
                            Dipilih: {{ $file_akta->getClientOriginalName() }}</span>
                        @elseif($existingAktaPath)
                        <span
                            class="text-xs font-bold text-blue-600 bg-white px-2 py-1 rounded border border-blue-500">File
                            Tersimpan</span>
                        @else
                        <span class="text-xs text-slate-600">Klik area ini untuk upload</span>
                        @endif
                    </div>
                    @if (empty($lockedDocs['akta']))
                        <input type="file" wire:model="file_akta" wire:key="akta_input"
                            class="absolute inset-0 w-full h-full opacity-0 cursor-pointer"
                            accept=".pdf,.jpg,.jpeg,.png">
                    @else
                        <p class="mt-2 inline-flex items-center gap-1.5 text-xs font-medium text-emerald-800">
                            <x-camaba.icon name="lock-closed" size="sm" />
                            Sudah valid dan terkunci.
                        </p>
                    @endif
                    @error('file_akta')
                    <span
                        class="validation-error text-red-600 font-bold text-xs block mt-2">{{ $message }}</span>
                    @enderror
                    <p class="text-[11px] text-slate-600 mt-2">Format: PDF/JPG/PNG. Maks 5 MB.</p>
                </div>

                <!-- Dokumen Kelulusan -->
                <div class="md:col-span-2 bg-blue-50 border border-slate-300 rounded-xl p-6 relative">
                    <div class="mb-4 @error('jenis_dokumen') has-error @enderror">
                        <label class="block text-sm font-bold text-slate-700 mb-2">Dokumen Kelulusan: *</label>
                        <div class="flex flex-col gap-3 sm:flex-row sm:gap-4">
                            <label
                                class="flex w-full cursor-pointer items-center gap-2 rounded border bg-white px-4 py-2 hover:border-slate-300 sm:w-auto"><input
                                    type="radio" wire:model.live="jenis_dokumen" value="ijazah"><span
                                    class="font-bold text-sm">Ijazah Asli</span></label>
                            <label
                                class="flex w-full cursor-pointer items-center gap-2 rounded border bg-white px-4 py-2 hover:border-slate-300 sm:w-auto"><input
                                    type="radio" wire:model.live="jenis_dokumen" value="skl"><span
                                    class="font-bold text-sm">SKL (Surat Keterangan Lulus)</span></label>
                        </div>
                        @error('jenis_dokumen')
                        <span
                            class="validation-error text-red-600 font-bold text-xs block mt-1">{{ $message }}</span>
                        @enderror
                    </div>

                    <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                        <div
                            class="bg-white border-2 border-slate-300 border-dashed rounded-xl p-4 text-center relative @error('ijazah') has-error @enderror">
                            <label class="block text-sm font-bold text-slate-700 mb-1">Upload
                                {{ $jenis_dokumen == 'skl' ? 'SKL' : 'Ijazah' }} *</label>
                            <span class="text-[10px] text-slate-500 block mb-2">PDF / JPG</span>
                            @if ($ijazah)
                            <div class="text-xs text-green-600 font-bold my-2">File OK:
                                {{ $ijazah->getClientOriginalName() }}
                            </div>
                            @elseif($existingIjazahPath)
                            <div class="text-xs text-blue-600 font-bold my-2">File Tersimpan</div>
                            @endif
                            @if (empty($lockedDocs['ijazah']))
                                <input type="file" wire:model="ijazah" wire:key="ijazah_input"
                                    class="absolute inset-0 w-full h-full opacity-0 cursor-pointer"
                                    accept=".pdf,.jpg,.jpeg,.png" />
                                <div class="mt-8 text-slate-500 text-xs">Klik untuk upload (PDF/JPG)</div>
                            @else
                                <p class="mt-4 inline-flex items-center gap-1.5 text-xs font-medium text-emerald-800">
                                    <x-camaba.icon name="lock-closed" size="sm" />
                                    Sudah valid dan terkunci.
                                </p>
                            @endif
                            @error('ijazah')
                            <span
                                class="validation-error text-red-600 font-bold text-xs block mt-1 bg-red-50 p-1 border border-red-200 rounded relative z-10">{{ $message }}</span>
                            @enderror
                            <p class="text-[11px] text-slate-600 mt-2">Format: PDF/JPG/PNG. Maks 5 MB.</p>
                        </div>

                        @if ($jenis_dokumen == 'ijazah')
                        <div
                            class="bg-white border-2 border-dashed border-red-400 bg-red-50 rounded-xl p-4 text-center relative @error('transkrip') has-error @enderror">
                            <label class="block text-sm font-bold text-slate-700 mb-1">Transkrip Nilai <span
                                    class="text-red-600 bg-red-100 px-1 rounded text-[10px]">Wajib</span></label>
                            <span class="text-[10px] text-slate-500 block mb-2">Halaman nilai di belakang
                                Ijazah</span>
                            @if ($transkrip)
                            <div class="text-xs text-green-600 font-bold my-2">File OK:
                                {{ $transkrip->getClientOriginalName() }}
                            </div>
                            @elseif($existingTranskripPath)
                            <div class="text-xs text-blue-600 font-bold my-2">File Tersimpan</div>
                            @endif
                            @if (empty($lockedDocs['transkrip']))
                                <input type="file" wire:model="transkrip" wire:key="transkrip_input"
                                    class="absolute inset-0 w-full h-full opacity-0 cursor-pointer"
                                    accept=".pdf,.jpg,.jpeg,.png" />
                                <div class="mt-8 text-slate-500 text-xs">Klik untuk upload (PDF/JPG)</div>
                            @else
                                <p class="mt-4 inline-flex items-center gap-1.5 text-xs font-medium text-emerald-800">
                                    <x-camaba.icon name="lock-closed" size="sm" />
                                    Sudah valid dan terkunci.
                                </p>
                            @endif
                            @error('transkrip')
                            <span
                                class="validation-error text-red-600 font-bold text-xs block mt-1 bg-red-100 p-1 border border-red-300 rounded relative z-10">{{ $message }}</span>
                            @enderror
                            <p class="text-[11px] text-slate-600 mt-2">Format: PDF/JPG/PNG. Maks 5 MB.</p>
                        </div>
                        @endif
                    </div>
                </div>
            </div>

            <div class="mt-8 flex flex-col-reverse md:flex-row justify-between items-center gap-3">
                <button wire:click="back(3)" wire:loading.attr="disabled"
                    class="w-full md:w-auto bg-white border-2 border-slate-300 font-bold py-3 px-6 rounded-lg hover:bg-slate-50 transition">Kembali</button>
                <button wire:click="validateStep4" wire:loading.attr="disabled"
                    class="w-full md:w-auto bg-brand-600 text-white font-semibold py-3 px-8 rounded-lg border-2 border-slate-300  transition-all flex items-center justify-center gap-2 disabled:opacity-70">
                    <span wire:loading.remove wire:target="validateStep4">Lanjut ke Review</span>
                    <span wire:loading wire:target="validateStep4">Memeriksa berkas...</span>
                </button>
            </div>
        </div>
        @endif

        <!-- ==================== STEP 5: REVIEW & KIRIM ==================== -->
        @if ($currentStep == 5)
        <div class=" space-y-6">
            <h2
                class="mb-2 text-lg font-semibold text-slate-900 md:text-xl">
                Langkah 5: Periksa &amp; Kirim
            </h2>
            <p class="text-sm text-slate-600">
                Periksa kembali data Anda. Gunakan tombol <strong>Ubah</strong> jika ada yang perlu diperbaiki.
            </p>

            @if ($errors->has('agreed'))
                <div class="flex items-start gap-3 rounded-xl border-2 border-red-300 bg-red-50 px-4 py-3 validation-error"
                    role="alert">
                    <x-camaba.icon name="exclamation-triangle" size="sm" class="mt-0.5 text-red-600" />
                    <p class="text-sm font-medium text-red-700">{{ $errors->first('agreed') }}</p>
                </div>
            @endif

            <!-- Ringkasan Biodata -->
            <section class="rounded-xl border-2 border-slate-300 bg-white p-4 md:p-5" aria-labelledby="review-biodata">
                <div class="mb-3 flex items-center justify-between gap-3 border-b-2 border-slate-100 pb-2">
                    <h3 id="review-biodata" class="text-sm font-semibold uppercase text-brand-700">Biodata</h3>
                    <button wire:click="back(1)" class="rounded-lg border-2 border-slate-300 bg-brand-600 px-3 py-1 text-xs font-semibold text-white">
                        Ubah
                    </button>
                </div>
                <dl class="grid grid-cols-1 gap-x-6 gap-y-2 text-sm sm:grid-cols-2">
                    <div><dt class="text-xs font-bold uppercase text-slate-500">Nama</dt><dd class="font-bold text-slate-900">{{ auth()->user()->name }}</dd></div>
                    <div><dt class="text-xs font-bold uppercase text-slate-500">Jalur Pendaftaran</dt><dd class="font-bold text-slate-900">{{ ucfirst($jalur_pendaftaran) }}</dd></div>
                    <div><dt class="text-xs font-bold uppercase text-slate-500">NISN</dt><dd class="font-bold text-slate-900">{{ $nisn ?: '-' }}</dd></div>
                    <div><dt class="text-xs font-bold uppercase text-slate-500">NIK</dt><dd class="font-bold text-slate-900">{{ $nik }}</dd></div>
                    <div><dt class="text-xs font-bold uppercase text-slate-500">Tempat, Tanggal Lahir</dt><dd class="font-bold text-slate-900">{{ $tempat_lahir }}, {{ $tgl_lahir ? \Illuminate\Support\Carbon::parse($tgl_lahir)->format('d/m/Y') : '-' }}</dd></div>
                    <div><dt class="text-xs font-bold uppercase text-slate-500">Jenis Kelamin</dt><dd class="font-bold text-slate-900">{{ $jenis_kelamin === 'L' ? 'Laki-laki' : ($jenis_kelamin === 'P' ? 'Perempuan' : '-') }}</dd></div>
                    <div><dt class="text-xs font-bold uppercase text-slate-500">Agama</dt><dd class="font-bold text-slate-900">{{ $agama ?: '-' }}</dd></div>
                    <div><dt class="text-xs font-bold uppercase text-slate-500">No. HP / WA</dt><dd class="font-bold text-slate-900">{{ $nomor_hp }}</dd></div>
                    <div class="sm:col-span-2"><dt class="text-xs font-bold uppercase text-slate-500">Alamat</dt><dd class="font-bold text-slate-900">{{ $alamat }}</dd></div>
                    <div><dt class="text-xs font-bold uppercase text-slate-500">Sumber Informasi</dt><dd class="font-bold text-slate-900">{{ $sumber_informasi ?: '-' }}</dd></div>
                    @if ($nama_referensi || $nomor_hp_referensi)
                        <div><dt class="text-xs font-bold uppercase text-slate-500">Pemberi Rekomendasi</dt><dd class="font-bold text-slate-900">{{ $nama_referensi ?: '-' }} @if($nomor_hp_referensi) &middot; {{ $nomor_hp_referensi }} @endif</dd></div>
                    @endif
                </dl>
            </section>

            <!-- Ringkasan Akademik -->
            <section class="rounded-xl border-2 border-slate-300 bg-white p-4 md:p-5" aria-labelledby="review-akademik">
                <div class="mb-3 flex items-center justify-between gap-3 border-b-2 border-slate-100 pb-2">
                    <h3 id="review-akademik" class="text-sm font-semibold uppercase text-brand-700">Data Akademik</h3>
                    <button wire:click="back(2)" class="rounded-lg border-2 border-slate-300 bg-brand-600 px-3 py-1 text-xs font-semibold text-white">
                        Ubah
                    </button>
                </div>
                <dl class="grid grid-cols-1 gap-x-6 gap-y-2 text-sm sm:grid-cols-2">
                    <div class="sm:col-span-2"><dt class="text-xs font-bold uppercase text-slate-500">Asal Sekolah</dt><dd class="font-bold text-slate-900">{{ $asal_sekolah }}</dd></div>
                    <div><dt class="text-xs font-bold uppercase text-slate-500">Tahun Lulus</dt><dd class="font-bold text-slate-900">{{ $tahun_lulus }}</dd></div>
                    <div><dt class="text-xs font-bold uppercase text-slate-500">Pilihan 1</dt><dd class="font-bold text-slate-900">{{ $pilihan_prodi_1 }}</dd></div>
                    <div><dt class="text-xs font-bold uppercase text-slate-500">Pilihan 2</dt><dd class="font-bold text-slate-900">{{ $pilihan_prodi_2 ?: '-' }}</dd></div>
                </dl>
            </section>

            <!-- Ringkasan Orang Tua -->
            <section class="rounded-xl border-2 border-slate-300 bg-white p-4 md:p-5" aria-labelledby="review-ortu">
                <div class="mb-3 flex items-center justify-between gap-3 border-b-2 border-slate-100 pb-2">
                    <h3 id="review-ortu" class="text-sm font-semibold uppercase text-brand-700">Data Orang Tua</h3>
                    <button wire:click="back(3)" class="rounded-lg border-2 border-slate-300 bg-brand-600 px-3 py-1 text-xs font-semibold text-white">
                        Ubah
                    </button>
                </div>
                <div class="grid grid-cols-1 gap-4 text-sm sm:grid-cols-2">
                    <dl class="space-y-1">
                        <dt class="text-xs font-semibold uppercase text-slate-500">Ayah</dt>
                        <dd class="font-bold text-slate-900">{{ $nama_ayah ?: '-' }} ({{ $status_ayah }})</dd>
                        <dd class="text-slate-700">NIK: {{ $nik_ayah ?: '-' }}</dd>
                        <dd class="text-slate-700">Pendidikan: {{ $pendidikan_ayah ?: '-' }}</dd>
                        <dd class="text-slate-700">Pekerjaan: {{ $pekerjaan_ayah ?: '-' }}</dd>
                    </dl>
                    <dl class="space-y-1">
                        <dt class="text-xs font-semibold uppercase text-slate-500">Ibu</dt>
                        <dd class="font-bold text-slate-900">{{ $nama_ibu ?: '-' }} ({{ $status_ibu }})</dd>
                        <dd class="text-slate-700">NIK: {{ $nik_ibu ?: '-' }}</dd>
                        <dd class="text-slate-700">Pendidikan: {{ $pendidikan_ibu ?: '-' }}</dd>
                        <dd class="text-slate-700">Pekerjaan: {{ $pekerjaan_ibu ?: '-' }}</dd>
                    </dl>
                </div>
            </section>

            <!-- Ringkasan Berkas -->
            <section class="rounded-xl border-2 border-slate-300 bg-white p-4 md:p-5" aria-labelledby="review-berkas">
                <div class="mb-3 flex items-center justify-between gap-3 border-b-2 border-slate-100 pb-2">
                    <h3 id="review-berkas" class="text-sm font-semibold uppercase text-brand-700">Berkas</h3>
                    <button wire:click="back(4)" class="rounded-lg border-2 border-slate-300 bg-brand-600 px-3 py-1 text-xs font-semibold text-white">
                        Ubah
                    </button>
                </div>
                <ul class="space-y-2 text-sm">
                    @php
                        $documents = [
                            'Pas Foto' => $foto || $existingFotoPath,
                            'KTP / KK' => $file_ktp || $existingKtpPath,
                            'Akta Kelahiran' => $file_akta || $existingAktaPath,
                            ($jenis_dokumen === 'skl' ? 'SKL' : 'Ijazah') => $ijazah || $existingIjazahPath,
                        ];
                        if ($jenis_dokumen === 'ijazah') {
                            $documents['Transkrip Nilai'] = $transkrip || $existingTranskripPath;
                        }
                        if ($jalur_pendaftaran === 'beasiswa') {
                            $documents['Dokumen Beasiswa'] = $file_beasiswa || $existingFileBeasiswaPath;
                        }
                    @endphp
                    @foreach ($documents as $label => $uploaded)
                        <li class="flex items-center justify-between gap-3 rounded-lg bg-slate-50 px-3 py-2">
                            <span class="font-bold text-slate-700">{{ $label }}</span>
                            @if ($uploaded)
                                <span class="rounded-full border border-green-300 bg-green-100 px-2 py-0.5 text-xs font-semibold text-green-700">Sudah diunggah</span>
                            @else
                                <span class="rounded-full border border-red-300 bg-red-100 px-2 py-0.5 text-xs font-semibold text-red-700">Belum ada</span>
                            @endif
                        </li>
                    @endforeach
                </ul>
            </section>

            <!-- Persetujuan -->
            <div class="rounded-xl border-2 border-slate-300 bg-brand-50 p-4 md:p-5">
                <label for="agreed" class="flex cursor-pointer items-start gap-3">
                    <input id="agreed" type="checkbox" wire:model.live="agreed"
                        @if ($errors->has('agreed')) aria-invalid="true" aria-describedby="agreed-error" @endif
                        class="mt-0.5 h-6 w-6 shrink-0 cursor-pointer rounded border-2 border-slate-300 text-brand-700 focus:ring-brand-600">
                    <span class="text-sm font-bold leading-relaxed text-slate-800">
                        Saya menyatakan bahwa seluruh data dan berkas yang saya isi adalah benar dan dapat
                        dipertanggungjawabkan.
                    </span>
                </label>
                @error('agreed')
                    <p id="agreed-error" class="mt-2 text-xs font-bold text-red-600">{{ $message }}</p>
                @enderror
            </div>

            <div class="mt-8 flex flex-col-reverse md:flex-row justify-between items-center gap-3">
                <button wire:click="back(4)" wire:loading.attr="disabled"
                    class="w-full md:w-auto bg-white border-2 border-slate-300 font-bold py-3 px-6 rounded-lg hover:bg-slate-50 transition">Kembali</button>
                <button type="button" @click="showConfirmModal = true" @if (! $agreed) disabled @endif
                    class="w-full md:w-auto {{ $agreed ? 'bg-brand-600 hover:bg-brand-700' : 'cursor-not-allowed bg-slate-300 opacity-60' }} text-white font-semibold py-3 px-8 rounded-lg border-2 border-slate-300  transition-all transform uppercase tracking-wider flex justify-center items-center gap-2 disabled:opacity-60">
                    Kirim Pendaftaran
                </button>
            </div>
            <p class="text-center text-xs text-slate-500">
                Setelah dikirim, data tidak dapat diubah. Pastikan Anda sudah memeriksa semuanya.
            </p>
        </div>
        @endif
    </div>

    <!-- MODAL KONFIRMASI -->
    <div x-show="showConfirmModal" x-cloak
        class="fixed inset-0 z-50 flex items-center justify-center bg-black/70 p-4 backdrop-blur-sm"
        role="dialog" aria-modal="true" aria-labelledby="confirm-title"
        x-transition:enter="transition ease-out duration-300" x-transition:enter-start="opacity-0 scale-90"
        x-transition:enter-end="opacity-100 scale-100" x-transition:leave="transition ease-in duration-200"
        x-transition:leave-start="opacity-100 scale-100" x-transition:leave-end="opacity-0 scale-90">
        <div
            class="bg-white border border-slate-300 rounded-2xl p-6 max-w-md w-full shadow-lg text-center relative">
            <div
                class="absolute -top-10 left-1/2 transform -translate-x-1/2 flex h-20 w-20 items-center justify-center rounded-full border border-brand-200 bg-brand-50 "
                aria-hidden="true">
                <svg class="h-10 w-10 text-brand-700" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                        d="M8.228 9c.549-1.165 2.03-2 3.772-2 2.21 0 4 1.343 4 3 0 1.4-1.278 2.575-3.006 2.907-.542.104-.994.54-.994 1.093m0 3h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                </svg>
            </div>
            <div class="mt-8">
                <h3 id="confirm-title" class="mb-2 text-xl font-semibold text-slate-900">Kirim pendaftaran?</h3>
                <p class="mb-6 text-sm text-slate-600">Pastikan data sudah benar. Data tidak bisa diubah setelah dikirim.</p>
                <div class="flex flex-col gap-3">
                    <!-- Button Submit: Tidak menutup modal manual, biarkan Livewire handle redirect/error -->
                    <button wire:click="submit" wire:loading.attr="disabled" wire:target="submit"
                        class="inline-flex min-h-[44px] w-full items-center justify-center gap-2 rounded-lg bg-brand-600 px-5 py-2.5 text-sm font-semibold text-white transition-colors hover:bg-brand-700 focus:outline-none focus-visible:ring-2 focus-visible:ring-brand-500 focus-visible:ring-offset-2 disabled:cursor-not-allowed disabled:opacity-60">
                        <span wire:loading.remove wire:target="submit">Ya, Kirim!</span>
                        <span wire:loading wire:target="submit">Menyimpan...</span>
                    </button>
                    <button type="button" @click="showConfirmModal = false"
                        class="w-full bg-white hover:bg-slate-100 text-slate-700 font-bold py-3 rounded-xl border-2 border-slate-300 transition-all uppercase">Cek Lagi</button>
                </div>
            </div>
        </div>
    </div>

</div>

<!-- SMART AUTO-SCROLL SCRIPT -->
<script>
    document.addEventListener('livewire:initialized', () => {
        const scrollToError = () => {
            const inputError = document.querySelector('.has-error');
            if (inputError) {
                const y = inputError.getBoundingClientRect().top + window.scrollY - 100;
                window.scrollTo({
                    top: y,
                    behavior: 'smooth'
                });
                inputError.classList.add('ring-4', 'ring-red-300', 'transition-all');
                setTimeout(() => inputError.classList.remove('ring-4', 'ring-red-300'), 2000);
                return true;
            }
            const textError = document.querySelector('.validation-error');
            if (textError) {
                textError.scrollIntoView({
                    behavior: 'smooth',
                    block: 'center'
                });
                return true;
            }
            return false;
        };

        Livewire.hook('request', ({
            fail
        }) => {
            fail(({
                status,
                preventDefault
            }) => {
                if (status === 422) {
                    window.dispatchEvent(new CustomEvent('validation-error'));
                    setTimeout(scrollToError, 200);
                }
            })
        });

        Livewire.hook('commit', ({
            component,
            commit,
            respond,
            succeed,
            fail
        }) => {
            succeed(({
                snapshot,
                effect
            }) => {
                setTimeout(() => {
                    if (scrollToError()) {
                        window.dispatchEvent(new CustomEvent('validation-error'));
                    }
                }, 200);
            })
        });
    });
</script>
