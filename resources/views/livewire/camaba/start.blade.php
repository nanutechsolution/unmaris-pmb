<div class="space-y-5">
    @if ($setupError)
        <x-camaba.alert tone="warning">{{ $setupError }}</x-camaba.alert>
    @endif

    @if (! $application)
        <x-camaba.card class="text-center">
            <h1 class="text-lg font-bold text-slate-900">Pendaftaran belum dapat dimulai</h1>
            <p class="mt-2 text-sm text-slate-600">{{ $setupError ?? 'Belum ada periode pendaftaran aktif.' }}</p>
            <x-camaba.button href="{{ route('camaba.dashboard') }}" variant="secondary" class="mt-4">Kembali ke Beranda</x-camaba.button>
        </x-camaba.card>
    @else
        <div>
            <p class="text-xs font-bold uppercase tracking-[0.14em] text-unmaris-blue">Tahap 2 &middot; Mulai Pendaftaran</p>
            <h1 class="mt-1 text-2xl font-black tracking-tight text-slate-900">Pilih jalur dan program studi</h1>
            <p class="mt-1 text-sm text-slate-600">Periode pendaftaran ditampilkan otomatis. Tentukan jalur masuk, gelombang (opsional), dan program studi — setelah Anda mengonfirmasi pilihan, tagihan biaya pendaftaran diterbitkan dan Anda dapat melanjutkan ke pembayaran.</p>
        </div>

        @if ($isReadOnly)
            <x-camaba.alert tone="info" title="Pendaftaran sudah diajukan">Jalur, program studi, dan sumber informasi tidak dapat diubah lagi. Hubungi panitia bila ada kekeliruan.</x-camaba.alert>

            <x-camaba.card>
                <dl class="grid gap-4 text-sm sm:grid-cols-2">
                    <div><dt class="text-xs text-slate-500">Periode</dt><dd class="mt-0.5 font-semibold text-slate-800">{{ $application->admissionPeriod?->name ?? '-' }}</dd></div>
                    <div><dt class="text-xs text-slate-500">Jalur</dt><dd class="mt-0.5 font-semibold text-slate-800">{{ $application->admissionPath?->name ?? '-' }}</dd></div>
                    <div><dt class="text-xs text-slate-500">Pilihan 1</dt><dd class="mt-0.5 font-semibold text-slate-800">{{ $application->firstChoice?->name ?? '-' }}</dd></div>
                    <div><dt class="text-xs text-slate-500">Pilihan 2</dt><dd class="mt-0.5 font-semibold text-slate-800">{{ $application->secondChoice?->name ?? 'Tidak memilih' }}</dd></div>
                    <div><dt class="text-xs text-slate-500">Biaya pendaftaran</dt><dd class="mt-0.5 font-semibold text-slate-800">{{ $application->payment ? 'Rp '.number_format((float) $application->payment->amount, 0, ',', '.') : '-' }}</dd></div>
                    <div><dt class="text-xs text-slate-500">Sumber Informasi</dt><dd class="mt-0.5 font-semibold text-slate-800">{{ $application->registrationSourceLabel() }}@if ($application->registration_source_notes) &middot; {{ $application->registration_source_notes }} @endif</dd></div>
                </dl>
                <div class="mt-5 flex flex-col gap-2 sm:flex-row">
                    <x-camaba.button href="{{ route('camaba.formulir') }}" variant="primary">Lihat Formulir</x-camaba.button>
                    <x-camaba.button href="{{ route('camaba.pembayaran') }}" variant="secondary">Pembayaran</x-camaba.button>
                </div>
            </x-camaba.card>
        @else
            @if ($paymentLocked)
                <x-camaba.alert tone="warning" title="Pilihan terkunci">Bukti pembayaran Anda sudah diunggah. Jalur, program studi, dan sumber informasi tidak dapat diubah agar tagihan dan riwayat transaksi tetap konsisten. Hubungi panitia untuk perubahan.</x-camaba.alert>
            @endif

            @error('form')
                <x-camaba.alert tone="danger">{{ $message }}</x-camaba.alert>
            @enderror

            <form wire:submit="confirm" class="space-y-5">
                <x-camaba.card>
                    <h2 class="text-sm font-bold text-slate-900">Periode dan Jalur Masuk</h2>
                    <div class="mt-4 grid gap-4 sm:grid-cols-2">
                        <div>
                            <label class="mb-1.5 block text-xs font-bold uppercase tracking-wide text-slate-500">Periode Penerimaan</label>
                            <p class="flex min-h-[44px] items-center rounded-lg bg-slate-50 px-3 py-2.5 text-sm font-semibold text-slate-800">
                                {{ $period?->name ?? 'Pendaftaran' }}
                                @if ($period)
                                    <span class="ml-2 text-xs font-medium text-slate-500">{{ $period->registration_start?->translatedFormat('d M Y') }} – {{ $period->registration_end?->translatedFormat('d M Y') }}</span>
                                @endif
                            </p>
                        </div>
                        <div>
                            <label class="mb-1.5 block text-xs font-bold uppercase tracking-wide text-slate-500" for="admission_wave_id">Gelombang (opsional)</label>
                            <select id="admission_wave_id" wire:model="admission_wave_id" @disabled($paymentLocked)
                                    class="block w-full rounded-lg border border-slate-300 px-3 py-2.5 text-sm focus:border-unmaris-blue focus:outline-none focus:ring-1 focus:ring-unmaris-blue disabled:bg-slate-100 disabled:text-slate-400 @error('admission_wave_id') border-red-500 focus:border-red-500 focus:ring-red-500 @enderror">
                                <option value="">Tidak memilih gelombang</option>
                                @foreach ($waves as $wave)
                                    <option value="{{ $wave->id }}">{{ $wave->name }} ({{ $wave->registration_start->translatedFormat('d M') }} – {{ $wave->registration_end->translatedFormat('d M Y') }})</option>
                                @endforeach
                            </select>
                            @error('admission_wave_id') <p class="mt-1 text-xs font-medium text-red-600">{{ $message }}</p> @enderror
                        </div>
                        <div class="sm:col-span-2">
                            <label class="mb-1.5 block text-xs font-bold uppercase tracking-wide text-slate-500" for="admission_path_id">Jalur Masuk <x-camaba.required /></label>
                            <select id="admission_path_id" wire:model.live="admission_path_id" @disabled($paymentLocked)
                                    class="block w-full rounded-lg border border-slate-300 px-3 py-2.5 text-sm focus:border-unmaris-blue focus:outline-none focus:ring-1 focus:ring-unmaris-blue disabled:bg-slate-100 disabled:text-slate-400 @error('admission_path_id') border-red-500 focus:border-red-500 focus:ring-red-500 @enderror">
                                <option value="">Pilih jalur penerimaan</option>
                                @foreach ($paths as $path)
                                    <option value="{{ $path->id }}">{{ $path->name }} — Rp {{ number_format((float) (\App\Models\AdmissionFee::query()->where('admission_period_id', $period?->id)->where('admission_path_id', $path->id)->value('amount') ?? 0), 0, ',', '.') }}</option>
                                @endforeach
                            </select>
                            @error('admission_path_id') <p class="mt-1 text-xs font-medium text-red-600">{{ $message }}</p> @enderror
                            @if ($paths->isEmpty())
                                <p class="mt-1 text-xs text-slate-500">Belum ada jalur dengan biaya aktif untuk periode ini. Hubungi panitia PMB.</p>
                            @endif
                        </div>
                    </div>

                    <div class="mt-4 rounded-xl border border-royal-100 bg-royal-50 px-4 py-3 text-sm text-royal-900">
                        @if ($application->payment)
                            <p class="font-semibold">Tagihan biaya pendaftaran: Rp {{ number_format((float) $application->payment->amount, 0, ',', '.') }}</p>
                            <p class="mt-0.5 text-xs text-royal-800">Nomor tagihan {{ $application->payment->invoice_number }} &middot; Status: {{ $application->payment->status->label() }}</p>
                        @elseif ($fee)
                            <p class="font-semibold">Biaya pendaftaran jalur terpilih: Rp {{ number_format((float) $fee->amount, 0, ',', '.') }}</p>
                            <p class="mt-0.5 text-xs text-royal-800">Tagihan akan diterbitkan setelah Anda mengonfirmasi pilihan.</p>
                        @else
                            <p class="text-xs text-royal-800">Pilih jalur penerimaan untuk melihat biaya pendaftaran.</p>
                        @endif
                    </div>
                </x-camaba.card>

                <x-camaba.card>
                    <h2 class="text-sm font-bold text-slate-900">Program Studi</h2>
                    <p class="mt-1 text-xs text-slate-500">Hanya program studi yang tersedia pada jalur terpilih yang dapat dipilih.</p>
                    <div class="mt-4 grid gap-4 sm:grid-cols-2">
                        <div>
                            <label class="mb-1.5 block text-xs font-bold uppercase tracking-wide text-slate-500" for="study_program_choice_1_id">Pilihan Program Studi 1 <x-camaba.required /></label>
                            <select id="study_program_choice_1_id" wire:model="study_program_choice_1_id" @disabled($paymentLocked || ! $admission_path_id)
                                    class="block w-full rounded-lg border border-slate-300 px-3 py-2.5 text-sm focus:border-unmaris-blue focus:outline-none focus:ring-1 focus:ring-unmaris-blue disabled:bg-slate-100 disabled:text-slate-400 @error('study_program_choice_1_id') border-red-500 focus:border-red-500 focus:ring-red-500 @enderror">
                                <option value="">{{ $admission_path_id ? 'Pilih program studi' : 'Pilih jalur terlebih dahulu' }}</option>
                                @foreach ($programs as $program)
                                    <option value="{{ $program->id }}">{{ $program->name }} ({{ $program->degree }})</option>
                                @endforeach
                            </select>
                            @error('study_program_choice_1_id') <p class="mt-1 text-xs font-medium text-red-600">{{ $message }}</p> @enderror
                        </div>
                        <div>
                            <label class="mb-1.5 block text-xs font-bold uppercase tracking-wide text-slate-500" for="study_program_choice_2_id">Pilihan Program Studi 2 (opsional)</label>
                            <select id="study_program_choice_2_id" wire:model="study_program_choice_2_id" @disabled($paymentLocked || ! $admission_path_id)
                                    class="block w-full rounded-lg border border-slate-300 px-3 py-2.5 text-sm focus:border-unmaris-blue focus:outline-none focus:ring-1 focus:ring-unmaris-blue disabled:bg-slate-100 disabled:text-slate-400 @error('study_program_choice_2_id') border-red-500 focus:border-red-500 focus:ring-red-500 @enderror">
                                <option value="">Tidak memilih</option>
                                @foreach ($programs as $program)
                                    <option value="{{ $program->id }}">{{ $program->name }} ({{ $program->degree }})</option>
                                @endforeach
                            </select>
                            @error('study_program_choice_2_id') <p class="mt-1 text-xs font-medium text-red-600">{{ $message }}</p> @enderror
                        </div>
                    </div>
                </x-camaba.card>

                <x-camaba.card>
                    <h2 class="text-sm font-bold text-slate-900">Sumber Informasi</h2>
                    <p class="mt-1 text-xs text-slate-500">Beri tahu kami dari mana Anda mengetahui informasi PMB UNMARIS. Jawaban Anda membantu kami mengevaluasi promosi kampus.</p>
                    <div class="mt-4 grid gap-4 sm:grid-cols-2">
                        <div class="sm:col-span-2">
                            <label class="mb-1.5 block text-xs font-bold uppercase tracking-wide text-slate-500" for="registration_source">Dari mana Anda mengetahui informasi PMB UNMARIS? <x-camaba.required /></label>
                            <select id="registration_source" wire:model.live="registration_source" @disabled($paymentLocked)
                                    class="block w-full rounded-lg border border-slate-300 px-3 py-2.5 text-sm focus:border-unmaris-blue focus:outline-none focus:ring-1 focus:ring-unmaris-blue disabled:bg-slate-100 disabled:text-slate-400 @error('registration_source') border-red-500 focus:border-red-500 focus:ring-red-500 @enderror">
                                <option value="">Pilih sumber informasi</option>
                                @foreach ($sources as $value => $label)
                                    <option value="{{ $value }}">{{ $label }}</option>
                                @endforeach
                            </select>
                            @error('registration_source') <p class="mt-1 text-xs font-medium text-red-600">{{ $message }}</p> @enderror
                        </div>

                        @if ($registration_source === 'lainnya')
                            <div class="sm:col-span-2">
                                <label class="mb-1.5 block text-xs font-bold uppercase tracking-wide text-slate-500" for="registration_source_notes">Keterangan Sumber Informasi <x-camaba.required /></label>
                                <input id="registration_source_notes" type="text" wire:model="registration_source_notes" @disabled($paymentLocked)
                                       class="block w-full rounded-lg border border-slate-300 px-3 py-2.5 text-sm focus:border-unmaris-blue focus:outline-none focus:ring-1 focus:ring-unmaris-blue disabled:bg-slate-100 disabled:text-slate-400 @error('registration_source_notes') border-red-500 focus:border-red-500 focus:ring-red-500 @enderror"
                                       placeholder="Contoh: dari guru BK / orang tua / radio lokal">
                                @error('registration_source_notes') <p class="mt-1 text-xs font-medium text-red-600">{{ $message }}</p> @enderror
                            </div>
                        @endif
                    </div>
                </x-camaba.card>

                @if ($paymentLocked)
                    <x-camaba.button href="{{ route('camaba.pembayaran') }}" variant="primary">Buka Pembayaran</x-camaba.button>
                @else
                    <button type="submit" wire:loading.attr="disabled"
                            class="inline-flex min-h-[48px] w-full items-center justify-center rounded-lg bg-unmaris-blue px-5 py-2.5 text-sm font-bold text-white transition hover:bg-blue-900 disabled:opacity-60 sm:w-auto">
                        <span wire:loading.remove wire:target="confirm">Konfirmasi dan Lanjut ke Pembayaran</span>
                        <span wire:loading wire:target="confirm">Memproses...</span>
                    </button>
                @endif
            </form>
        @endif
    @endif
</div>
