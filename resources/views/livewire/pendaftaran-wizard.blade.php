<div class="max-w-4xl mx-auto py-6 md:py-10 font-sans px-4 md:px-0" x-data="{ showConfirmModal: false }"
    @validation-error.window="showConfirmModal = false"
    @keydown.escape.window="showConfirmModal = false">

    <!-- DEV TOOL: AUTO FILL BUTTON (Hanya muncul di environment local) -->
    @if (app()->environment('local'))
    <button type="button" title="Klik untuk isi data dummy otomatis"
        class="fixed bottom-4 left-4 z-50 bg-gray-900 text-white px-4 py-3 rounded-full shadow-2xl border-2 border-yellow-400 font-bold text-xs flex items-center gap-2 opacity-75 hover:opacity-100 transition-opacity"
        @click="
                // STEP 1
                $wire.set('jalur_pendaftaran', 'reguler');
                $wire.set('nisn', '0051234567');
                $wire.set('nik', '5301012301050001');
                $wire.set('tempat_lahir', 'Tambolaka');
                $wire.set('tgl_lahir', '2005-05-20');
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
        <span>🛠️</span> AUTO-FILL FORM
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

    <!-- HEADER BRANDED -->
    <div class="text-center mb-8 md:mb-10 animate-fade-in-down">
        <!-- Logo Placeholder with Theme Color -->
        <div class="inline-block relative">
            <div class="absolute inset-0 bg-unmaris-yellow rounded-full blur-xl opacity-50"></div>
            <img src="{{ asset('images/logo.png') }}"
                onerror="this.src='https://ui-avatars.com/api/?name=UNMARIS&background=1e3a8a&color=facc15&size=128'"
                class="h-20 w-20 md:h-24 md:w-24 mx-auto relative z-10 drop-shadow-lg transform hover:scale-110 transition duration-300">
        </div>

        <h1 class="text-2xl md:text-4xl font-black text-unmaris-blue tracking-tight uppercase mt-4"
            style="text-shadow: 2px 2px 0px #FACC15;">
            PMB UNMARIS 2026
        </h1>
        <p
            class="text-unmaris-blue font-bold mt-2 text-sm md:text-lg bg-unmaris-yellow inline-block px-4 md:px-6 py-2 transform -rotate-1 border-2 border-unmaris-blue shadow-neo rounded-lg">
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

    <!-- PROGRESS BAR (Responsive) -->
    <div class="mb-8 md:mb-12 px-1 sm:px-4">
        <div class="relative">
            <div
                class="absolute left-0 top-1/2 transform -translate-y-1/2 w-full h-3 md:h-4 bg-gray-200 border-2 border-unmaris-blue rounded-full z-0">
            </div>
            <div class="bg-unmaris-blue h-3 md:h-4 absolute left-0 top-1/2 transform -translate-y-1/2 border-y-2 border-l-2 border-unmaris-blue rounded-l-full transition-all duration-500 ease-out z-0"
                style="width: {{ (($currentStep - 1) / ($totalSteps - 1)) * 100 }}%"></div>

            <div class="relative z-10 flex justify-between w-full">
                @foreach ($stepLabels as $stepNumber => $stepLabel)
                    <div class="flex flex-col items-center {{ $currentStep === $stepNumber ? 'font-black' : '' }}"
                        @if ($currentStep === $stepNumber) aria-current="step" @endif>
                        <div
                            class="{{ $currentStep >= $stepNumber ? 'bg-unmaris-yellow text-unmaris-blue translate-x-[-2px] translate-y-[-2px] shadow-neo' : 'bg-white text-gray-400' }} w-9 h-9 sm:w-11 sm:h-11 border-2 border-unmaris-blue rounded-xl flex items-center justify-center font-black text-base sm:text-lg z-10 transition-all duration-200">
                            {{ $stepNumber }}
                        </div>
                        <span
                            class="mt-2 md:mt-3 hidden sm:block font-bold text-[10px] md:text-xs uppercase bg-white text-unmaris-blue border-2 border-unmaris-blue px-2 py-1 shadow-neo-sm rounded">
                            {{ $stepLabel }}
                        </span>
                    </div>
                @endforeach
            </div>
        </div>

        <p class="mt-3 text-center text-[11px] font-bold uppercase tracking-wider text-unmaris-blue sm:hidden">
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
                <p class="text-sm font-black text-red-800">Pendaftaran belum terkirim</p>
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
                <p class="text-sm font-black text-amber-900">Mode perbaikan</p>
                <p class="mt-1 text-sm leading-relaxed text-amber-800">
                    Perbaiki data atau dokumen yang ditolak, lalu kirim ulang pendaftaran Anda.
                </p>
            </div>
        </div>
    @endif

    <!-- MAIN CARD -->
    <div class="bg-white p-5 md:p-8 border-4 border-unmaris-blue shadow-neo-lg rounded-3xl relative overflow-hidden">

        <div class="mb-6">
            <span class="text-xs font-bold text-red-500 bg-red-50 px-2 py-1 rounded border border-red-200">(*) Wajib
                Diisi</span>
        </div>

        <!-- ==================== STEP 1 ==================== -->
        @if ($currentStep == 1)
        <div class="animate-fade-in-up space-y-6">
            <!-- ... existing step 1 content ... -->
            <h2
                class="text-lg md:text-2xl font-black mb-6 text-unmaris-blue uppercase bg-unmaris-yellow inline-block px-3 md:px-4 py-2 border-2 border-unmaris-blue transform -rotate-1 shadow-neo">
                Langkah 1: Identitas & Jalur
            </h2>

            <div class="bg-red-50 border-l-4 border-red-500 p-4 rounded-r-lg">
                <p class="text-sm font-black text-red-700">PENTING: Data Nama, Tempat, dan Tanggal Lahir WAJIB
                    SESUAI DENGAN IJAZAH.</p>
            </div>

            <!-- Fields Step 1 -->
            <div class="space-y-4">
                <div class="@error('jalur_pendaftaran') has-error @enderror">
                    <label class="block text-sm font-black text-unmaris-blue mb-2 uppercase">Jalur Pendaftaran
                        *</label>
                    <select wire:model.live="jalur_pendaftaran"
                        class="w-full bg-white border-2 border-unmaris-blue rounded-lg py-3 px-4 font-bold cursor-pointer text-unmaris-blue text-sm md:text-base focus:shadow-neo transition-all">
                        <option value="reguler">🔥 Reguler (Umum)</option>
                        <option value="pindahan">🔄 Ekstensi</option>
                    </select>
                </div>

                @if ($jalur_pendaftaran == 'beasiswa')
                <div
                    class="bg-yellow-100 p-4 border-2 border-yellow-500 rounded-lg @error('scholarship_id') has-error @enderror">
                    <label class="block text-sm font-black text-yellow-900 mb-2">Pilih Program Beasiswa
                        *</label>
                    <select wire:model="scholarship_id"
                        class="w-full bg-white border-2 border-yellow-600 rounded-lg py-3 px-4 font-bold text-gray-800">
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
                        <label for="nisn" class="block text-sm font-bold text-unmaris-blue mb-1">
                            NISN <span class="font-medium text-slate-500">(Opsional)</span>
                        </label>
                        <input id="nisn" type="text" inputmode="numeric" maxlength="10" wire:model="nisn"
                            placeholder="10 digit NISN"
                            @if ($errors->has('nisn')) aria-invalid="true" aria-describedby="nisn-error" @endif
                            class="w-full bg-gray-50 border-2 border-unmaris-blue rounded-lg py-3 px-4 font-medium text-unmaris-blue text-sm">
                        <p class="mt-1 text-xs text-slate-500">Nomor Induk Siswa Nasional. Kosongkan jika belum tersedia.</p>
                        @error('nisn')
                        <span id="nisn-error"
                            class="validation-error text-red-600 font-bold text-xs mt-1 block">{{ $message }}</span>
                        @enderror
                    </div>
                    @endif

                    <div class="@error('nik') has-error @enderror">
                        <label for="nik" class="block text-sm font-bold text-unmaris-blue mb-1">NIK (KTP) *</label>
                        <input id="nik" type="text" inputmode="numeric" maxlength="16" wire:model="nik"
                            placeholder="16 angka sesuai KTP"
                            @if ($errors->has('nik')) aria-invalid="true" aria-describedby="nik-error" @endif
                            class="w-full bg-gray-50 border-2 border-unmaris-blue rounded-lg py-3 px-4 font-medium text-unmaris-blue text-sm">
                        <p class="mt-1 text-xs text-slate-500">Tepat 16 angka, sesuai KTP/KK.</p>
                        @error('nik')
                        <span id="nik-error"
                            class="validation-error text-red-600 font-bold text-xs mt-1 block">{{ $message }}</span>
                        @enderror
                    </div>
                    <div class="@error('tempat_lahir') has-error @enderror">
                        <label for="tempat_lahir" class="block text-sm font-bold text-unmaris-blue mb-1">Tempat Lahir *</label>
                        <input id="tempat_lahir" type="text" wire:model="tempat_lahir"
                            placeholder="Contoh: Tambolaka"
                            @if ($errors->has('tempat_lahir')) aria-invalid="true" aria-describedby="tempat-lahir-error" @endif
                            class="w-full bg-gray-50 border-2 border-unmaris-blue rounded-lg py-3 px-4 font-medium text-unmaris-blue text-sm">
                        <p class="mt-1 text-xs text-slate-500">Sesuai ijazah/akta kelahiran.</p>
                        @error('tempat_lahir')
                        <span id="tempat-lahir-error"
                            class="validation-error text-red-600 font-bold text-xs mt-1 block">{{ $message }}</span>
                        @enderror
                    </div>
                    <div class="@error('tgl_lahir') has-error @enderror">
                        <label for="tgl_lahir" class="block text-sm font-bold text-unmaris-blue mb-1">Tanggal Lahir *</label>
                        <input id="tgl_lahir" type="date" wire:model="tgl_lahir"
                            min="{{ now()->subYears(60)->toDateString() }}"
                            max="{{ now()->subYears(15)->toDateString() }}"
                            @if ($errors->has('tgl_lahir')) aria-invalid="true" aria-describedby="tgl-lahir-error" @endif
                            class="w-full bg-gray-50 border-2 border-unmaris-blue rounded-lg py-3 px-4 font-medium text-unmaris-blue text-sm">
                        <p class="mt-1 text-xs text-slate-500">Calon mahasiswa minimal berusia 15 tahun.</p>
                        <p class="mt-1 text-[10px] text-slate-500">Isi sesuai tanggal lahir yang tercantum pada ijazah atau Kartu Keluarga (KK).</p>
                    </div>

                    <!-- Preview Tanggal Lahir -->
                    <div class="mt-3">
                        <label class="block text-sm font-bold text-unmaris-blue mb-1">Preview Tanggal Lahir</label>
                        <input type="text" readonly
                            class="bg-white border border-unmaris-blue rounded-lg py-2 px-4 text-sm font-medium text-unmaris-blue"
                            id="tgl_lahir-preview"
                            value="{{ \Illuminate\Support\Carbon::parse($tgl_lahir)->format('d F Y') ?? '-' }}">
                    </div>

                    @error('tgl_lahir')
                    <span id="tgl-lahir-error"
                        class="validation-error text-red-600 font-bold text-xs mt-1 block">{{ $message }}</span>
                    @enderror

                    <script>
                        document.getElementById('tgl_lahir').addEventListener('change', function() {
                            const preview = document.getElementById('tgl_lahir-preview');
                            if (this.value) {
                                const date = new Date(this.value);
                                if (!isNaN(date)) {
                                    const options = { day: 'numeric', month: 'long', year: 'numeric' };
                                    preview.value = date.toLocaleDateString('id-ID', options);
                                } else {
                                    preview.value = '';
                                }
                            } else {
                                preview.value = '-';
                            }
                        });
                    </script>
                    <div class="@error('jenis_kelamin') has-error @enderror">
                        <label for="jenis_kelamin" class="block text-sm font-bold text-unmaris-blue mb-1">Jenis Kelamin *</label>
                        <select id="jenis_kelamin" wire:model="jenis_kelamin"
                            @if ($errors->has('jenis_kelamin')) aria-invalid="true" aria-describedby="jenis-kelamin-error" @endif
                            class="w-full bg-gray-50 border-2 border-unmaris-blue rounded-lg py-3 px-4 font-medium text-unmaris-blue text-sm">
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
                        <label for="agama" class="block text-sm font-bold text-unmaris-blue mb-1">Agama *</label>
                        <select id="agama" wire:model="agama"
                            @if ($errors->has('agama')) aria-invalid="true" aria-describedby="agama-error" @endif
                            class="w-full bg-gray-50 border-2 border-unmaris-blue rounded-lg py-3 px-4 font-medium text-unmaris-blue text-sm">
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
                        <label for="nomor_hp" class="block text-sm font-bold text-unmaris-blue mb-1">No. HP / WA *</label>
                        <input id="nomor_hp" type="tel" inputmode="tel" maxlength="15" wire:model="nomor_hp"
                            placeholder="08xxxxxxxxxx"
                            @if ($errors->has('nomor_hp')) aria-invalid="true" aria-describedby="nomor-hp-error" @endif
                            class="w-full bg-gray-50 border-2 border-unmaris-blue rounded-lg py-3 px-4 font-medium text-unmaris-blue text-sm">
                        <p class="mt-1 text-xs text-slate-500">Nomor aktif WhatsApp, 10-15 angka. Format +62 otomatis disesuaikan.</p>
                        @error('nomor_hp')
                        <span id="nomor-hp-error"
                            class="validation-error text-red-600 font-bold text-xs mt-1 block">{{ $message }}</span>
                        @enderror
                    </div>
                    <div class="md:col-span-2 @error('alamat') has-error @enderror">
                        <label for="alamat" class="block text-sm font-bold text-unmaris-blue mb-1">Alamat Lengkap (Sesuai KTP)
                            *</label>
                        <textarea id="alamat" wire:model="alamat" rows="3"
                            placeholder="Jalan, RT/RW, kelurahan, kecamatan, kabupaten/kota"
                            @if ($errors->has('alamat')) aria-invalid="true" aria-describedby="alamat-error" @endif
                            class="w-full bg-gray-50 border-2 border-unmaris-blue rounded-lg py-3 px-4 font-medium text-unmaris-blue text-sm"></textarea>
                        <p class="mt-1 text-xs text-slate-500">Tulis alamat lengkap agar kartu ujian dan data akademik tidak salah.</p>
                        @error('alamat')
                        <span id="alamat-error"
                            class="validation-error text-red-600 font-bold text-xs mt-1 block">{{ $message }}</span>
                        @enderror
                    </div>
                </div>
                <!-- REFERRAL SECTION -->
                <div class="md:col-span-2 border-t-2 border-dashed border-unmaris-blue my-4 pt-4">
                    <h3 class="font-black text-unmaris-blue text-sm uppercase mb-4">📢 Sumber Informasi</h3>

                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                        <div class="@error('sumber_informasi') has-error @enderror">
                            <label class="block text-sm font-bold text-unmaris-blue mb-1">Tahu UNMARIS dari mana?
                                *</label>
                            <select wire:model.live="sumber_informasi"
                                class="w-full bg-white border-2 border-unmaris-blue rounded-lg py-3 px-4 font-bold cursor-pointer text-unmaris-blue text-sm">
                                <option value="">-- Pilih Sumber --</option>
                                <option value="brosur">📄 Brosur / Baliho</option>
                                <option value="medsos">📱 Media Sosial</option>
                                <option value="sekolah">🏫 Sosialisasi Sekolah</option>
                                <option value="mahasiswa">🎓 Mahasiswa Aktif UNMARIS</option>
                                <option value="alumni">🎓 Alumni</option>
                                <option value="dosen">👨‍🏫 Dosen / Staf UNMARIS</option>
                                <option value="kerabat">👥 Keluarga / Teman Lainnya</option>
                            </select>
                            @error('sumber_informasi')
                            <span
                                class="validation-error text-red-600 font-bold text-xs mt-1 block">{{ $message }}</span>
                            @enderror
                        </div>

                        <!-- Input Nama & HP Perekomendasi (Muncul Dinamis) -->
                        @if (in_array($sumber_informasi, ['mahasiswa', 'alumni', 'dosen', 'kerabat']))
                        <div
                            class="col-span-1 md:col-span-2 bg-green-50 p-4 rounded-lg border border-green-300 animate-fade-in-down">
                            <h4 class="font-bold text-green-800 text-sm mb-3 flex items-center gap-2">
                                <span>🤝</span> Data Pemberi Rekomendasi
                            </h4>

                            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                                <div class="@error('nama_referensi') has-error @enderror">
                                    <label for="nama_referensi" class="block text-xs font-bold text-green-700 mb-1">
                                        Nama Lengkap Pemberi Rekomendasi *
                                    </label>
                                    <input id="nama_referensi" type="text" wire:model="nama_referensi"
                                        placeholder="Contoh: Pak Budi Santoso"
                                        @if ($errors->has('nama_referensi')) aria-invalid="true" aria-describedby="nama-referensi-error" @endif
                                        class="w-full bg-white border-2 border-green-400 rounded-lg py-2 px-3 font-bold text-sm focus:ring-green-500 focus:border-green-600">
                                    @error('nama_referensi')
                                    <span id="nama-referensi-error"
                                        class="validation-error text-red-600 font-bold text-xs mt-1 block">{{ $message }}</span>
                                    @enderror
                                </div>

                                <div class="@error('nomor_hp_referensi') has-error @enderror">
                                    <label for="nomor_hp_referensi" class="block text-xs font-bold text-green-700 mb-1">
                                        Nomor WA Pemberi Rekomendasi * <span
                                            class="text-green-600 font-normal">(untuk verifikasi reward)</span>
                                    </label>
                                    <input id="nomor_hp_referensi" type="tel" inputmode="tel" maxlength="15"
                                        wire:model="nomor_hp_referensi" placeholder="08xxxxxxxxxx"
                                        @if ($errors->has('nomor_hp_referensi')) aria-invalid="true" aria-describedby="nomor-hp-referensi-error" @endif
                                        class="w-full bg-white border-2 border-green-400 rounded-lg py-2 px-3 font-bold text-sm focus:ring-green-500 focus:border-green-600">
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
                            class="w-full md:w-auto bg-unmaris-yellow hover:bg-yellow-400 text-unmaris-blue font-black py-3 px-8 rounded-lg border-2 border-unmaris-blue shadow-neo hover:shadow-neo-hover transition-all transform uppercase tracking-wider flex items-center justify-center gap-2">
                            <span wire:loading.remove wire:target="validateStep1">Lanjut ke Akademik 👉</span>
                            <span wire:loading wire:target="validateStep1">Memproses... ⏳</span>
                        </button>
                    </div>
                </div>
            </div>
        </div>
        @endif

        <!-- ==================== STEP 2 ==================== -->
        @if ($currentStep == 2)
        <div class="animate-fade-in-up space-y-6">
            <h2
                class="text-lg md:text-2xl font-black mb-6 text-white uppercase bg-unmaris-blue inline-block px-3 md:px-4 py-2 border-2 border-unmaris-blue transform rotate-1 shadow-neo">
                Langkah 2: Data Akademik
            </h2>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <div class="md:col-span-2 @error('asal_sekolah') has-error @enderror">
                    <label for="asal_sekolah" class="block text-sm font-bold text-unmaris-blue mb-1">Nama Asal Sekolah *</label>
                    <input id="asal_sekolah" type="text" wire:model="asal_sekolah"
                        placeholder="Contoh: SMA Negeri 1 Tambolaka"
                        @if ($errors->has('asal_sekolah')) aria-invalid="true" aria-describedby="asal-sekolah-error" @endif
                        class="w-full bg-gray-50 border-2 border-unmaris-blue rounded-lg py-3 px-4 font-medium text-unmaris-blue text-sm">
                    <p class="mt-1 text-xs text-slate-500">Tulis nama lengkap sekolah, bukan singkatan.</p>
                    @error('asal_sekolah')
                    <span id="asal-sekolah-error" class="validation-error text-red-600 text-xs font-bold block">{{ $message }}</span>
                    @enderror
                </div>
                <div class="@error('tahun_lulus') has-error @enderror">
                    <label for="tahun_lulus" class="block text-sm font-bold text-unmaris-blue mb-1">Tahun Lulus *</label>
                    <input id="tahun_lulus" type="text" inputmode="numeric" maxlength="4" wire:model="tahun_lulus"
                        placeholder="Contoh: 2024"
                        @if ($errors->has('tahun_lulus')) aria-invalid="true" aria-describedby="tahun-lulus-error" @endif
                        class="w-full bg-gray-50 border-2 border-unmaris-blue rounded-lg py-3 px-4 font-medium text-unmaris-blue text-sm">
                    <p class="mt-1 text-xs text-slate-500">4 angka tahun kelulusan SMA/SMK/MA.</p>
                    @error('tahun_lulus')
                    <span id="tahun-lulus-error" class="validation-error text-red-600 text-xs font-bold block">{{ $message }}</span>
                    @enderror
                </div>

                <div class="md:col-span-2 bg-blue-50 p-4 border-2 border-unmaris-blue rounded-xl space-y-4">
                    <div class="@error('pilihan_prodi_1') has-error @enderror">
                        <label for="pilihan_prodi_1" class="block text-sm font-black text-unmaris-blue mb-2 uppercase">Pilihan 1 (Utama)
                            *</label>
                        <select id="pilihan_prodi_1" wire:model.live="pilihan_prodi_1"
                            @if ($errors->has('pilihan_prodi_1')) aria-invalid="true" aria-describedby="pilihan-prodi-1-error" @endif
                            class="w-full bg-white border-2 border-unmaris-blue rounded-lg py-3 px-4 font-bold cursor-pointer text-unmaris-blue">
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
                        <label for="pilihan_prodi_2" class="block text-sm font-black text-unmaris-blue mb-2 uppercase">Pilihan 2 (Wajib)
                            *</label>
                        <select id="pilihan_prodi_2" wire:model="pilihan_prodi_2"
                            @if ($errors->has('pilihan_prodi_2')) aria-invalid="true" aria-describedby="pilihan-prodi-2-error" @endif
                            class="w-full bg-white border-2 border-unmaris-blue rounded-lg py-3 px-4 font-bold cursor-pointer text-unmaris-blue text-sm">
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
                        <p class="text-xs text-gray-500 mt-1">Pilihan kedua digunakan jika kuota pilihan utama penuh. Tidak boleh sama dengan pilihan 1.</p>
                    </div>
                </div>
            </div>

            <div class="mt-8 flex flex-col-reverse md:flex-row justify-between gap-3">
                <button wire:click="back(1)" wire:loading.attr="disabled"
                    class="w-full md:w-auto bg-white border-2 border-unmaris-blue font-bold py-3 px-6 rounded-lg hover:bg-slate-50 transition">Kembali</button>
                <button wire:click="validateStep2" wire:loading.attr="disabled"
                    class="w-full md:w-auto bg-unmaris-yellow text-unmaris-blue font-black py-3 px-8 rounded-lg border-2 border-unmaris-blue shadow-neo hover:shadow-neo-hover transition-all flex items-center justify-center gap-2 disabled:opacity-70">
                    <span wire:loading.remove wire:target="validateStep2">Lanjut ke Data Ortu</span>
                    <span wire:loading wire:target="validateStep2">Memproses...</span>
                </button>
            </div>
        </div>
        @endif

        <!-- ==================== STEP 3: DATA ORANG TUA ==================== -->
        @if ($currentStep == 3)
        <div class="animate-fade-in-up space-y-6">

            <h2
                class="text-lg md:text-2xl font-black mb-6 text-white uppercase bg-green-600 inline-block px-3 md:px-4 py-2 border-2 border-unmaris-blue transform rotate-1 shadow-neo">
                Langkah 3: Data Orang Tua
            </h2>

            <div class="bg-green-50 p-4 md:p-6 border-2 border-unmaris-blue border-dashed rounded-xl space-y-6">
                <div class="flex items-start gap-3 border-b-2 border-green-200 pb-3">
                    <div class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl border-2 border-unmaris-blue bg-white text-green-700">
                        <svg class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke="currentColor" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                d="M17 20h5v-2a4 4 0 00-3-3.87M9 20H4v-2a4 4 0 013-3.87m6-1.13a4 4 0 10-4-4 4 4 0 004 4zm6-4a3 3 0 11-3-3m6 11v-2a4 4 0 00-3-3.87" />
                        </svg>
                    </div>
                    <div>
                        <h3 class="font-black text-unmaris-green text-lg uppercase">Data Lengkap Orang Tua</h3>
                        <p class="text-xs font-bold text-green-700">Diperlukan untuk pengajuan beasiswa dan laporan PDDikti.</p>
                    </div>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-2 gap-5 md:gap-8">
                    <div class="space-y-4 rounded-xl border-2 border-green-200 bg-white p-4" x-data="{ statusAyah: @entangle('status_ayah').live }">
                        <h4 class="inline-block rounded border border-unmaris-blue bg-blue-50 px-3 py-1 text-xs font-black uppercase text-unmaris-blue">Data Ayah Kandung</h4>

                        <div class="@error('nama_ayah') has-error @enderror">
                            <label for="nama_ayah" class="block text-xs font-bold text-gray-700 mb-1">Nama Ayah (Sesuai KK) *</label>
                            <input id="nama_ayah" type="text" wire:model="nama_ayah" placeholder="Nama lengkap ayah"
                                @if ($errors->has('nama_ayah')) aria-invalid="true" aria-describedby="nama-ayah-error" @endif
                                class="w-full border-2 border-unmaris-blue rounded-lg px-3 py-2.5 text-sm focus:ring-unmaris-blue">
                            @error('nama_ayah') <span id="nama-ayah-error" class="validation-error text-red-600 text-xs font-bold">{{ $message }}</span> @enderror
                        </div>

                        <div class="@error('status_ayah') has-error @enderror">
                            <label for="status_ayah" class="block text-xs font-bold text-gray-700 mb-1">Status Ayah *</label>
                            <select id="status_ayah" wire:model="status_ayah"
                                @if ($errors->has('status_ayah')) aria-invalid="true" aria-describedby="status-ayah-error" @endif
                                class="w-full border-2 border-unmaris-blue rounded-lg px-3 py-2.5 text-sm font-bold">
                                <option value="Hidup">Masih Hidup</option>
                                <option value="Meninggal">Sudah Meninggal</option>
                            </select>
                            @error('status_ayah') <span id="status-ayah-error" class="validation-error text-red-600 text-xs font-bold">{{ $message }}</span> @enderror
                        </div>

                        <div x-show="statusAyah === 'Hidup'" x-transition class="space-y-4">
                            <div class="@error('nik_ayah') has-error @enderror">
                                <label for="nik_ayah" class="block text-xs font-bold text-gray-700 mb-1">NIK Ayah (16 Digit) *</label>
                                <input id="nik_ayah" type="text" inputmode="numeric" maxlength="16" wire:model="nik_ayah" placeholder="16 angka sesuai KTP"
                                    @if ($errors->has('nik_ayah')) aria-invalid="true" aria-describedby="nik-ayah-error" @endif
                                    class="w-full border-2 border-unmaris-blue rounded-lg px-3 py-2.5 text-sm font-mono tracking-wider focus:ring-unmaris-blue">
                                @error('nik_ayah') <span id="nik-ayah-error" class="validation-error text-red-600 text-xs font-bold">{{ $message }}</span> @enderror
                            </div>
                            <div class="@error('pendidikan_ayah') has-error @enderror">
                                <label for="pendidikan_ayah" class="block text-xs font-bold text-gray-700 mb-1">Pendidikan Terakhir *</label>
                                <select id="pendidikan_ayah" wire:model="pendidikan_ayah"
                                    @if ($errors->has('pendidikan_ayah')) aria-invalid="true" aria-describedby="pendidikan-ayah-error" @endif
                                    class="w-full border-2 border-unmaris-blue rounded-lg px-3 py-2.5 text-sm">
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
                                <label for="pekerjaan_ayah" class="block text-xs font-bold text-gray-700 mb-1">Pekerjaan Utama *</label>
                                <input id="pekerjaan_ayah" type="text" wire:model="pekerjaan_ayah" placeholder="Contoh: Petani, PNS, Wiraswasta"
                                    @if ($errors->has('pekerjaan_ayah')) aria-invalid="true" aria-describedby="pekerjaan-ayah-error" @endif
                                    class="w-full border-2 border-unmaris-blue rounded-lg px-3 py-2.5 text-sm">
                                @error('pekerjaan_ayah') <span id="pekerjaan-ayah-error" class="validation-error text-red-600 text-xs font-bold">{{ $message }}</span> @enderror
                            </div>
                        </div>
                    </div>

                    <div class="space-y-4 rounded-xl border-2 border-green-200 bg-white p-4" x-data="{ statusIbu: @entangle('status_ibu').live }">
                        <h4 class="inline-block rounded border border-unmaris-blue bg-blue-50 px-3 py-1 text-xs font-black uppercase text-unmaris-blue">Data Ibu Kandung</h4>

                        <div class="@error('nama_ibu') has-error @enderror">
                            <label for="nama_ibu" class="block text-xs font-bold text-gray-700 mb-1">Nama Ibu Kandung (Sesuai KK) *</label>
                            <input id="nama_ibu" type="text" wire:model="nama_ibu" placeholder="Nama lengkap ibu"
                                @if ($errors->has('nama_ibu')) aria-invalid="true" aria-describedby="nama-ibu-error" @endif
                                class="w-full border-2 border-unmaris-blue rounded-lg px-3 py-2.5 text-sm focus:ring-unmaris-blue">
                            @error('nama_ibu') <span id="nama-ibu-error" class="validation-error text-red-600 text-xs font-bold">{{ $message }}</span> @enderror
                        </div>

                        <div class="@error('status_ibu') has-error @enderror">
                            <label for="status_ibu" class="block text-xs font-bold text-gray-700 mb-1">Status Ibu *</label>
                            <select id="status_ibu" wire:model="status_ibu"
                                @if ($errors->has('status_ibu')) aria-invalid="true" aria-describedby="status-ibu-error" @endif
                                class="w-full border-2 border-unmaris-blue rounded-lg px-3 py-2.5 text-sm font-bold">
                                <option value="Hidup">Masih Hidup</option>
                                <option value="Meninggal">Sudah Meninggal</option>
                            </select>
                            @error('status_ibu') <span id="status-ibu-error" class="validation-error text-red-600 text-xs font-bold">{{ $message }}</span> @enderror
                        </div>

                        <div x-show="statusIbu === 'Hidup'" x-transition class="space-y-4">
                            <div class="@error('nik_ibu') has-error @enderror">
                                <label for="nik_ibu" class="block text-xs font-bold text-gray-700 mb-1">NIK Ibu (16 Digit) *</label>
                                <input id="nik_ibu" type="text" inputmode="numeric" maxlength="16" wire:model="nik_ibu" placeholder="16 angka sesuai KTP"
                                    @if ($errors->has('nik_ibu')) aria-invalid="true" aria-describedby="nik-ibu-error" @endif
                                    class="w-full border-2 border-unmaris-blue rounded-lg px-3 py-2.5 text-sm font-mono tracking-wider focus:ring-unmaris-blue">
                                @error('nik_ibu') <span id="nik-ibu-error" class="validation-error text-red-600 text-xs font-bold">{{ $message }}</span> @enderror
                            </div>
                            <div class="@error('pendidikan_ibu') has-error @enderror">
                                <label for="pendidikan_ibu" class="block text-xs font-bold text-gray-700 mb-1">Pendidikan Terakhir *</label>
                                <select id="pendidikan_ibu" wire:model="pendidikan_ibu"
                                    @if ($errors->has('pendidikan_ibu')) aria-invalid="true" aria-describedby="pendidikan-ibu-error" @endif
                                    class="w-full border-2 border-unmaris-blue rounded-lg px-3 py-2.5 text-sm">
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
                                <label for="pekerjaan_ibu" class="block text-xs font-bold text-gray-700 mb-1">Pekerjaan Utama *</label>
                                <input id="pekerjaan_ibu" type="text" wire:model="pekerjaan_ibu" placeholder="Contoh: Ibu Rumah Tangga, PNS"
                                    @if ($errors->has('pekerjaan_ibu')) aria-invalid="true" aria-describedby="pekerjaan-ibu-error" @endif
                                    class="w-full border-2 border-unmaris-blue rounded-lg px-3 py-2.5 text-sm">
                                @error('pekerjaan_ibu') <span id="pekerjaan-ibu-error" class="validation-error text-red-600 text-xs font-bold">{{ $message }}</span> @enderror
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="mt-8 flex flex-col-reverse md:flex-row justify-between gap-3">
                <button wire:click="back(2)" wire:loading.attr="disabled"
                    class="w-full md:w-auto bg-white border-2 border-unmaris-blue font-bold py-3 px-6 rounded-lg hover:bg-slate-50 transition">Kembali</button>
                <button wire:click="validateStep3" wire:loading.attr="disabled"
                    class="w-full md:w-auto bg-unmaris-yellow text-unmaris-blue font-black py-3 px-8 rounded-lg border-2 border-unmaris-blue shadow-neo hover:shadow-neo-hover transition-all flex items-center justify-center gap-2 disabled:opacity-70">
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
            class="animate-fade-in-up space-y-6">

            <h2
                class="text-lg md:text-2xl font-black mb-6 text-white uppercase bg-unmaris-green inline-block px-3 md:px-4 py-2 border-2 border-unmaris-blue transform rotate-1 shadow-neo">
                Langkah 4: Unggah Berkas
            </h2>

            <div x-show="uploadError" x-cloak
                class="flex items-start gap-3 rounded-xl border-2 border-red-300 bg-red-50 px-4 py-3"
                role="alert" aria-live="assertive">
                <svg class="mt-0.5 h-5 w-5 shrink-0 text-red-600" fill="none" viewBox="0 0 24 24" stroke="currentColor"
                    aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                        d="M12 8v4m0 4h.01M12 3l9 18H3L12 3z" />
                </svg>
                <div>
                    <p class="text-sm font-black text-red-800">Upload gagal</p>
                    <p class="mt-1 text-sm leading-relaxed text-red-700" x-text="uploadError"></p>
                </div>
            </div>

            <div x-show="uploading"
                class="fixed top-0 left-0 w-full z-50 bg-black/80 flex items-center justify-center h-full">
                <div class="bg-white p-6 rounded-xl w-64 text-center">
                    <div class="mb-2 font-bold text-unmaris-blue animate-pulse">Mengunggah... <span
                            x-text="progress + '%'"></span></div>
                    <div class="w-full bg-gray-200 rounded-full h-4">
                        <div class="bg-green-500 h-4 rounded-full transition-all duration-300"
                            :style="'width: ' + progress + '%'"></div>
                    </div>
                    <p class="text-xs text-gray-500 mt-2">Mohon tunggu, jangan refresh halaman.</p>
                </div>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                @if ($jalur_pendaftaran == 'beasiswa')
                <div
                    class="md:col-span-2 bg-yellow-100 p-6 border-4 border-yellow-500 rounded-xl relative shadow-sm @error('file_beasiswa') has-error @enderror">
                    <label class="block text-lg font-black text-yellow-900 mb-1">Upload Berkas Beasiswa *</label>
                    <p class="text-xs font-bold text-yellow-800 mb-4">Gabungan KIP/SKTM/Rapor (PDF, Max 5MB)</p>
                    <input type="file" wire:model="file_beasiswa" wire:key="beasiswa_input"
                        class="block w-full text-sm text-gray-500 file:mr-4 file:py-2 file:px-4 file:rounded-full file:border-0 file:text-sm file:font-semibold file:bg-yellow-50 file:text-yellow-700 hover:file:bg-yellow-100 transition" />
                    @error('file_beasiswa')
                    <span class="validation-error text-red-600 font-bold text-xs mt-1 block bg-red-50 p-1 border border-red-200 rounded text-center">{{ $message }}</span>
                    @enderror
                </div>
                @endif

                <div
                    class="bg-white border-2 border-unmaris-blue rounded-xl p-6 text-center hover:bg-yellow-50 transition shadow-neo group relative @error('foto') has-error @enderror">
                    <label class="block text-lg font-black text-unmaris-blue mb-1">Pas Foto (Latar Biru) *</label>
                    <div
                        class="mb-4 inline-block px-3 py-1 rounded-full text-xs font-black uppercase tracking-wider text-white bg-black animate-pulse">
                        WAJIB LATAR: {{ $this->warnaLatar }} (BIRU)
                    </div>

                    <div class="mt-2 flex justify-center relative">
                        @if ($foto && method_exists($foto, 'temporaryUrl') && str_starts_with($foto->getMimeType(), 'image/'))
                        <img src="{{ $foto->temporaryUrl() }}"
                            class="h-32 w-32 object-cover rounded-full border-4 border-unmaris-blue shadow-sm">
                        @elseif($existingFotoPath)
                        <img src="{{ asset('storage/' . $existingFotoPath) }}"
                            class="h-32 w-32 object-cover rounded-full border-4 border-unmaris-blue">
                        @else
                        <div
                            class="w-32 h-32 bg-gray-200 rounded-full border-4 border-unmaris-blue border-dashed flex items-center justify-center text-4xl">
                            📸</div>
                        @endif
                    </div>
                    <input type="file" wire:model="foto" wire:key="foto_input"
                        class="absolute inset-0 w-full h-full opacity-0 cursor-pointer"
                        accept=".jpg,.jpeg,.png,image/jpeg,image/png">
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

                    <p class="text-[11px] text-gray-500 mt-2">Format: JPG/PNG. Maks 5 MB. Wajah harus terlihat jelas.</p>
                </div>

                <div
                    class="bg-white border-2 border-unmaris-blue rounded-xl p-6 text-center shadow-neo relative group @error('file_ktp') has-error @enderror">
                    <label class="block text-lg font-black text-unmaris-blue mb-1">Scan KTP/KK *</label>
                    <span class="text-xs font-bold text-gray-400 block mb-4">PDF / JPG</span>
                    <div class="mt-2 flex justify-center relative h-20 mb-4">
                        @if ($file_ktp)
                        <div
                            class="bg-green-100 text-green-700 p-2 rounded flex items-center gap-2 border border-green-300">
                            <span class="text-xl">✅</span> <span
                                class="text-xs font-bold truncate w-24">{{ $file_ktp->getClientOriginalName() }}</span>
                        </div>
                        @elseif($existingKtpPath)
                        <div
                            class="bg-blue-100 text-blue-700 p-2 rounded flex items-center gap-2 border border-blue-300">
                            <span class="text-xl">📂</span> <span class="text-xs font-bold">File
                                Tersimpan</span>
                        </div>
                        @else
                        <div
                            class="w-full h-full border-2 border-dashed border-gray-300 rounded flex items-center justify-center">
                            <span class="text-gray-400 text-xs">Klik Upload</span>
                        </div>
                        @endif
                    </div>
                    <input type="file" wire:model="file_ktp" wire:key="ktp_input"
                        class="absolute inset-0 w-full h-full opacity-0 cursor-pointer"
                        accept=".pdf,.jpg,.jpeg,.png">
                    @error('file_ktp')
                    <span
                        class="validation-error text-red-600 font-bold text-xs block mt-2 bg-red-50 p-1 border border-red-200 rounded">{{ $message }}</span>
                    @enderror
                    <p class="text-[11px] text-gray-500 mt-2">Format: PDF/JPG/PNG. Maks 5 MB.</p>
                </div>

                <div
                    class="md:col-span-2 bg-yellow-50 border-2 border-yellow-500 border-dashed rounded-xl p-6 text-center relative group">
                    <label class="block text-lg font-black text-yellow-800 mb-1">Scan Akta Kelahiran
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
                        <span class="text-xs text-gray-500">Klik area ini untuk upload</span>
                        @endif
                    </div>
                    <input type="file" wire:model="file_akta" wire:key="akta_input"
                        class="absolute inset-0 w-full h-full opacity-0 cursor-pointer"
                        accept=".pdf,.jpg,.jpeg,.png">
                    @error('file_akta')
                    <span
                        class="validation-error text-red-600 font-bold text-xs block mt-2">{{ $message }}</span>
                    @enderror
                    <p class="text-[11px] text-gray-500 mt-2">Format: PDF/JPG/PNG. Maks 5 MB.</p>
                </div>

                <!-- Dokumen Kelulusan -->
                <div class="md:col-span-2 bg-blue-50 border-4 border-unmaris-blue rounded-xl p-6 relative">
                    <div class="mb-4 @error('jenis_dokumen') has-error @enderror">
                        <label class="block text-sm font-bold text-gray-700 mb-2">Dokumen Kelulusan: *</label>
                        <div class="flex flex-col gap-3 sm:flex-row sm:gap-4">
                            <label
                                class="flex w-full cursor-pointer items-center gap-2 rounded border bg-white px-4 py-2 hover:border-unmaris-blue sm:w-auto"><input
                                    type="radio" wire:model.live="jenis_dokumen" value="ijazah"><span
                                    class="font-bold text-sm">Ijazah Asli</span></label>
                            <label
                                class="flex w-full cursor-pointer items-center gap-2 rounded border bg-white px-4 py-2 hover:border-unmaris-blue sm:w-auto"><input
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
                            class="bg-white border-2 border-gray-300 border-dashed rounded-xl p-4 text-center relative @error('ijazah') has-error @enderror">
                            <label class="block text-sm font-bold text-gray-700 mb-1">Upload
                                {{ $jenis_dokumen == 'skl' ? 'SKL' : 'Ijazah' }} *</label>
                            <span class="text-[10px] text-gray-400 block mb-2">PDF / JPG</span>
                            @if ($ijazah)
                            <div class="text-xs text-green-600 font-bold my-2">File OK:
                                {{ $ijazah->getClientOriginalName() }}
                            </div>
                            @elseif($existingIjazahPath)
                            <div class="text-xs text-blue-600 font-bold my-2">File Tersimpan</div>
                            @endif
                            <input type="file" wire:model="ijazah" wire:key="ijazah_input"
                                class="absolute inset-0 w-full h-full opacity-0 cursor-pointer"
                                accept=".pdf,.jpg,.jpeg,.png" />
                            <div class="mt-8 text-gray-400 text-xs">Klik untuk upload (PDF/JPG)</div>
                            @error('ijazah')
                            <span
                                class="validation-error text-red-600 font-bold text-xs block mt-1 bg-red-50 p-1 border border-red-200 rounded relative z-10">{{ $message }}</span>
                            @enderror
                            <p class="text-[11px] text-gray-500 mt-2">Format: PDF/JPG/PNG. Maks 5 MB.</p>
                        </div>

                        @if ($jenis_dokumen == 'ijazah')
                        <div
                            class="bg-white border-2 border-dashed border-red-400 bg-red-50 rounded-xl p-4 text-center relative @error('transkrip') has-error @enderror">
                            <label class="block text-sm font-bold text-gray-700 mb-1">Transkrip Nilai <span
                                    class="text-red-600 bg-red-100 px-1 rounded text-[10px]">Wajib</span></label>
                            <span class="text-[10px] text-gray-400 block mb-2">Halaman nilai di belakang
                                Ijazah</span>
                            @if ($transkrip)
                            <div class="text-xs text-green-600 font-bold my-2">File OK:
                                {{ $transkrip->getClientOriginalName() }}
                            </div>
                            @elseif($existingTranskripPath)
                            <div class="text-xs text-blue-600 font-bold my-2">File Tersimpan</div>
                            @endif
                            <input type="file" wire:model="transkrip" wire:key="transkrip_input"
                                class="absolute inset-0 w-full h-full opacity-0 cursor-pointer"
                                accept=".pdf,.jpg,.jpeg,.png" />
                            <div class="mt-8 text-gray-400 text-xs">Klik untuk upload (PDF/JPG)</div>
                            @error('transkrip')
                            <span
                                class="validation-error text-red-600 font-bold text-xs block mt-1 bg-red-100 p-1 border border-red-300 rounded relative z-10">{{ $message }}</span>
                            @enderror
                            <p class="text-[11px] text-gray-500 mt-2">Format: PDF/JPG/PNG. Maks 5 MB.</p>
                        </div>
                        @endif
                    </div>
                </div>
            </div>

            <div class="mt-8 flex flex-col-reverse md:flex-row justify-between items-center gap-3">
                <button wire:click="back(3)" wire:loading.attr="disabled"
                    class="w-full md:w-auto bg-white border-2 border-unmaris-blue font-bold py-3 px-6 rounded-lg hover:bg-slate-50 transition">Kembali</button>
                <button wire:click="validateStep4" wire:loading.attr="disabled"
                    class="w-full md:w-auto bg-unmaris-yellow text-unmaris-blue font-black py-3 px-8 rounded-lg border-2 border-unmaris-blue shadow-neo hover:shadow-neo-hover transition-all flex items-center justify-center gap-2 disabled:opacity-70">
                    <span wire:loading.remove wire:target="validateStep4">Lanjut ke Review</span>
                    <span wire:loading wire:target="validateStep4">Memeriksa berkas...</span>
                </button>
            </div>
        </div>
        @endif

        <!-- ==================== STEP 5: REVIEW & KIRIM ==================== -->
        @if ($currentStep == 5)
        <div class="animate-fade-in-up space-y-6">
            <h2
                class="text-lg md:text-2xl font-black mb-2 text-white uppercase bg-unmaris-blue inline-block px-3 md:px-4 py-2 border-2 border-unmaris-blue transform rotate-1 shadow-neo">
                Langkah 5: Periksa &amp; Kirim
            </h2>
            <p class="text-sm text-slate-600">
                Periksa kembali data Anda. Gunakan tombol <strong>Ubah</strong> jika ada yang perlu diperbaiki.
            </p>

            @if ($errors->has('agreed'))
                <div class="flex items-start gap-3 rounded-xl border-2 border-red-300 bg-red-50 px-4 py-3 validation-error"
                    role="alert">
                    <span class="text-lg" aria-hidden="true">⚠️</span>
                    <p class="text-sm font-bold text-red-700">{{ $errors->first('agreed') }}</p>
                </div>
            @endif

            <!-- Ringkasan Biodata -->
            <section class="rounded-xl border-2 border-unmaris-blue bg-white p-4 md:p-5" aria-labelledby="review-biodata">
                <div class="mb-3 flex items-center justify-between gap-3 border-b-2 border-slate-100 pb-2">
                    <h3 id="review-biodata" class="text-sm font-black uppercase text-unmaris-blue">Biodata</h3>
                    <button wire:click="back(1)" class="rounded-lg border-2 border-unmaris-blue bg-unmaris-yellow px-3 py-1 text-xs font-black text-unmaris-blue">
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
            <section class="rounded-xl border-2 border-unmaris-blue bg-white p-4 md:p-5" aria-labelledby="review-akademik">
                <div class="mb-3 flex items-center justify-between gap-3 border-b-2 border-slate-100 pb-2">
                    <h3 id="review-akademik" class="text-sm font-black uppercase text-unmaris-blue">Data Akademik</h3>
                    <button wire:click="back(2)" class="rounded-lg border-2 border-unmaris-blue bg-unmaris-yellow px-3 py-1 text-xs font-black text-unmaris-blue">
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
            <section class="rounded-xl border-2 border-unmaris-blue bg-white p-4 md:p-5" aria-labelledby="review-ortu">
                <div class="mb-3 flex items-center justify-between gap-3 border-b-2 border-slate-100 pb-2">
                    <h3 id="review-ortu" class="text-sm font-black uppercase text-unmaris-blue">Data Orang Tua</h3>
                    <button wire:click="back(3)" class="rounded-lg border-2 border-unmaris-blue bg-unmaris-yellow px-3 py-1 text-xs font-black text-unmaris-blue">
                        Ubah
                    </button>
                </div>
                <div class="grid grid-cols-1 gap-4 text-sm sm:grid-cols-2">
                    <dl class="space-y-1">
                        <dt class="text-xs font-black uppercase text-slate-500">Ayah</dt>
                        <dd class="font-bold text-slate-900">{{ $nama_ayah ?: '-' }} ({{ $status_ayah }})</dd>
                        <dd class="text-slate-700">NIK: {{ $nik_ayah ?: '-' }}</dd>
                        <dd class="text-slate-700">Pendidikan: {{ $pendidikan_ayah ?: '-' }}</dd>
                        <dd class="text-slate-700">Pekerjaan: {{ $pekerjaan_ayah ?: '-' }}</dd>
                    </dl>
                    <dl class="space-y-1">
                        <dt class="text-xs font-black uppercase text-slate-500">Ibu</dt>
                        <dd class="font-bold text-slate-900">{{ $nama_ibu ?: '-' }} ({{ $status_ibu }})</dd>
                        <dd class="text-slate-700">NIK: {{ $nik_ibu ?: '-' }}</dd>
                        <dd class="text-slate-700">Pendidikan: {{ $pendidikan_ibu ?: '-' }}</dd>
                        <dd class="text-slate-700">Pekerjaan: {{ $pekerjaan_ibu ?: '-' }}</dd>
                    </dl>
                </div>
            </section>

            <!-- Ringkasan Berkas -->
            <section class="rounded-xl border-2 border-unmaris-blue bg-white p-4 md:p-5" aria-labelledby="review-berkas">
                <div class="mb-3 flex items-center justify-between gap-3 border-b-2 border-slate-100 pb-2">
                    <h3 id="review-berkas" class="text-sm font-black uppercase text-unmaris-blue">Berkas</h3>
                    <button wire:click="back(4)" class="rounded-lg border-2 border-unmaris-blue bg-unmaris-yellow px-3 py-1 text-xs font-black text-unmaris-blue">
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
                                <span class="rounded-full border border-green-300 bg-green-100 px-2 py-0.5 text-xs font-black text-green-700">Sudah diunggah</span>
                            @else
                                <span class="rounded-full border border-red-300 bg-red-100 px-2 py-0.5 text-xs font-black text-red-700">Belum ada</span>
                            @endif
                        </li>
                    @endforeach
                </ul>
            </section>

            <!-- Persetujuan -->
            <div class="rounded-xl border-2 border-unmaris-blue bg-yellow-50 p-4 md:p-5">
                <label for="agreed" class="flex cursor-pointer items-start gap-3">
                    <input id="agreed" type="checkbox" wire:model.live="agreed"
                        @if ($errors->has('agreed')) aria-invalid="true" aria-describedby="agreed-error" @endif
                        class="mt-0.5 h-6 w-6 shrink-0 cursor-pointer rounded border-2 border-unmaris-blue text-unmaris-blue focus:ring-unmaris-blue">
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
                    class="w-full md:w-auto bg-white border-2 border-unmaris-blue font-bold py-3 px-6 rounded-lg hover:bg-slate-50 transition">Kembali</button>
                <button type="button" @click="showConfirmModal = true" @if (! $agreed) disabled @endif
                    class="w-full md:w-auto {{ $agreed ? 'bg-unmaris-green hover:bg-green-600' : 'cursor-not-allowed bg-gray-300 opacity-60' }} text-white font-black py-3 px-8 rounded-lg border-2 border-unmaris-blue shadow-neo hover:shadow-neo-hover transition-all transform uppercase tracking-wider flex justify-center items-center gap-2 disabled:opacity-60">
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
            class="bg-white border-4 border-unmaris-blue rounded-3xl p-6 max-w-md w-full shadow-2xl text-center relative">
            <div
                class="absolute -top-10 left-1/2 transform -translate-x-1/2 flex h-20 w-20 items-center justify-center rounded-full border-4 border-black bg-yellow-400 shadow-neo"
                aria-hidden="true">
                <svg class="h-10 w-10 text-unmaris-blue" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                        d="M8.228 9c.549-1.165 2.03-2 3.772-2 2.21 0 4 1.343 4 3 0 1.4-1.278 2.575-3.006 2.907-.542.104-.994.54-.994 1.093m0 3h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                </svg>
            </div>
            <div class="mt-8">
                <h3 id="confirm-title" class="text-2xl font-black text-unmaris-blue uppercase mb-2">Kirim Pendaftaran?</h3>
                <p class="text-gray-600 text-sm mb-6 font-medium">Pastikan data sudah benar. Data tidak bisa diubah
                    setelah dikirim.</p>
                <div class="flex flex-col gap-3">
                    <!-- Button Submit: Tidak menutup modal manual, biarkan Livewire handle redirect/error -->
                    <button wire:click="submit" wire:loading.attr="disabled" wire:target="submit"
                        class="w-full bg-green-500 hover:bg-green-600 text-white font-black py-3 rounded-xl border-2 border-black shadow-neo hover:shadow-none transition-all uppercase flex justify-center items-center gap-2 disabled:opacity-70">
                        <span wire:loading.remove wire:target="submit">Ya, Kirim!</span>
                        <span wire:loading wire:target="submit">Menyimpan...</span>
                    </button>
                    <button type="button" @click="showConfirmModal = false"
                        class="w-full bg-white hover:bg-gray-100 text-gray-700 font-bold py-3 rounded-xl border-2 border-gray-300 transition-all uppercase">Cek Lagi</button>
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