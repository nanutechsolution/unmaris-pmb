<div class="adm-page">
    <x-admin.page-header title="Buat Draft Pembayaran Komisi" eyebrow="Referensi & Komisi" subtitle="Pilih satu referer, lalu pilih komisi eligible miliknya. Pembuatan draft selalu divalidasi ulang oleh service.">
        <x-slot:actions>
            <a href="{{ route('admin.referrals.payouts') }}" class="adm-btn-secondary">Daftar Batch</a>
        </x-slot:actions>
    </x-admin.page-header>

    <div class="flex flex-wrap gap-2">
        <a href="{{ route('admin.referrals.index') }}" class="adm-btn-secondary adm-btn-sm">Daftar Komisi</a>
        <a href="{{ route('admin.referrals.payouts') }}" class="adm-btn-secondary adm-btn-sm">Batch Pembayaran</a>
        <span class="adm-btn-primary adm-btn-sm">Buat Draft</span>
        <a href="{{ route('admin.referrals.mapping') }}" class="adm-btn-secondary adm-btn-sm">Pemetaan Referer Lama</a>
    </div>

    @if (session('status'))
        <x-admin.alert type="success">{{ session('status') }}</x-admin.alert>
    @endif
    @error('create') <x-admin.alert type="warning">{{ $message }}</x-admin.alert> @enderror

    @if ($createdPayoutNumber)
        <x-admin.alert type="success">
            Draft {{ $createdPayoutNumber }} berhasil dibuat.
            @if ($createdPayoutId)
                <a href="{{ route('admin.referrals.payouts.show', $createdPayoutId) }}" class="font-bold underline">Buka detail batch</a>
            @endif
        </x-admin.alert>
    @endif

    <x-admin.card title="Langkah 1 — Pilih Referer" subtitle="Hanya referer aktif dengan komisi eligible yang ditampilkan.">
        <label class="adm-label" for="create-referrer">Referer penerima batch</label>
        <select id="create-referrer" wire:model.live="referrerId" class="adm-input sm:max-w-md">
            <option value="">— Pilih referer —</option>
            @foreach ($referrerOptions as $option)
                <option value="{{ $option->id }}">
                    {{ $option->name }} — {{ $option->eligible_count }} komisi · {{ $formatRupiah($option->eligible_total) }}
                </option>
            @endforeach
        </select>
        @error('referrerId') <span class="adm-error">{{ $message }}</span> @enderror
        @if ($referrerOptions->isEmpty())
            <p class="mt-2 text-xs text-slate-500">Tidak ada referer aktif dengan komisi eligible saat ini.</p>
        @endif
    </x-admin.card>

    <x-admin.card title="Langkah 2 — Pilih Komisi Eligible" subtitle="Hanya komisi eligible milik referer terpilih. Eligibility diperiksa ulang service saat draft disimpan.">
        @if ($referrerId)
            <div class="adm-filter sm:max-w-md">
                <label class="adm-label" for="create-search">Cari pendaftar</label>
                <input id="create-search" type="search" wire:model.live.debounce.400ms="search" class="adm-input" placeholder="Nama pendaftar atau nomor pendaftaran...">
            </div>

            @if ($commissions->isEmpty())
                <x-admin.empty-state icon="banknotes" title="Tidak ada komisi eligible" description="Referer ini tidak memiliki komisi yang dapat dimasukkan ke batch saat ini." />
            @else
                <div class="mt-4 overflow-x-auto">
                    <table class="adm-table">
                        <thead class="adm-thead">
                            <tr>
                                <th class="adm-th w-10"><span class="sr-only">Pilih</span></th>
                                <th class="adm-th">Pendaftar</th>
                                <th class="adm-th">Jalur</th>
                                <th class="adm-th">Nominal</th>
                                <th class="adm-th">Pembayaran Pendaftar Terverifikasi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100 bg-white">
                            @foreach ($commissions as $commission)
                                <tr class="adm-tr" wire:key="create-commission-{{ $commission->id }}">
                                    <td class="adm-td">
                                        <input type="checkbox" wire:model.live="selectedIds" value="{{ $commission->id }}" class="h-4 w-4 rounded border-slate-300" aria-label="Pilih komisi {{ $commission->application?->registration_number }}">
                                    </td>
                                    <td class="adm-td">
                                        <p class="font-semibold text-slate-900">{{ $commission->application?->user?->name ?? '-' }}</p>
                                        <p class="text-xs text-slate-500">{{ $commission->application?->registration_number ?? '-' }}</p>
                                    </td>
                                    <td class="adm-td text-slate-600">{{ $commission->admissionPath?->name ?? '-' }}</td>
                                    <td class="adm-td font-bold text-slate-900">{{ $formatRupiah($commission->amount) }}</td>
                                    <td class="adm-td text-slate-600">{{ $commission->application?->payment?->verified_at?->translatedFormat('d M Y') ?? $commission->application?->payment?->paid_at?->translatedFormat('d M Y') ?? '-' }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif

            <div class="mt-5 rounded-xl bg-slate-50 p-4">
                <p class="text-sm text-slate-600">Terpilih: <span class="font-bold text-slate-900">{{ $summaryCount }} komisi</span> · Total: <span class="font-bold text-slate-900">{{ $formatRupiah($summaryTotal) }}</span></p>
                <p class="mt-1 text-xs text-slate-500">Total dihitung dari data tersimpan di server berdasarkan ID terpilih dan akan divalidasi ulang saat penyimpanan.</p>
            </div>

            <label class="adm-label mt-4" for="create-note">Catatan draft (opsional)</label>
            <textarea id="create-note" wire:model="note" rows="2" maxlength="500" class="adm-input sm:max-w-xl" placeholder="Catatan internal pembuatan batch"></textarea>
            @error('note') <span class="adm-error">{{ $message }}</span> @enderror
            @error('selectedIds') <span class="adm-error">{{ $message }}</span> @enderror

            <button type="button" wire:click="saveDraft" wire:loading.attr="disabled" wire:confirm="Buat draft batch dari komisi terpilih?" class="adm-btn-primary mt-4" @disabled($summaryCount === 0)}>
                Buat Draft Batch
            </button>
        @else
            <p class="py-6 text-center text-sm text-slate-500">Pilih referer pada Langkah 1 untuk melihat komisi eligible.</p>
        @endif
    </x-admin.card>
</div>
