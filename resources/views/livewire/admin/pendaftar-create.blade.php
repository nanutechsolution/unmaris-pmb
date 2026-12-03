<div class="adm-page pb-24 lg:pb-12">
    <div class="mx-auto max-w-5xl">
        <x-admin.page-header :back="route('admin.pendaftar.index')" eyebrow="Manajemen PMB" title="Form Registrasi Offline"
            subtitle="Input data calon mahasiswa sesuai formulir fisik. Akun portal dibuat otomatis.">
            <x-slot:actions>
                <a href="{{ route('admin.pendaftar.index') }}" class="adm-btn-secondary">
                    <x-admin.icon name="arrow-left" class="h-4 w-4" />
                    Batal &amp; kembali
                </a>
            </x-slot:actions>
        </x-admin.page-header>

        <form wire:submit.prevent="save" class="mt-6 space-y-6">
            
            <!-- SECTION: KREDENSIAL AKUN -->
            <div class="adm-card overflow-hidden">
                <div class="flex items-center gap-3 border-b border-slate-100 bg-slate-50/60 px-5 py-4">
                    <span class="flex h-8 w-8 items-center justify-center rounded-lg bg-white text-slate-500 ring-1 ring-slate-200"><x-admin.icon name="lock" class="h-4 w-4" /></span>
                    <h3 class="text-xs font-semibold uppercase tracking-wide text-slate-600">Akses Login (Otomatis Diverifikasi)</h3>
                </div>
                <div class="grid grid-cols-1 gap-5 p-5 md:grid-cols-2">
                    <div class="md:col-span-2">
                        <label class="adm-label">Nama Calon Mahasiswa <span class="text-red-500">*</span></label>
                        <input type="text" wire:model="name" class="w-full rounded-lg border border-slate-300 text-sm font-medium shadow-sm focus:border-unmaris-blue focus:outline-none focus:ring-1 focus:ring-unmaris-blue py-3 uppercase @error('name') border-red-500 bg-red-50 @enderror" placeholder="Sesuai Formulir Fisik">
                        @error('name') <span class="mt-1 block text-xs font-medium text-red-600">{{ $message }}</span> @enderror
                    </div>
                    
                    <div>
                        <label class="adm-label">Email Pendaftar <span class="text-red-500">*</span></label>
                        <input type="email" wire:model="email" class="w-full rounded-lg border border-slate-300 text-sm font-medium shadow-sm focus:border-unmaris-blue focus:outline-none focus:ring-1 focus:ring-unmaris-blue py-3 @error('email') border-red-500 bg-red-50 @enderror" placeholder="email@gmail.com">
                        @error('email') <span class="mt-1 block text-xs font-medium text-red-600">{{ $message }}</span> @enderror
                    </div>

                    <div>
                        <div class="flex justify-between items-center mb-1.5">
                            <label class="block text-xs font-semibold text-slate-500 uppercase tracking-widest">Kata Sandi (Password)</label>
                            <label class="flex items-center gap-2 cursor-pointer">
                                <input type="checkbox" wire:model.live="auto_generate_password" class="rounded text-unmaris-blue focus:ring-0 w-4 h-4 border-slate-300">
                                <span class="text-[10px] font-semibold text-unmaris-blue uppercase tracking-tighter">Acak Otomatis</span>
                            </label>
                        </div>
                        <input type="text" wire:model="password" {{ $auto_generate_password ? 'disabled' : '' }} class="w-full rounded-lg border border-slate-300 text-sm font-medium shadow-sm focus:border-unmaris-blue focus:outline-none focus:ring-1 focus:ring-unmaris-blue py-3 disabled:bg-slate-100 disabled:text-slate-500 @error('password') border-red-500 bg-red-50 @enderror" placeholder="{{ $auto_generate_password ? 'Dibuat otomatis oleh sistem...' : 'Minimal 8 karakter...' }}">
                        @error('password') <span class="mt-1 block text-xs font-medium text-red-600">{{ $message }}</span> @enderror
                    </div>
                </div>
            </div>

            <!-- SECTION B: DATA CALON MAHASISWA -->
            <div class="adm-card overflow-hidden">
                <div class="flex items-center gap-3 border-b border-slate-100 bg-slate-50/60 px-5 py-4">
                    <span class="flex h-8 w-8 items-center justify-center rounded-lg bg-white text-slate-500 ring-1 ring-slate-200"><x-admin.icon name="user" class="h-4 w-4" /></span>
                    <h3 class="text-xs font-semibold uppercase tracking-wide text-slate-600">B. Data Calon Mahasiswa</h3>
                </div>
                <div class="grid grid-cols-1 gap-5 p-5 md:grid-cols-3">
                    <div>
                        <label class="adm-label">2. NIK KTP/KK <span class="text-red-500">*</span></label>
                        <input type="text" inputmode="numeric" oninput="this.value = this.value.replace(/[^0-9]/g, '')" wire:model="nik" maxlength="16" class="w-full rounded-lg border border-slate-300 text-sm font-medium shadow-sm tracking-widest focus:border-unmaris-blue focus:outline-none focus:ring-1 focus:ring-unmaris-blue py-3 @error('nik') border-red-500 bg-red-50 @enderror" placeholder="16 Digit Angka NIK">
                        @error('nik') <span class="mt-1 block text-xs font-medium text-red-600">{{ $message }}</span> @enderror
                    </div>

                    <div>
                        <label class="adm-label">3. Tempat Lahir <span class="text-red-500">*</span></label>
                        <input type="text" wire:model="tempat_lahir" class="w-full rounded-lg border border-slate-300 text-sm font-medium shadow-sm focus:border-unmaris-blue focus:outline-none focus:ring-1 focus:ring-unmaris-blue py-3 @error('tempat_lahir') border-red-500 bg-red-50 @enderror" placeholder="Kota Kelahiran">
                        @error('tempat_lahir') <span class="mt-1 block text-xs font-medium text-red-600">{{ $message }}</span> @enderror
                    </div>

                    <div>
                        <label class="adm-label">Tgl. Lahir <span class="text-red-500">*</span></label>
                        <input type="date" wire:model="tgl_lahir" class="w-full rounded-lg border border-slate-300 text-sm font-medium shadow-sm focus:border-unmaris-blue focus:outline-none focus:ring-1 focus:ring-unmaris-blue py-3 @error('tgl_lahir') border-red-500 bg-red-50 @enderror">
                        @error('tgl_lahir') <span class="mt-1 block text-xs font-medium text-red-600">{{ $message }}</span> @enderror
                    </div>

                    <div>
                        <label class="adm-label">4. Jenis Kelamin <span class="text-red-500">*</span></label>
                        <select wire:model="jenis_kelamin" class="w-full rounded-lg border border-slate-300 text-sm font-medium shadow-sm focus:border-unmaris-blue focus:outline-none focus:ring-1 focus:ring-unmaris-blue py-3">
                            <option value="L">Laki-laki</option>
                            <option value="P">Perempuan</option>
                        </select>
                    </div>

                    <div>
                        <label class="adm-label">Agama <span class="text-red-500">*</span></label>
                        <select wire:model="agama" class="w-full rounded-lg border border-slate-300 text-sm font-medium shadow-sm focus:border-unmaris-blue focus:outline-none focus:ring-1 focus:ring-unmaris-blue py-3 @error('agama') border-red-500 bg-red-50 @enderror">
                            <option value="">-- Pilih Agama --</option>
                            <option value="Islam">Islam</option>
                            <option value="Kristen">Kristen Protestan</option>
                            <option value="Katolik">Kristen Katolik</option>
                            <option value="Hindu">Hindu</option>
                            <option value="Budha">Buddha</option>
                            <option value="Khonghucu">Khonghucu</option>
                        </select>
                        @error('agama') <span class="mt-1 block text-xs font-medium text-red-600">{{ $message }}</span> @enderror
                    </div>

                    <div>
                        <label class="adm-label">No. HP / WA <span class="text-red-500">*</span></label>
                        <input type="text" inputmode="numeric" oninput="this.value = this.value.replace(/[^0-9]/g, '')" wire:model="nomor_hp" maxlength="15" class="w-full rounded-lg border border-slate-300 text-sm font-medium shadow-sm focus:border-unmaris-blue focus:outline-none focus:ring-1 focus:ring-unmaris-blue py-3 @error('nomor_hp') border-red-500 bg-red-50 @enderror" placeholder="081234...">
                        @error('nomor_hp') <span class="mt-1 block text-xs font-medium text-red-600">{{ $message }}</span> @enderror
                    </div>

                    <div class="md:col-span-3">
                        <label class="adm-label">5. Alamat Lengkap <span class="text-red-500">*</span></label>
                        <textarea wire:model="alamat" rows="2" class="w-full rounded-lg border border-slate-300 text-sm font-medium shadow-sm focus:border-unmaris-blue focus:outline-none focus:ring-1 focus:ring-unmaris-blue @error('alamat') border-red-500 bg-red-50 @enderror" placeholder="Alamat jalan, RT/RW, Desa, Kecamatan, Kab/Kota"></textarea>
                        @error('alamat') <span class="mt-1 block text-xs font-medium text-red-600">{{ $message }}</span> @enderror
                    </div>

                    <div class="md:col-span-2">
                        <label class="adm-label">7. Asal Sekolah / NPSN <span class="text-red-500">*</span></label>
                        <input type="text" wire:model="asal_sekolah" class="w-full rounded-lg border border-slate-300 text-sm font-medium shadow-sm py-3 focus:border-unmaris-blue focus:outline-none focus:ring-1 focus:ring-unmaris-blue @error('asal_sekolah') border-red-500 bg-red-50 @enderror" placeholder="Contoh: SMA Negeri 1 Tambolaka">
                        @error('asal_sekolah') <span class="mt-1 block text-xs font-medium text-red-600">{{ $message }}</span> @enderror
                    </div>

                    <div>
                        <label class="adm-label">8. NISN (Opsional)</label>
                        <input type="text" inputmode="numeric" wire:model="nisn" class="w-full rounded-lg border border-slate-300 text-sm font-medium shadow-sm py-3 focus:border-unmaris-blue focus:outline-none focus:ring-1 focus:ring-unmaris-blue @error('nisn') border-red-500 bg-red-50 @enderror" placeholder="Nomor Induk Siswa Nasional">
                        @error('nisn') <span class="mt-1 block text-xs font-medium text-red-600">{{ $message }}</span> @enderror
                    </div>
                </div>
            </div>

            <!-- SECTION 11: DATA ORANG TUA -->
            <div class="adm-card overflow-hidden">
                <div class="flex items-center gap-3 border-b border-slate-100 bg-slate-50/60 px-5 py-4">
                    <span class="flex h-8 w-8 items-center justify-center rounded-lg bg-white text-slate-500 ring-1 ring-slate-200"><x-admin.icon name="users" class="h-4 w-4" /></span>
                    <h3 class="text-xs font-semibold uppercase tracking-wide text-slate-600">11. Data Orang Tua</h3>
                </div>
                <div class="grid grid-cols-1 gap-6 p-5 md:grid-cols-2">
                    <!-- Seksi Ayah -->
                    <div class="space-y-4">
                        <div>
                            <label class="adm-label">1. Nama Ayah <span class="text-red-500">*</span></label>
                            <input type="text" wire:model="nama_ayah" class="w-full rounded-lg border border-slate-300 text-sm font-medium shadow-sm py-2.5 focus:border-unmaris-blue focus:outline-none focus:ring-1 focus:ring-unmaris-blue @error('nama_ayah') border-red-500 @enderror" placeholder="Nama Lengkap Ayah">
                            @error('nama_ayah') <span class="mt-1 block text-xs font-medium text-red-600">{{ $message }}</span> @enderror
                        </div>
                        <div class="grid grid-cols-2 gap-4">
                            <div>
                                <label class="adm-label">2. NIK Ayah</label>
                                <input type="text" inputmode="numeric" maxlength="16" wire:model="nik_ayah" class="w-full rounded-lg border border-slate-300 text-sm font-medium shadow-sm py-2.5 focus:border-unmaris-blue focus:outline-none focus:ring-1 focus:ring-unmaris-blue @error('nik_ayah') border-red-500 @enderror" placeholder="16 Digit">
                            </div>
                            <div>
                                <label class="adm-label">4. Pend. Ayah</label>
                                <select wire:model="pendidikan_ayah" class="w-full rounded-lg border border-slate-300 text-sm font-medium shadow-sm py-2.5 focus:border-unmaris-blue focus:outline-none focus:ring-1 focus:ring-unmaris-blue">
                                    <option value="">- Pilih -</option>
                                    <option value="SD">SD</option><option value="SMP">SMP</option><option value="SMA">SMA</option><option value="S1">S1/S2</option>
                                </select>
                            </div>
                        </div>
                        <div>
                            <label class="adm-label">3. Pekerjaan Ayah</label>
                            <input type="text" wire:model="pekerjaan_ayah" class="w-full rounded-lg border border-slate-300 text-sm font-medium shadow-sm py-2.5 focus:border-unmaris-blue focus:outline-none focus:ring-1 focus:ring-unmaris-blue" placeholder="Contoh: Petani, PNS, Wiraswasta">
                        </div>
                    </div>

                    <!-- Seksi Ibu -->
                    <div class="space-y-4">
                        <div>
                            <label class="adm-label">5. Nama Ibu <span class="text-red-500">*</span></label>
                            <input type="text" wire:model="nama_ibu" class="w-full rounded-lg border border-slate-300 text-sm font-medium shadow-sm py-2.5 focus:border-unmaris-blue focus:outline-none focus:ring-1 focus:ring-unmaris-blue @error('nama_ibu') border-red-500 @enderror" placeholder="Nama Lengkap Ibu">
                            @error('nama_ibu') <span class="mt-1 block text-xs font-medium text-red-600">{{ $message }}</span> @enderror
                        </div>
                        <div class="grid grid-cols-2 gap-4">
                            <div>
                                <label class="adm-label">6. NIK Ibu</label>
                                <input type="text" inputmode="numeric" maxlength="16" wire:model="nik_ibu" class="w-full rounded-lg border border-slate-300 text-sm font-medium shadow-sm py-2.5 focus:border-unmaris-blue focus:outline-none focus:ring-1 focus:ring-unmaris-blue @error('nik_ibu') border-red-500 @enderror" placeholder="16 Digit">
                            </div>
                            <div>
                                <label class="adm-label">8. Pend. Ibu</label>
                                <select wire:model="pendidikan_ibu" class="w-full rounded-lg border border-slate-300 text-sm font-medium shadow-sm py-2.5 focus:border-unmaris-blue focus:outline-none focus:ring-1 focus:ring-unmaris-blue">
                                    <option value="">- Pilih -</option>
                                    <option value="SD">SD</option><option value="SMP">SMP</option><option value="SMA">SMA</option><option value="S1">S1/S2</option>
                                </select>
                            </div>
                        </div>
                        <div>
                            <label class="adm-label">7. Pekerjaan Ibu</label>
                            <input type="text" wire:model="pekerjaan_ibu" class="w-full rounded-lg border border-slate-300 text-sm font-medium shadow-sm py-2.5 focus:border-unmaris-blue focus:outline-none focus:ring-1 focus:ring-unmaris-blue" placeholder="Contoh: Ibu Rumah Tangga, Guru">
                        </div>
                    </div>
                </div>
            </div>

            <!-- SECTION A & 10: JALUR & PRODI -->
            <div class="adm-card overflow-hidden">
                <div class="flex items-center gap-3 border-b border-blue-900/20 bg-unmaris-blue px-5 py-4">
                    <span class="flex h-8 w-8 items-center justify-center rounded-lg bg-white/10 text-white ring-1 ring-white/20"><x-admin.icon name="academic-cap" class="h-4 w-4" /></span>
                    <h3 class="text-xs font-semibold uppercase tracking-wide text-white">A. Pilihan Kelas & 10. Program Studi</h3>
                </div>
                <div class="grid grid-cols-1 gap-5 p-5 md:grid-cols-2">
                    <div>
                        <label class="adm-label">Gelombang PMB <span class="text-red-500">*</span></label>
                        <select wire:model="gelombang_id" class="w-full rounded-lg border border-slate-300 text-sm font-medium shadow-sm text-slate-900 focus:border-unmaris-blue focus:outline-none focus:ring-1 focus:ring-unmaris-blue py-3 @error('gelombang_id') border-red-500 bg-red-50 @enderror">
                            <option value="">-- Pilih Gelombang --</option>
                            @foreach($gelombangs as $gel)
                                <option value="{{ $gel->id }}">{{ $gel->nama_gelombang }} ({{ $gel->tahun_akademik }})</option>
                            @endforeach
                        </select>
                        @error('gelombang_id') <span class="mt-1 block text-xs font-medium text-red-600">{{ $message }}</span> @enderror
                    </div>

                    <div>
                        <label class="adm-label">Pilihan Kelas (Jalur) <span class="text-red-500">*</span></label>
                        <select wire:model="jalur_pendaftaran" class="w-full rounded-lg border border-slate-300 text-sm font-medium shadow-sm focus:border-unmaris-blue focus:outline-none focus:ring-1 focus:ring-unmaris-blue py-3">
                            <option value="reguler">1) Reguler / Umum</option>
                            <option value="karyawan">2) Non Reguler / Ext</option>
                            <option value="pindahan">3) Transfer / Pindahan</option>
                        </select>
                    </div>

                    <div>
                        <label class="adm-label">10. Program Studi Pilihan 1 <span class="text-red-500">*</span></label>
                        <select wire:model="pilihan_prodi_1" class="w-full rounded-lg border border-slate-300 text-sm font-medium shadow-sm text-unmaris-blue bg-white focus:border-unmaris-blue focus:outline-none focus:ring-1 focus:ring-unmaris-blue py-3 @error('pilihan_prodi_1') border-red-500 bg-red-50 @enderror">
                            <option value="">-- Prodi Utama --</option>
                            @foreach($prodiList as $prodi)
                                <option value="{{ $prodi->name }}">{{ $prodi->degree }} - {{ $prodi->name }}</option>
                            @endforeach
                        </select>
                        @error('pilihan_prodi_1') <span class="mt-1 block text-xs font-medium text-red-600">{{ $message }}</span> @enderror
                    </div>

                    <div>
                        <label class="adm-label">Program Studi Pilihan 2 (Opsional)</label>
                        <select wire:model="pilihan_prodi_2" class="w-full rounded-lg border border-slate-300 text-sm font-medium shadow-sm text-slate-700 bg-white focus:border-unmaris-blue focus:outline-none focus:ring-1 focus:ring-unmaris-blue py-3 @error('pilihan_prodi_2') border-red-500 bg-red-50 @enderror">
                            <option value="">-- Prodi Alternatif --</option>
                            @foreach($prodiList as $prodi)
                                <option value="{{ $prodi->name }}">{{ $prodi->degree }} - {{ $prodi->name }}</option>
                            @endforeach
                        </select>
                        @error('pilihan_prodi_2') <span class="mt-1 block text-xs font-medium text-red-600">{{ $message }}</span> @enderror
                    </div>
                </div>
            </div>

            <!-- SECTION REFERRAL (GUNTING DISINI) -->
            <div class="adm-card relative mt-8 overflow-hidden border-dashed">
                <div class="absolute -top-3 right-6 bg-slate-50 px-2 text-xs font-semibold text-slate-500 italic">✂️ Gunting Disini (Data Referral)</div>
                <div class="flex items-center gap-3 border-b border-slate-100 bg-slate-50/60 px-5 py-4">
                    <span class="flex h-8 w-8 items-center justify-center rounded-lg bg-white text-slate-500 ring-1 ring-slate-200"><x-admin.icon name="ticket" class="h-4 w-4" /></span>
                    <h3 class="text-xs font-semibold uppercase tracking-wide text-slate-600">Informasi Prospek / Referral</h3>
                </div>
                <div class="grid grid-cols-1 gap-5 p-5 md:grid-cols-2">
                    <div>
                        <label class="adm-label">Nama Prospek (Referral)</label>
                        <input type="text" wire:model="nama_referensi" class="w-full rounded-lg border border-slate-300 text-sm font-medium shadow-sm py-3 focus:border-unmaris-blue focus:outline-none focus:ring-1 focus:ring-unmaris-blue" placeholder="Siapa yang merekomendasikan?">
                    </div>
                    <div>
                        <label class="adm-label">No. HP Prospek</label>
                        <input type="text" inputmode="numeric" wire:model="nomor_hp_referensi" class="w-full rounded-lg border border-slate-300 text-sm font-medium shadow-sm py-3 focus:border-unmaris-blue focus:outline-none focus:ring-1 focus:ring-unmaris-blue" placeholder="08...">
                    </div>
                    <div class="md:col-span-2">
                        <label class="adm-label">Status Pembayaran Calon Mahasiswa <span class="text-red-500">*</span></label>
                        <select wire:model="status_pembayaran" class="w-full rounded-lg border border-slate-300 text-sm font-medium shadow-sm focus:border-unmaris-blue focus:outline-none focus:ring-1 focus:ring-unmaris-blue py-3 @if($status_pembayaran === 'lunas') bg-green-50 text-green-700 border-green-200 @endif">
                            <option value="belum_bayar">Belum Bayar (Status Default)</option>
                            <option value="lunas">✅ LUNAS / Bypass Verifikasi</option>
                        </select>
                    </div>
                </div>
            </div>

            <!-- STICKY ACTION BAR -->
            <div class="sticky bottom-4 z-40 flex flex-col items-stretch justify-between gap-3 rounded-xl border border-slate-200 bg-white/95 p-3 shadow-lg backdrop-blur sm:flex-row sm:items-center">
                <label class="flex cursor-pointer items-center gap-3">
                    <input type="checkbox" wire:model="send_notification"
                        class="h-4 w-4 rounded border-slate-300 text-unmaris-blue focus:border-unmaris-blue focus:outline-none focus:ring-1 focus:ring-unmaris-blue">
                    <span class="min-w-0">
                        <span class="block text-sm font-semibold text-slate-900">Kirim akses portal</span>
                        <span class="block text-xs text-slate-500">Via WhatsApp &amp; email otomatis</span>
                    </span>
                </label>

                <button type="submit" wire:loading.attr="disabled" class="adm-btn-primary w-full sm:w-auto">
                    <span wire:loading.remove wire:target="save" class="inline-flex items-center gap-2">
                        <x-admin.icon name="check" class="h-4 w-4" />
                        Simpan formulir
                    </span>
                    <span wire:loading wire:target="save">Menyimpan data...</span>
                </button>
            </div>
        </form>
    </div>
</div>
