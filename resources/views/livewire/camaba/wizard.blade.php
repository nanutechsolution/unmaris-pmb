<div class="space-y-5">
    @if ($setupError)
        <x-camaba.alert tone="warning">{{ $setupError }}</x-camaba.alert>
    @endif

    @if (! $application)
        <x-camaba.card class="text-center">
            <h1 class="text-lg font-bold text-slate-900">Formulir belum tersedia</h1>
            <p class="mt-2 text-sm text-slate-600">{{ $setupError ?? 'Belum ada periode pendaftaran aktif.' }}</p>
            <x-camaba.button href="{{ route('camaba.dashboard') }}" variant="secondary" class="mt-4">Kembali ke Beranda</x-camaba.button>
        </x-camaba.card>
    @else
        <div class="flex flex-col gap-2 sm:flex-row sm:items-end sm:justify-between">
            <div>
                <p class="text-xs font-bold uppercase tracking-[0.14em] text-unmaris-blue">Formulir Pendaftaran</p>
                <h1 class="mt-1 text-2xl font-bold text-slate-900">Lengkapi data Anda</h1>
                <p class="mt-1 text-sm text-slate-600">Data disimpan per langkah. Anda dapat kembali kapan saja selama pendaftaran belum diajukan.</p>
                <p class="mt-2 text-xs font-medium text-slate-500"><span class="font-bold text-red-600">*</span> Wajib diisi</p>
            </div>
            <span class="inline-flex w-fit rounded-full bg-slate-100 px-3 py-1.5 text-xs font-bold text-slate-600">{{ $application->status->label() }}</span>
        </div>

        @if ($readOnly)
            <x-camaba.alert tone="info" title="Formulir terkunci">Pendaftaran sudah diajukan sehingga data tidak dapat diubah. Hubungi panitia jika ada kekeliruan.</x-camaba.alert>

            <div class="grid gap-4 sm:grid-cols-2">
                <x-camaba.card>
                    <h2 class="text-sm font-bold text-slate-900">Data Pribadi</h2>
                    <dl class="mt-3 space-y-2 text-sm">
                        <div><dt class="text-xs text-slate-500">NIK</dt><dd class="font-medium">{{ $application->profile?->nik ?? '-' }}</dd></div>
                        <div><dt class="text-xs text-slate-500">Nama</dt><dd class="font-medium">{{ auth()->user()->name }}</dd></div>
                        <div><dt class="text-xs text-slate-500">TTL</dt><dd class="font-medium">{{ $application->profile?->birth_place ?? '-' }}, {{ $application->profile?->birth_date?->translatedFormat('d M Y') ?? '-' }}</dd></div>
                        <div><dt class="text-xs text-slate-500">Alamat</dt><dd class="font-medium">{{ $application->profile?->address ?? '-' }}</dd></div>
                    </dl>
                </x-camaba.card>
                <x-camaba.card>
                    <h2 class="text-sm font-bold text-slate-900">Pendidikan & Keluarga</h2>
                    <dl class="mt-3 space-y-2 text-sm">
                        <div><dt class="text-xs text-slate-500">Sekolah</dt><dd class="font-medium">{{ $application->education?->school_name ?? '-' }}</dd></div>
                        <div><dt class="text-xs text-slate-500">Tahun Lulus</dt><dd class="font-medium">{{ $application->education?->graduation_year ?? '-' }}</dd></div>
                        <div><dt class="text-xs text-slate-500">Ayah</dt><dd class="font-medium">{{ $application->family?->father_name ?? '-' }}</dd></div>
                        <div><dt class="text-xs text-slate-500">Ibu</dt><dd class="font-medium">{{ $application->family?->mother_name ?? '-' }}</dd></div>
                    </dl>
                </x-camaba.card>
            </div>

            <div class="flex flex-col gap-2 sm:flex-row">
                <x-camaba.button href="{{ route('camaba.dokumen') }}" variant="primary">Buka Dokumen</x-camaba.button>
                <x-camaba.button href="{{ route('camaba.dashboard') }}" variant="secondary">Kembali ke Beranda</x-camaba.button>
            </div>
        @else
            <x-camaba.card>
                <x-camaba.stepper :steps="[1 => 'Pribadi', 2 => 'Pendidikan', 3 => 'Keluarga', 4 => 'Pilihan', 5 => 'Ringkasan']" :current="$step" />
            </x-camaba.card>

            @if ($errors->any())
                <x-camaba.alert tone="warning">
                    Masih ada data yang belum benar. Silakan periksa kolom yang ditandai.
                </x-camaba.alert>
            @endif

            @if ($step === 1)
                <x-camaba.card>
                    <h2 class="text-sm font-bold text-slate-900">1. Data Pribadi</h2>
                    <p class="mt-0.5 text-xs text-slate-500">Sesuai dokumen resmi (KTP/Kartu Keluarga).</p>

                    <div class="mt-4 grid gap-4 sm:grid-cols-2">
                        <div class="sm:col-span-2">
                            <label class="mb-1.5 block text-xs font-bold uppercase tracking-wide text-slate-500">NIK <x-camaba.required /></label>
                            <input type="text" inputmode="numeric" maxlength="16" wire:model="nik" class="block w-full rounded-lg border border-slate-300 px-3 py-2.5 text-sm focus:border-unmaris-blue focus:outline-none focus:ring-1 focus:ring-unmaris-blue @error('nik') border-red-500 focus:border-red-500 focus:ring-red-500 @enderror" placeholder="16 digit NIK">
                            @error('nik')
                                <p class="mt-1.5 text-xs font-medium text-red-600">{{ $message }}</p>
                            @enderror
                        </div>
                        <div>
                            <label class="mb-1.5 block text-xs font-bold uppercase tracking-wide text-slate-500">NISN (opsional)</label>
                            <input type="text" inputmode="numeric" maxlength="10" wire:model="nisn" class="block w-full rounded-lg border border-slate-300 px-3 py-2.5 text-sm focus:border-unmaris-blue focus:outline-none focus:ring-1 focus:ring-unmaris-blue @error('nisn') border-red-500 focus:border-red-500 focus:ring-red-500 @enderror">
                            @error('nisn')
                                <p class="mt-1.5 text-xs font-medium text-red-600">{{ $message }}</p>
                            @enderror
                        </div>
                        <div>
                            <label class="mb-1.5 block text-xs font-bold uppercase tracking-wide text-slate-500">Jenis Kelamin <x-camaba.required /></label>
                            <select wire:model="gender" class="block w-full rounded-lg border border-slate-300 px-3 py-2.5 text-sm focus:border-unmaris-blue focus:outline-none focus:ring-1 focus:ring-unmaris-blue @error('gender') border-red-500 focus:border-red-500 focus:ring-red-500 @enderror">
                                <option value="">Pilih</option>
                                <option value="L">Laki-laki</option>
                                <option value="P">Perempuan</option>
                            </select>
                            @error('gender')
                                <p class="mt-1.5 text-xs font-medium text-red-600">{{ $message }}</p>
                            @enderror
                        </div>
                        <div>
                            <label class="mb-1.5 block text-xs font-bold uppercase tracking-wide text-slate-500">Tempat Lahir <x-camaba.required /></label>
                            <input type="text" wire:model="birth_place" class="block w-full rounded-lg border border-slate-300 px-3 py-2.5 text-sm focus:border-unmaris-blue focus:outline-none focus:ring-1 focus:ring-unmaris-blue @error('birth_place') border-red-500 focus:border-red-500 focus:ring-red-500 @enderror">
                            @error('birth_place')
                                <p class="mt-1.5 text-xs font-medium text-red-600">{{ $message }}</p>
                            @enderror
                        </div>
                        <div>
                            <label class="mb-1.5 block text-xs font-bold uppercase tracking-wide text-slate-500">Tanggal Lahir <x-camaba.required /></label>

                            <div class="grid grid-cols-1 gap-2 sm:grid-cols-3">
                                <div>
                                    <label for="birth_day" class="mb-0.5 block text-xs font-medium text-slate-600">Tanggal</label>
                                    <select id="birth_day" wire:model="birth_day" class="block w-full rounded-lg border border-slate-300 px-2 py-2 text-sm focus:border-unmaris-blue focus:outline-none focus:ring-1 focus:ring-unmaris-blue @error('birth_date') border-red-500 focus:border-red-500 focus:ring-red-500 @enderror" @if ($errors->has('birth_date')) aria-invalid="true" @endif>
                                        <option value="">Tanggal</option>
                                        @for ($d = 1; $d <= 31; $d++)
                                            <option value="{{ str_pad($d, 2, '0', STR_PAD_LEFT) }}">{{ $d }}</option>
                                        @endfor
                                    </select>
                                </div>

                                <div>
                                    <label for="birth_month" class="mb-0.5 block text-xs font-medium text-slate-600">Bulan</label>
                                    <select id="birth_month" wire:model="birth_month" class="block w-full rounded-lg border border-slate-300 px-2 py-2 text-sm focus:border-unmaris-blue focus:outline-none focus:ring-1 focus:ring-unmaris-blue @error('birth_date') border-red-500 focus:border-red-500 focus:ring-red-500 @enderror" @if ($errors->has('birth_date')) aria-invalid="true" @endif>
                                        <option value="">Bulan</option>
                                        @foreach ($bulan as $key => $value)
                                            <option value="{{ str_pad($key + 1, 2, '0', STR_PAD_LEFT) }}">{{ $value }}</option>
                                        @endforeach
                                    </select>
                                </div>

                                <div>
                                    <label for="birth_year" class="mb-0.5 block text-xs font-medium text-slate-600">Tahun</label>
                                    <select id="birth_year" wire:model="birth_year" class="block w-full rounded-lg border border-slate-300 px-2 py-2 text-sm focus:border-unmaris-blue focus:outline-none focus:ring-1 focus:ring-unmaris-blue @error('birth_date') border-red-500 focus:border-red-500 focus:ring-red-500 @enderror" @if ($errors->has('birth_date')) aria-invalid="true" @endif>
                                        <option value="">Tahun</option>
                                        @for ($y = $tahun_terbaru; $y >= $tahun_awal; $y--)
                                            <option value="{{ $y }}" @selected((string) $birth_year === (string) $y)>{{ $y }}</option>
                                        @endfor
                                    </select>
                                </div>
                            </div>

                            @error('birth_date')
                                <p class="mt-1.5 text-xs font-medium text-red-600">{{ $message }}</p>
                            @else
                                <p class="mt-1 text-xs text-slate-500">Pilih tanggal, bulan, dan tahun sesuai dokumen resmi.</p>
                            @enderror
                        </div>
                        <div>
                            <label class="mb-1.5 block text-xs font-bold uppercase tracking-wide text-slate-500">Agama <x-camaba.required /></label>
                            <select wire:model="religion" class="block w-full rounded-lg border border-slate-300 px-3 py-2.5 text-sm focus:border-unmaris-blue focus:outline-none focus:ring-1 focus:ring-unmaris-blue @error('religion') border-red-500 focus:border-red-500 focus:ring-red-500 @enderror">
                                <option value="">Pilih</option>
                                @foreach (['Katolik', 'Protestan', 'Islam', 'Hindu', 'Buddha', 'Konghucu', 'Lainnya'] as $option)
                                    <option value="{{ $option }}">{{ $option }}</option>
                                @endforeach
                            </select>
                            @error('religion')
                                <p class="mt-1.5 text-xs font-medium text-red-600">{{ $message }}</p>
                            @enderror
                        </div>
                        <div>
                            <label class="mb-1.5 block text-xs font-bold uppercase tracking-wide text-slate-500">Nomor HP / WhatsApp <x-camaba.required /></label>
                            <input type="tel" wire:model="phone" class="block w-full rounded-lg border border-slate-300 px-3 py-2.5 text-sm focus:border-unmaris-blue focus:outline-none focus:ring-1 focus:ring-unmaris-blue @error('phone') border-red-500 focus:border-red-500 focus:ring-red-500 @enderror" placeholder="08xxxxxxxxxx">
                            @error('phone')
                                <p class="mt-1.5 text-xs font-medium text-red-600">{{ $message }}</p>
                            @enderror
                        </div>
                        <div class="sm:col-span-2">
                            <label class="mb-1.5 block text-xs font-bold uppercase tracking-wide text-slate-500">Alamat Sesuai KTP <x-camaba.required /></label>
                            <textarea rows="3" wire:model="address" class="block w-full rounded-lg border border-slate-300 px-3 py-2.5 text-sm focus:border-unmaris-blue focus:outline-none focus:ring-1 focus:ring-unmaris-blue @error('address') border-red-500 focus:border-red-500 focus:ring-red-500 @enderror"></textarea>
                            @error('address')
                                <p class="mt-1.5 text-xs font-medium text-red-600">{{ $message }}</p>
                            @else
                                <p class="mt-1.5 text-xs text-slate-500">Masukkan alamat lengkap sesuai KTP atau Kartu Keluarga, termasuk nama jalan, RT/RW, nomor rumah, dusun, atau keterangan alamat lainnya.</p>
                            @enderror
                        </div>

                        <div class="sm:col-span-2">
                            <div wire:loading wire:target="province,regency,district,village" class="flex items-center gap-2 rounded-lg bg-brand-50 px-3 py-2 text-xs font-medium text-brand-700">
                                <svg class="h-4 w-4 animate-spin" viewBox="0 0 24 24" fill="none" aria-hidden="true">
                                    <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                                    <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4z"></path>
                                </svg>
                                Memuat data wilayah...
                            </div>
                        </div>

                        <x-camaba.searchable-select
                            property="province"
                            label="Provinsi"
                            :options="$provinces"
                            :value="$province"
                            placeholder="Pilih provinsi"
                            required
                        />

                        <x-camaba.searchable-select
                            property="regency"
                            label="Kabupaten/Kota"
                            :options="$regencies"
                            :value="$regency"
                            placeholder="Pilih kabupaten/kota"
                            :disabled="$province === ''"
                            disabled-hint="Pilih provinsi terlebih dahulu"
                            required
                        />

                        <x-camaba.searchable-select
                            property="district"
                            label="Kecamatan"
                            :options="$districts"
                            :value="$district"
                            placeholder="Pilih kecamatan"
                            :disabled="$regency === ''"
                            disabled-hint="Pilih kabupaten/kota terlebih dahulu"
                            required
                        />

                        <x-camaba.searchable-select
                            property="village"
                            label="Desa/Kelurahan"
                            :options="$villages"
                            :value="$village"
                            placeholder="Pilih desa/kelurahan"
                            :disabled="$district === ''"
                            disabled-hint="Pilih kecamatan terlebih dahulu"
                            required
                        />

                        <div>
                            <label class="mb-1.5 block text-xs font-bold uppercase tracking-wide text-slate-500">Kode Pos (opsional)</label>
                            <input type="text" inputmode="numeric" maxlength="5" wire:model.blur="postal_code" class="block w-full rounded-lg border border-slate-300 px-3 py-2.5 text-sm focus:border-unmaris-blue focus:outline-none focus:ring-1 focus:ring-unmaris-blue @error('postal_code') border-red-500 focus:border-red-500 focus:ring-red-500 @enderror" placeholder="cth. 87254">
                            <p class="mt-1 text-xs text-slate-500">Terisi otomatis dari desa/kelurahan. Anda tetap dapat mengubahnya.</p>
                            @error('postal_code')
                                <p class="mt-1.5 text-xs font-medium text-red-600">{{ $message }}</p>
                            @enderror
                        </div>
                    </div>

                    <div class="mt-5 flex justify-end">
                        <button type="button" wire:click="saveProfile" wire:loading.attr="disabled" class="inline-flex min-h-[44px] items-center justify-center rounded-lg bg-unmaris-blue px-5 py-2.5 text-sm font-bold text-white hover:bg-blue-900 disabled:opacity-60">
                            Simpan & Lanjut
                        </button>
                    </div>
                </x-camaba.card>
            @elseif ($step === 2)
                <x-camaba.card>
                    <h2 class="text-sm font-bold text-slate-900">2. Pendidikan</h2>
                    <div class="mt-4 grid gap-4 sm:grid-cols-2">
                        <div class="sm:col-span-2">
                            <label class="mb-1.5 block text-xs font-bold uppercase tracking-wide text-slate-500">Nama Sekolah <x-camaba.required /></label>
                            <input type="text" wire:model="school_name" class="block w-full rounded-lg border border-slate-300 px-3 py-2.5 text-sm focus:border-unmaris-blue focus:outline-none focus:ring-1 focus:ring-unmaris-blue @error('school_name') border-red-500 focus:border-red-500 focus:ring-red-500 @enderror">
                        </div>
                        @error('school_name')
                            <p class="mt-1.5 text-xs font-medium text-red-600">{{ $message }}</p>
                        @enderror
                        <div>
                            <label class="mb-1.5 block text-xs font-bold uppercase tracking-wide text-slate-500">Jenis Sekolah <x-camaba.required /></label>
                            <select wire:model="school_type" class="block w-full rounded-lg border border-slate-300 px-3 py-2.5 text-sm focus:border-unmaris-blue focus:outline-none focus:ring-1 focus:ring-unmaris-blue @error('school_type') border-red-500 focus:border-red-500 focus:ring-red-500 @enderror">
                                <option value="">Pilih</option>
                                @foreach (['SMA', 'SMK', 'MA', 'Paket C', 'Lainnya'] as $option)
                                    <option value="{{ $option }}">{{ $option }}</option>
                                @endforeach
                            </select>
                            @error('school_type')
                                <p class="mt-1.5 text-xs font-medium text-red-600">{{ $message }}</p>
                            @enderror
                        </div>
                        <div>
                            <label class="mb-1.5 block text-xs font-bold uppercase tracking-wide text-slate-500">Tahun Lulus <x-camaba.required /></label>
                            <input type="number" min="1990" max="{{ date('Y') + 1 }}" wire:model="graduation_year" class="block w-full rounded-lg border border-slate-300 px-3 py-2.5 text-sm focus:border-unmaris-blue focus:outline-none focus:ring-1 focus:ring-unmaris-blue @error('graduation_year') border-red-500 focus:border-red-500 focus:ring-red-500 @enderror">
                        </div>
                        @error('graduation_year')
                            <p class="mt-1.5 text-xs font-medium text-red-600">{{ $message }}</p>
                        @enderror
                        <div class="sm:col-span-2">
                            <label class="mb-1.5 block text-xs font-bold uppercase tracking-wide text-slate-500">Alamat Sekolah (opsional)</label>
                            <input type="text" wire:model="school_address" class="block w-full rounded-lg border border-slate-300 px-3 py-2.5 text-sm focus:border-unmaris-blue focus:outline-none focus:ring-1 focus:ring-unmaris-blank">
                        </div>
                    </div>
                    <div class="mt-5 flex flex-col-reverse gap-2 sm:flex-row sm:justify-between">
                        <button type="button" wire:click="goTo(1)" class="inline-flex min-h-[44px] items-center justify-center rounded-lg border border-slate-300 bg-white px-5 py-2.5 text-sm font-semibold text-slate-700 hover:bg-slate-50">Kembali</button>
                        <button type="button" wire:click="saveEducation" wire:loading.attr="disabled" class="inline-flex min-h-[44px] items-center justify-center rounded-lg bg-unmaris-blue px-5 py-2.5 text-sm font-bold text-white hover:bg-blue-900 disabled:opacity-60">Simpan & Lanjut</button>
                    </div>
                </x-camaba.card>
            @elseif ($step === 3)
                <x-camaba.card>
                    <h2 class="text-sm font-bold text-slate-900">3. Data Orang Tua / Wali</h2>
                    <div class="mt-4 grid gap-4 sm:grid-cols-2">
                        @foreach ([
                            ['father_name', 'Nama Ayah', 'text', true],
                            ['father_nik', 'NIK Ayah (opsional)', 'text', false],
                            ['father_education', 'Pendidikan Ayah', 'text', true],
                            ['father_occupation', 'Pekerjaan Ayah', 'text', true],
                        ] as $field)
                            <div>
                                <label class="mb-1.5 block text-xs font-bold uppercase tracking-wide text-slate-500">{{ $field[1] }}@if ($field[3]) <x-camaba.required />@endif</label>
                                <input type="{{ $field[2] }}" wire:model="{{ $field[0] }}" class="block w-full rounded-lg border border-slate-300 px-3 py-2.5 text-sm focus:border-unmaris-blue focus:outline-none focus:ring-1 focus:ring-unmaris-blue @error($field[0]) border-red-500 focus:border-red-500 focus:ring-red-500 @enderror">
                                @error($field[0])
                                    <p class="mt-1.5 text-xs font-medium text-red-600">{{ $message }}</p>
                                @enderror
                            </div>
                        @endforeach
                        @foreach ([
                            ['mother_name', 'Nama Ibu', 'text', true],
                            ['mother_nik', 'NIK Ibu (opsional)', 'text', false],
                            ['mother_education', 'Pendidikan Ibu', 'text', true],
                            ['mother_occupation', 'Pekerjaan Ibu', 'text', true],
                        ] as $field)
                            <div>
                                <label class="mb-1.5 block text-xs font-bold uppercase tracking-wide text-slate-500">{{ $field[1] }}@if ($field[3]) <x-camaba.required />@endif</label>
                                <input type="{{ $field[2] }}" wire:model="{{ $field[0] }}" class="block w-full rounded-lg border border-slate-300 px-3 py-2.5 text-sm focus:border-unmaris-blue focus:outline-none focus:ring-1 focus:ring-unmaris-blue @error($field[0]) border-red-500 focus:border-red-500 focus:ring-red-500 @enderror">
                                @error($field[0])
                                    <p class="mt-1.5 text-xs font-medium text-red-600">{{ $message }}</p>
                                @enderror
                            </div>
                        @endforeach
                        <div>
                            <label class="mb-1.5 block text-xs font-bold uppercase tracking-wide text-slate-500">Status Ayah <x-camaba.required /></label>
                            <select wire:model="father_status" class="block w-full rounded-lg border border-slate-300 px-3 py-2.5 text-sm focus:border-unmaris-blue focus:outline-none focus:ring-1 focus:ring-unmaris-blue @error('father_status') border-red-500 focus:border-red-500 focus:ring-red-500 @enderror">
                                <option value="alive">Masih hidup</option>
                                <option value="deceased">Meninggal</option>
                            </select>
                            @error('father_status')
                                <p class="mt-1.5 text-xs font-medium text-red-600">{{ $message }}</p>
                            @enderror
                        </div>
                        <div>
                            <label class="mb-1.5 block text-xs font-bold uppercase tracking-wide text-slate-500">Status Ibu <x-camaba.required /></label>
                            <select wire:model="mother_status" class="block w-full rounded-lg border border-slate-300 px-3 py-2.5 text-sm focus:border-unmaris-blue focus:outline-none focus:ring-1 focus:ring-unmaris-blue @error('mother_status') border-red-500 focus:border-red-500 focus:ring-red-500 @enderror">
                                <option value="alive">Masih hidup</option>
                                <option value="deceased">Meninggal</option>
                            </select>
                            @error('mother_status')
                                <p class="mt-1.5 text-xs font-medium text-red-600">{{ $message }}</p>
                            @enderror
                        </div>
                    </div>

                    <div class="mt-6 border-t border-slate-100 pt-4">
                        <p class="text-xs font-bold uppercase tracking-wide text-slate-400">Wali (opsional)</p>
                        <div class="mt-3 grid gap-4 sm:grid-cols-2">
                            @foreach ([
                                ['guardian_name', 'Nama Wali'],
                                ['guardian_relation', 'Hubungan dengan Pendaftar'],
                                ['guardian_phone', 'Nomor HP Wali'],
                                ['guardian_occupation', 'Pekerjaan Wali'],
                            ] as $field)
                                <div>
                                    <label class="mb-1.5 block text-xs font-bold uppercase tracking-wide text-slate-500">{{ $field[1] }}</label>
                                    <input type="text" wire:model="{{ $field[0] }}" class="block w-full rounded-lg border border-slate-300 px-3 py-2.5 text-sm focus:border-unmaris-blue focus:outline-none focus:ring-1 focus:ring-unmaris-blank">
                                </div>
                            @endforeach
                        </div>
                    </div>

                    <div class="mt-5 flex flex-col-reverse gap-2 sm:flex-row sm:justify-between">
                        <button type="button" wire:click="goTo(2)" class="inline-flex min-h-[44px] items-center justify-center rounded-lg border border-slate-300 bg-white px-5 py-2.5 text-sm font-semibold text-slate-700 hover:bg-slate-50">Kembali</button>
                        <button type="button" wire:click="saveFamily" wire:loading.attr="disabled" class="inline-flex min-h-[44px] items-center justify-center rounded-lg bg-unmaris-blue px-5 py-2.5 text-sm font-bold text-white hover:bg-blue-900 disabled:opacity-60">Simpan & Lanjut</button>
                    </div>
                </x-camaba.card>
            @elseif ($step === 4)
                <x-camaba.card>
                    <h2 class="text-sm font-bold text-slate-900">4. Jalur dan Program Studi</h2>
                    <div class="mt-4 grid gap-4 sm:grid-cols-2">
                        <div>
                            <label class="mb-1.5 block text-xs font-bold uppercase tracking-wide text-slate-500">Gelombang</label>
                            <select wire:model="admission_wave_id" class="block w-full rounded-lg border border-slate-300 px-3 py-2.5 text-sm focus:border-unmaris-blue focus:outline-none focus:ring-1 focus:ring-unmaris-blue @error('admission_wave_id') border-red-500 focus:border-red-500 focus:ring-red-500 @enderror">
                                <option value="">Tidak memilih gelombang</option>
                                @foreach ($waves as $wave)
                                    <option value="{{ $wave->id }}">{{ $wave->name }} ({{ $wave->registration_start->translatedFormat('d M') }} – {{ $wave->registration_end->translatedFormat('d M Y') }})</option>
                                @endforeach
                            </select>
                            @error('admission_wave_id')
                                <p class="mt-1.5 text-xs font-medium text-red-600">{{ $message }}</p>
                            @enderror
                        </div>
                        <div>
                            <label class="mb-1.5 block text-xs font-bold uppercase tracking-wide text-slate-500">Jalur Penerimaan <x-camaba.required /></label>
                            <select wire:model="admission_path_id" class="block w-full rounded-lg border border-slate-300 px-3 py-2.5 text-sm focus:border-unmaris-blue focus:outline-none focus:ring-1 focus:ring-unmaris-blue @error('admission_path_id') border-red-500 focus:border-red-500 focus:ring-red-500 @enderror">
                                <option value="">Pilih jalur</option>
                                @foreach ($paths as $path)
                                    <option value="{{ $path->id }}">{{ $path->name }}</option>
                                @endforeach
                            </select>
                            @error('admission_path_id')
                                <p class="mt-1.5 text-xs font-medium text-red-600">{{ $message }}</p>
                            @enderror
                        </div>
                        <div>
                            <label class="mb-1.5 block text-xs font-bold uppercase tracking-wide text-slate-500">Pilihan Program Studi 1 <x-camaba.required /></label>
                            <select wire:model="study_program_choice_1_id" class="block w-full rounded-lg border border-slate-300 px-3 py-2.5 text-sm focus:border-unmaris-blue focus:outline-none focus:ring-1 focus:ring-unmaris-blue @error('study_program_choice_1_id') border-red-500 focus:border-red-500 focus:ring-red-500 @enderror">
                                <option value="">Pilih program studi</option>
                                @foreach ($programs as $program)
                                    <option value="{{ $program->id }}">{{ $program->name }} ({{ $program->degree }})</option>
                                @endforeach
                            </select>
                            @error('study_program_choice_1_id')
                                <p class="mt-1.5 text-xs font-medium text-red-600">{{ $message }}</p>
                            @enderror
                        </div>
                        <div>
                            <label class="mb-1.5 block text-xs font-bold uppercase tracking-wide text-slate-500">Pilihan Program Studi 2 (opsional)</label>
                            <select wire:model="study_program_choice_2_id" class="block w-full rounded-lg border border-slate-300 px-3 py-2.5 text-sm focus:border-unmaris-blue focus:outline-none focus:ring-1 focus:ring-unmaris-blue @error('study_program_choice_2_id') border-red-500 focus:border-red-500 focus:ring-red-500 @enderror">
                                <option value="">Tidak memilih</option>
                                @foreach ($programs as $program)
                                    <option value="{{ $program->id }}">{{ $program->name }} ({{ $program->degree }})</option>
                                @endforeach
                            </select>
                            @error('study_program_choice_2_id')
                                <p class="mt-1.5 text-xs font-medium text-red-600">{{ $message }}</p>
                            @enderror
                        </div>
                    </div>
                    <div class="mt-5 flex flex-col-reverse gap-2 sm:flex-row sm:justify-between">
                        <button type="button" wire:click="goTo(3)" class="inline-flex min-h-[44px] items-center justify-center rounded-lg border border-slate-300 bg-white px-5 py-2.5 text-sm font-semibold text-slate-700 hover:bg-slate-50">Kembali</button>
                        <button type="button" wire:click="saveChoices" wire:loading.attr="disabled" class="inline-flex min-h-[44px] items-center justify-center rounded-lg bg-unmaris-blue px-5 py-2.5 text-sm font-bold text-white hover:bg-blue-900 disabled:opacity-60">Simpan & Lanjut</button>
                    </div>
                </x-camaba.card>
            @else
                <x-camaba.card>
                    <h2 class="text-sm font-bold text-slate-900">5. Ringkasan Pendaftaran</h2>
                    <div class="mt-4 grid gap-4 sm:grid-cols-2">
                        <div class="rounded-lg bg-slate-50 p-4">
                            <p class="text-xs font-bold uppercase tracking-wide text-slate-400">Data Pribadi</p>
                            <p class="mt-2 text-sm font-semibold text-slate-800">{{ auth()->user()->name }}</p>
                            <p class="text-xs text-slate-500">NIK {{ $application->profile?->nik ?? '-' }}</p>
                            <p class="text-xs text-slate-500">{{ $application->profile?->birth_place ?? '-' }}, {{ $application->profile?->birth_date?->translatedFormat('d M Y') ?? '-' }}</p>
                            <p class="mt-1 text-xs text-slate-500">{{ $application->profile?->address ?? '-' }}</p>
                        </div>
                        <div class="rounded-lg bg-slate-50 p-4">
                            <p class="text-xs font-bold uppercase tracking-wide text-slate-400">Pendidikan</p>
                            <p class="mt-2 text-sm font-semibold text-slate-800">{{ $application->education?->school_name ?? '-' }}</p>
                            <p class="text-xs text-slate-500">{{ $application->education?->school_type ?? '-' }} &middot; Lulus {{ $application->education?->graduation_year ?? '-' }}</p>
                        </div>
                        <div class="rounded-lg bg-slate-50 p-4">
                            <p class="text-xs font-bold uppercase tracking-wide text-slate-400">Orang Tua</p>
                            <p class="mt-2 text-sm font-semibold text-slate-800">{{ $application->family?->father_name ?? '-' }}</p>
                            <p class="text-xs text-slate-500">Ayah &middot; {{ $application->family?->father_occupation ?? '-' }}</p>
                            <p class="mt-1 text-sm font-semibold text-slate-800">{{ $application->family?->mother_name ?? '-' }}</p>
                            <p class="text-xs text-slate-500">Ibu &middot; {{ $application->family?->mother_occupation ?? '-' }}</p>
                        </div>
                        <div class="rounded-lg bg-slate-50 p-4">
                            <p class="text-xs font-bold uppercase tracking-wide text-slate-400">Pilihan</p>
                            <p class="mt-2 text-sm font-semibold text-slate-800">{{ $application->firstChoice?->name ?? '-' }}</p>
                            <p class="text-xs text-slate-500">{{ $application->firstChoice?->degree ?? '-' }} &middot; {{ $application->admissionPath?->name ?? '-' }}</p>
                            <p class="mt-1 text-xs text-slate-500">Pilihan 2: {{ $application->secondChoice?->name ?? 'Tidak memilih' }}</p>
                        </div>
                    </div>

                    <x-camaba.alert tone="info" class="mt-4">Langkah berikutnya adalah mengunggah dokumen wajib, lalu mengajukan pendaftaran.</x-camaba.alert>

                    <div class="mt-5 flex flex-col gap-2 sm:flex-row sm:justify-between">
                        <button type="button" wire:click="goTo(4)" class="inline-flex min-h-[44px] items-center justify-center rounded-lg border border-slate-300 bg-white px-5 py-2.5 text-sm font-semibold text-slate-700 hover:bg-slate-50">Kembali</button>
                        <x-camaba.button href="{{ route('camaba.dokumen') }}" variant="primary">Lanjut ke Dokumen</x-camaba.button>
                    </div>
                </x-camaba.card>
            @endif
        @endif
    @endif
</div>