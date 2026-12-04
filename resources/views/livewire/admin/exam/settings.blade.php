<div class="adm-page">
    <x-admin.page-header title="Alur Seleksi Ujian" eyebrow="Jadwal Ujian"
        subtitle="Tentukan alur seleksi default per periode dan override khusus per jalur penerimaan.">
        <x-slot:actions>
            <a href="{{ route('admin.exam.schedules.index') }}" class="adm-btn-secondary">
                <x-admin.icon name="calendar" class="h-4 w-4" /> Jadwal Ujian
            </a>
        </x-slot:actions>
    </x-admin.page-header>

    @if (session('status'))
        <x-admin.alert type="success">{{ session('status') }}</x-admin.alert>
    @endif
    @error('settings') <x-admin.alert type="warning">{{ $message }}</x-admin.alert> @enderror

    <div class="grid gap-6 xl:grid-cols-[1.15fr_0.85fr]">
        <x-admin.card title="Konfigurasi Alur" subtitle="Alur default berlaku untuk seluruh jalur kecuali memiliki override.">
            <div class="space-y-4">
                <div class="grid gap-4 sm:grid-cols-2">
                    <div>
                        <label class="adm-label" for="exam-period">Periode</label>
                        <select id="exam-period" wire:model.live="periodId" class="adm-input">
                            @foreach ($periods as $period)
                                <option value="{{ $period->id }}">{{ $period->name }}</option>
                            @endforeach
                        </select>
                        @error('periodId') <span class="adm-error">{{ $message }}</span> @enderror
                    </div>
                    <div>
                        <label class="adm-label" for="exam-path">Jalur</label>
                        <select id="exam-path" wire:model.live="pathId" class="adm-input">
                            <option value="">Default seluruh jalur</option>
                            @foreach ($paths as $path)
                                <option value="{{ $path->id }}">{{ $path->name }}</option>
                            @endforeach
                        </select>
                        @error('pathId') <span class="adm-error">{{ $message }}</span> @enderror
                    </div>
                </div>

                <div>
                    <label class="adm-label" for="exam-flow">Alur Seleksi</label>
                    <select id="exam-flow" wire:model="selection_flow" class="adm-input">
                        @foreach ($flows as $value => $label)
                            <option value="{{ $value }}">{{ $label }}</option>
                        @endforeach
                    </select>
                    @error('selection_flow') <span class="adm-error">{{ $message }}</span> @enderror
                </div>

                <div class="rounded-xl border border-slate-200 bg-slate-50 p-4">
                    <label class="flex items-start gap-3">
                        <input type="checkbox" wire:model.live="written_pass_enabled" class="mt-1 h-4 w-4 rounded border-slate-300 text-unmaris-blue focus:ring-unmaris-blue">
                        <span>
                            <span class="block text-sm font-semibold text-slate-800">Aktifkan batas nilai ujian tulis untuk lanjut wawancara</span>
                            <span class="mt-0.5 block text-xs text-slate-500">Jika dimatikan, peserta yang menghadiri ujian tulis dapat langsung dijadwalkan wawancara mengikuti alur seleksi.</span>
                        </span>
                    </label>

                    <div class="mt-3 grid gap-3 sm:grid-cols-3">
                        <div>
                            <label class="adm-label" for="written-pass">Nilai minimum</label>
                            <input id="written-pass" type="number" step="0.01" min="0" max="100" wire:model="written_pass_score" class="adm-input" @disabled(! $written_pass_enabled)>
                            @error('written_pass_score') <span class="adm-error">{{ $message }}</span> @enderror
                        </div>
                        <div>
                            <label class="adm-label" for="written-weight">Bobot tulis (%)</label>
                            <input id="written-weight" type="number" step="0.01" min="0" max="100" wire:model="written_weight" class="adm-input">
                            @error('written_weight') <span class="adm-error">{{ $message }}</span> @enderror
                        </div>
                        <div>
                            <label class="adm-label" for="interview-weight">Bobot wawancara (%)</label>
                            <input id="interview-weight" type="number" step="0.01" min="0" max="100" wire:model="interview_weight" class="adm-input">
                            @error('interview_weight') <span class="adm-error">{{ $message }}</span> @enderror
                        </div>
                    </div>
                </div>

                <div class="flex flex-wrap items-center gap-2">
                    <button type="button" wire:click="save" wire:loading.attr="disabled" class="adm-btn-primary">
                        <x-admin.icon name="check" class="h-4 w-4" /> Simpan Alur
                    </button>
                    @if ($hasOverride)
                        <button type="button" wire:click="removeOverride" wire:confirm="Hapus override jalur ini dan kembali ke default periode?" class="adm-btn-danger-soft">
                            <x-admin.icon name="trash" class="h-4 w-4" /> Hapus Override
                        </button>
                    @endif
                </div>
            </div>
        </x-admin.card>

        <x-admin.card title="Override per Jalur" subtitle="Daftar jalur yang memiliki alur berbeda dari default periode." :padding="false">
            @if ($overrides->isEmpty())
                <x-admin.empty-state icon="adjustments" title="Belum ada override"
                    description="Semua jalur saat ini mengikuti alur default periode." />
            @else
                <div class="divide-y divide-slate-100">
                    @foreach ($overrides as $override)
                        <div class="flex items-center justify-between gap-3 px-5 py-4" wire:key="override-{{ $override->id }}">
                            <div class="min-w-0">
                                <p class="text-sm font-semibold text-slate-900">{{ $override->admissionPath?->name ?? 'Jalur' }}</p>
                                <p class="text-xs text-slate-500">{{ $override->selection_flow?->label() }}</p>
                                @if ($override->written_pass_enabled)
                                    <p class="text-xs text-amber-600">Nilai minimum tulis: {{ rtrim(rtrim((string) $override->written_pass_score, '0'), '.') }}</p>
                                @endif
                            </div>
                            <button type="button" wire:click="$set('pathId', '{{ $override->admission_path_id }}')" class="adm-btn-ghost adm-btn-sm">Kelola</button>
                        </div>
                    @endforeach
                </div>
            @endif
        </x-admin.card>
    </div>
</div>
