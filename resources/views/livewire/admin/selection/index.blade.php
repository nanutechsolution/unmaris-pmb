<div class="adm-page">
    <x-admin.page-header title="Seleksi & Kelulusan" eyebrow="Keputusan" subtitle="Tetapkan nilai, keputusan kelulusan, dan umumkan hasil kepada pendaftar.">
        <x-slot:actions>
            <a href="{{ route('admin.dashboard') }}" class="adm-btn-secondary"><x-admin.icon name="home" class="h-4 w-4" /> Dashboard</a>
        </x-slot:actions>
    </x-admin.page-header>

    @if (session('status'))
        <x-admin.alert type="success">{{ session('status') }}</x-admin.alert>
    @endif
    @error('decision') <x-admin.alert type="warning">{{ $message }}</x-admin.alert> @enderror
    @error('announce') <x-admin.alert type="warning">{{ $message }}</x-admin.alert> @enderror

    <x-admin.card :padding="false">
        <div class="adm-toolbar">
            <div class="adm-filter sm:min-w-[240px] sm:flex-1">
                <div class="relative">
                    <span class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-3 text-slate-400"><x-admin.icon name="search" class="h-4 w-4" /></span>
                    <input type="search" wire:model.live.debounce.400ms="search" placeholder="Cari nama atau nomor pendaftaran..." class="adm-input pl-9">
                </div>
            </div>
            <div class="adm-filter sm:w-60">
                <select wire:model.live="filter" class="adm-select">
                    <option value="ready">Siap diseleksi</option>
                    <option value="passed">Lulus</option>
                    <option value="failed">Tidak lulus</option>
                    <option value="unannounced">Belum diumumkan</option>
                    <option value="">Semua terverifikasi</option>
                </select>
            </div>
        </div>

        @if ($applications->isEmpty())
            <x-admin.empty-state icon="target" title="Belum ada peserta seleksi" description="Pendaftar akan muncul di sini setelah pembayaran dan dokumennya terverifikasi." />
        @else
            <div class="divide-y divide-slate-100">
                @foreach ($applications as $application)
                    @php($selection = $application->selection)
                    <div class="flex flex-col gap-4 px-5 py-4 xl:flex-row xl:items-center" wire:key="selection-{{ $application->id }}">
                        <div class="flex min-w-0 flex-1 items-start gap-3">
                            <x-admin.avatar :name="$application->user?->name ?? '?'" size="sm" />
                            <div class="min-w-0">
                                <div class="flex flex-wrap items-center gap-2">
                                    <p class="text-sm font-semibold text-slate-900">{{ $application->user?->name ?? '-' }}</p>
                                    <x-admin.badge :tone="$application->status->tone()" dot>{{ $application->status->label() }}</x-admin.badge>
                                    @if ($selection && $selection->announced_at)
                                        <x-admin.badge tone="green">Diumumkan</x-admin.badge>
                                    @elseif ($selection && $selection->status->value !== 'pending')
                                        <x-admin.badge tone="yellow">Belum diumumkan</x-admin.badge>
                                    @endif
                                </div>
                                <p class="mt-0.5 text-xs text-slate-500">{{ $application->registration_number ?? '-' }} · {{ $application->firstChoice?->label() ?? '-' }}</p>
                                @if ($selection && $selection->status->value !== 'pending')
                                    <p class="mt-1 text-xs text-slate-500">
                                        Nilai akhir <span class="font-bold text-slate-800">{{ $selection->final_score ?? '-' }}</span>
                                        @if ($selection->acceptedProgram) · Diterima di {{ $selection->acceptedProgram->name }} @endif
                                    </p>
                                @endif
                            </div>
                        </div>

                        <div class="flex flex-wrap items-center gap-2">
                            <a href="{{ route('admin.applications.show', $application) }}" class="adm-btn-ghost adm-btn-sm">Detail</a>
                            <button type="button" wire:click="openDecision({{ $application->id }})" class="adm-btn-secondary adm-btn-sm">
                                {{ $selection && $selection->status->value !== 'pending' ? 'Ubah Keputusan' : 'Tetapkan Keputusan' }}
                            </button>
                            @if ($canPublish && $selection && $selection->status->value !== 'pending' && ! $selection->announced_at)
                                <button type="button" wire:click="announce({{ $application->id }})" wire:loading.attr="disabled" class="adm-btn-primary adm-btn-sm">
                                    Umumkan
                                </button>
                            @endif
                        </div>
                    </div>
                @endforeach
            </div>
            <div class="border-t border-slate-100 px-4 py-3">{{ $applications->links() }}</div>
        @endif
    </x-admin.card>

    @if ($editing)
        <div class="fixed inset-0 z-50 flex items-end justify-center bg-slate-900/60 p-0 backdrop-blur-sm sm:items-center sm:p-4" wire:key="selection-modal">
            <div class="max-h-[92vh] w-full max-w-xl overflow-y-auto rounded-t-2xl bg-white shadow-2xl sm:rounded-2xl">
                <div class="flex items-start justify-between gap-3 border-b border-slate-100 px-5 py-4">
                    <div>
                        <h2 class="text-sm font-bold text-slate-900">Keputusan Seleksi</h2>
                        <p class="mt-0.5 text-xs text-slate-500">{{ $editing->user?->name }} · {{ $editing->registration_number }}</p>
                    </div>
                    <button type="button" wire:click="closeDecision" class="adm-btn-icon" aria-label="Tutup"><x-admin.icon name="x" class="h-5 w-5" /></button>
                </div>

                <div class="grid gap-4 px-5 py-4 sm:grid-cols-2">
                    <div>
                        <label class="adm-label" for="written-score">Nilai Tes Tulis (0–100)</label>
                        <input id="written-score" type="number" min="0" max="100" step="0.01" wire:model="written_score" class="adm-input" placeholder="Opsional">
                        @error('written_score') <span class="adm-error">{{ $message }}</span> @enderror
                    </div>
                    <div>
                        <label class="adm-label" for="interview-score">Nilai Wawancara (0–100)</label>
                        <input id="interview-score" type="number" min="0" max="100" step="0.01" wire:model="interview_score" class="adm-input" placeholder="Opsional">
                        @error('interview_score') <span class="adm-error">{{ $message }}</span> @enderror
                    </div>
                    <div>
                        <label class="adm-label" for="decision">Keputusan</label>
                        <select id="decision" wire:model.live="decision" class="adm-select">
                            <option value="passed">Lulus Seleksi</option>
                            <option value="failed">Tidak Lulus</option>
                        </select>
                        @error('decision') <span class="adm-error">{{ $message }}</span> @enderror
                    </div>
                    <div>
                        <label class="adm-label" for="accepted-program">Program Studi Diterima</label>
                        <select id="accepted-program" wire:model="accepted_program_id" class="adm-select" @disabled($decision !== 'passed')>
                            <option value="">Ikuti pilihan pertama</option>
                            @foreach ($programs as $program)
                                <option value="{{ $program->id }}">{{ $program->label() }}</option>
                            @endforeach
                        </select>
                        @error('accepted_program_id') <span class="adm-error">{{ $message }}</span> @enderror
                    </div>
                    <div class="sm:col-span-2">
                        <label class="adm-label" for="decision-notes">Catatan Keputusan (opsional)</label>
                        <textarea id="decision-notes" rows="3" wire:model="notes" class="adm-textarea" placeholder="Catatan yang dapat dilihat pendaftar..."></textarea>
                        @error('notes') <span class="adm-error">{{ $message }}</span> @enderror
                        <p class="mt-1 text-xs text-slate-500">Catatan ini akan dibaca pendaftar setelah hasil diumumkan. Tulis hanya informasi yang pantas disampaikan kepada pendaftar — jangan isi dengan detail nilai internal, pertimbangan pemeriksaan internal, atau alasan koreksi.</p>
                    </div>
                    @if ($isCorrection)
                        <div class="sm:col-span-2">
                            <label class="adm-label" for="correction-reason">Alasan Koreksi (wajib)</label>
                            <textarea id="correction-reason" rows="3" wire:model="correction_reason" class="adm-textarea" placeholder="Jelaskan alasan resmi perubahan keputusan seleksi..."></textarea>
                            @error('correction_reason') <span class="adm-error">{{ $message }}</span> @enderror
                        </div>
                    @endif
                    <div class="sm:col-span-2 rounded-lg bg-amber-50 px-4 py-3 text-xs text-amber-800">
                        Menyimpan keputusan tidak langsung menampilkan hasil ke pendaftar. Gunakan tombol <span class="font-semibold">Umumkan</span> setelah keputusan final.
                        @if ($isCorrection)
                            Mengubah keputusan yang sudah ditetapkan akan membatalkan pengumuman sebelumnya dan wajib disertai alasan koreksi.
                        @endif
                    </div>
                </div>

                <div class="flex flex-col-reverse gap-2 border-t border-slate-100 px-5 py-4 sm:flex-row sm:justify-end">
                    <button type="button" wire:click="closeDecision" class="adm-btn-secondary">Batal</button>
                    <button type="button" wire:click="saveDecision" wire:loading.attr="disabled" class="adm-btn-primary">Simpan Keputusan</button>
                </div>
            </div>
        </div>
    @endif
</div>
