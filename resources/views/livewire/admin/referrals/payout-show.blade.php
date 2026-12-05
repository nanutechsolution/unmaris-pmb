<div class="adm-page">
    <x-admin.page-header :title="$payout->payout_number" eyebrow="Detail Pembayaran Komisi" subtitle="Sumber utama detail adalah ledger payout dan itemnya; riwayat commission hanya informasi audit tambahan.">
        <x-slot:actions>
            <a href="{{ route('admin.referrals.payouts') }}" class="adm-btn-secondary">Daftar Batch</a>
        </x-slot:actions>
    </x-admin.page-header>

    <div class="flex flex-wrap gap-2">
        <a href="{{ route('admin.referrals.index') }}" class="adm-btn-secondary adm-btn-sm">Daftar Komisi</a>
        <a href="{{ route('admin.referrals.payouts') }}" class="adm-btn-secondary adm-btn-sm">Batch Pembayaran</a>
        <a href="{{ route('admin.referrals.reports') }}" class="adm-btn-secondary adm-btn-sm">Laporan</a>
        <a href="{{ route('admin.referrals.reconciliation') }}" class="adm-btn-secondary adm-btn-sm">Rekonsiliasi</a>
        <a href="{{ route('admin.referrals.mapping') }}" class="adm-btn-secondary adm-btn-sm">Pemetaan Referer Lama</a>
    </div>

    @if (session('status'))
        <x-admin.alert type="success">{{ session('status') }}</x-admin.alert>
    @endif
    @error('addItems') <x-admin.alert type="warning">{{ $message }}</x-admin.alert> @enderror
    @error('items') <x-admin.alert type="warning">{{ $message }}</x-admin.alert> @enderror
    @error('cancel') <x-admin.alert type="warning">{{ $message }}</x-admin.alert> @enderror
    @error('complete') <x-admin.alert type="warning">{{ $message }}</x-admin.alert> @enderror
    @error('reversal') <x-admin.alert type="warning">{{ $message }}</x-admin.alert> @enderror
    @error('reversalCancel') <x-admin.alert type="warning">{{ $message }}</x-admin.alert> @enderror
    @error('reversalComplete') <x-admin.alert type="warning">{{ $message }}</x-admin.alert> @enderror

    @if ($payout->kind === 'reversal')
        <x-admin.alert type="warning">Batch ini adalah reversal atas {{ $payout->reversesPayout?->payout_number ?? '-' }}. Reversal tidak menghapus pembayaran asal; pengoperasian reversal tersedia pada tahap berikutnya.</x-admin.alert>
    @endif

    <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
        <x-admin.card>
            <p class="text-xs font-semibold uppercase tracking-wide text-slate-500">Total Batch</p>
            <p class="mt-1 text-2xl font-black text-slate-900">{{ $formatRupiah($payout->total_amount) }}</p>
            <p class="mt-0.5 text-xs text-slate-500">{{ $payout->item_count }} komisi · {{ $payout->kind === 'reversal' ? 'Reversal' : 'Pembayaran' }}</p>
        </x-admin.card>
        <x-admin.card>
            <p class="text-xs font-semibold uppercase tracking-wide text-slate-500">Referer (Snapshot)</p>
            <p class="mt-1 text-lg font-bold text-slate-900">{{ $payout->referrer_name_snapshot }}</p>
            <p class="mt-0.5 text-xs text-slate-500">Status:
                <x-admin.badge :tone="match ($payout->status) { 'paid' => 'green', 'cancelled' => 'red', default => 'amber' }" dot>
                    {{ match ($payout->status) { 'paid' => 'Lunas', 'cancelled' => 'Dibatalkan', default => 'Draft' } }}
                </x-admin.badge>
                @if ($payout->is_legacy) <x-admin.badge tone="slate">Legacy</x-admin.badge> @endif
            </p>
        </x-admin.card>
        <x-admin.card>
            <p class="text-xs font-semibold uppercase tracking-wide text-slate-500">Pembuat</p>
            <p class="mt-1 font-bold text-slate-900">{{ $payout->creator?->name ?? '-' }}</p>
            <p class="mt-0.5 text-xs text-slate-500">{{ $payout->created_at?->translatedFormat('d M Y H:i') ?? '-' }}</p>
        </x-admin.card>
        <x-admin.card>
            <p class="text-xs font-semibold uppercase tracking-wide text-slate-500">{{ $payout->status === 'cancelled' ? 'Pembatal' : 'Penyelesai' }}</p>
            @if ($payout->status === 'cancelled')
                <p class="mt-1 font-bold text-slate-900">{{ $payout->canceller?->name ?? '-' }}</p>
                <p class="mt-0.5 text-xs text-slate-500">{{ $payout->cancelled_at?->translatedFormat('d M Y H:i') ?? '-' }} · {{ $payout->cancellation_reason ?? '-' }}</p>
            @else
                <p class="mt-1 font-bold text-slate-900">{{ $payout->payer?->name ?? '-' }}</p>
                <p class="mt-0.5 text-xs text-slate-500">{{ $payout->paid_at?->translatedFormat('d M Y H:i') ?? '-' }}</p>
            @endif
        </x-admin.card>
    </div>

    <x-admin.card title="Rincian Transaksi" subtitle="Nama referer dan nominal pada setiap item adalah snapshot ledger saat batch dibuat.">
        <dl class="grid gap-3 text-sm sm:grid-cols-3">
            <div>
                <dt class="text-xs font-semibold uppercase tracking-wide text-slate-500">Metode Pembayaran</dt>
                <dd class="font-medium text-slate-900">{{ $payout->payment_method_name_snapshot ?? $payout->paymentMethod?->name ?? 'Metode tidak tercatat (legacy)' }}</dd>
            </div>
            <div>
                <dt class="text-xs font-semibold uppercase tracking-wide text-slate-500">Nomor Referensi</dt>
                <dd class="font-medium text-slate-900">{{ $payout->transaction_reference ?? '-' }}</dd>
            </div>
            <div>
                <dt class="text-xs font-semibold uppercase tracking-wide text-slate-500">Catatan</dt>
                <dd class="font-medium text-slate-900">{{ $payout->paid_note ?? $payout->correction_reason ?? '-' }}</dd>
            </div>
            @if ($payout->reversesPayout)
                <div>
                    <dt class="text-xs font-semibold uppercase tracking-wide text-slate-500">Batch Asal</dt>
                    <dd class="font-medium text-slate-900">
                        <a href="{{ route('admin.referrals.payouts.show', $payout->reversesPayout) }}" class="underline underline-offset-2">{{ $payout->reversesPayout->payout_number }}</a>
                    </dd>
                </div>
            @endif
            @if ($payout->kind === 'reversal' && $payout->correction_reason)
                <div>
                    <dt class="text-xs font-semibold uppercase tracking-wide text-slate-500">Alasan Reversal</dt>
                    <dd class="font-medium text-slate-900">{{ $payout->correction_reason }}</dd>
                </div>
            @endif
            @if ($payout->proof_path)
                <div>
                    <dt class="text-xs font-semibold uppercase tracking-wide text-slate-500">Bukti Pembayaran</dt>
                    <dd>
                        <a href="{{ route('admin.referrals.payouts.proof', $payout) }}" target="_blank" rel="noopener" class="adm-btn-secondary adm-btn-sm mt-1">Unduh Bukti</a>
                    </dd>
                </div>
            @endif
        </dl>

        <div class="mt-5 hidden overflow-x-auto md:block">
            <table class="adm-table">
                <thead class="adm-thead">
                    <tr>
                        <th class="adm-th">Pendaftar</th>
                        <th class="adm-th">Referer (Snapshot Item)</th>
                        <th class="adm-th">Nominal</th>
                        <th class="adm-th">Status Item</th>
                        <th class="adm-th">Status Komisi</th>
                        @if ($isEditableDraft)
                            <th class="adm-th text-right">Aksi</th>
                        @endif
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 bg-white">
                    @foreach ($payout->items as $item)
                        <tr class="adm-tr" wire:key="payout-item-{{ $item->id }}">
                            <td class="adm-td">
                                <p class="font-semibold text-slate-900">{{ $item->commission?->application?->user?->name ?? '-' }}</p>
                                <p class="text-xs text-slate-500">{{ $item->commission?->application?->registration_number ?? '-' }} · {{ $item->commission?->admissionPath?->name ?? '-' }}</p>
                                @if ($item->reverses_item_id)
                                    <p class="mt-0.5 text-[11px] text-amber-700">↩ mereversal item asal #{{ $item->reverses_item_id }}</p>
                                @endif
                            </td>
                            <td class="adm-td font-medium text-slate-800">{{ $item->referrer_name_snapshot }}</td>
                            <td class="adm-td font-bold text-slate-900">{{ $formatRupiah($item->amount) }}</td>
                            <td class="adm-td">
                                <x-admin.badge :tone="match ($item->status) { 'paid' => 'green', 'released' => 'slate', default => 'amber' }" dot>
                                    {{ match ($item->status) { 'paid' => 'Lunas', 'released' => 'Dilepas', default => 'Draft' } }}
                                </x-admin.badge>
                            </td>
                            <td class="adm-td">
                                @if ($item->commission)
                                    <x-admin.badge :tone="$item->commission->status->tone()" dot>{{ $item->commission->status->label() }}</x-admin.badge>
                                @else
                                    <span class="text-xs text-slate-400">-</span>
                                @endif
                            </td>
                            @if ($isEditableDraft)
                                <td class="adm-td text-right">
                                    @if ($item->status === 'draft')
                                        <button type="button" wire:click="removeItem({{ $item->id }})" wire:confirm="Keluarkan item ini dari draft? Allocation komisi akan dilepas." class="adm-btn-danger-soft adm-btn-sm">Keluarkan</button>
                                    @endif
                                </td>
                            @endif
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        <div class="divide-y divide-slate-100 md:hidden">
            @foreach ($payout->items as $item)
                <div class="py-3" wire:key="payout-item-mobile-{{ $item->id }}">
                    <div class="flex items-start justify-between gap-3">
                        <div class="min-w-0">
                            <p class="truncate text-sm font-semibold text-slate-900">{{ $item->commission?->application?->user?->name ?? '-' }}</p>
                            <p class="truncate text-xs text-slate-500">{{ $item->referrer_name_snapshot }} · {{ $item->commission?->application?->registration_number ?? '-' }}</p>
                            @if ($item->reverses_item_id)
                                <p class="text-[11px] text-amber-700">↩ mereversal item asal #{{ $item->reverses_item_id }}</p>
                            @endif
                        </div>
                        <x-admin.badge :tone="match ($item->status) { 'paid' => 'green', 'released' => 'slate', default => 'amber' }" dot>
                            {{ match ($item->status) { 'paid' => 'Lunas', 'released' => 'Dilepas', default => 'Draft' } }}
                        </x-admin.badge>
                    </div>
                    <p class="mt-1 text-sm font-bold text-slate-900">{{ $formatRupiah($item->amount) }}</p>
                    @if ($isEditableDraft && $item->status === 'draft')
                        <button type="button" wire:click="removeItem({{ $item->id }})" wire:confirm="Keluarkan item ini dari draft? Allocation komisi akan dilepas." class="adm-btn-danger-soft adm-btn-sm mt-2">Keluarkan</button>
                    @endif
                </div>
            @endforeach
        </div>
    </x-admin.card>

    @if ($isEditableDraft)
        <x-admin.card title="Tambah Item ke Draft" subtitle="Hanya komisi eligible milik referer batch ini.">
            <input type="search" wire:model.live.debounce.400ms="eligibleSearch" class="adm-input sm:max-w-md" placeholder="Cari pendaftar atau nomor pendaftaran...">
            @if ($eligibleToAdd->isEmpty())
                <p class="mt-3 text-sm text-slate-500">Tidak ada komisi eligible lain untuk referer ini saat ini.</p>
            @else
                <div class="mt-4 space-y-2">
                    @foreach ($eligibleToAdd as $candidate)
                        <label class="flex items-center gap-3 rounded-xl border border-slate-200 px-4 py-3 text-sm" wire:key="candidate-{{ $candidate->id }}">
                            <input type="checkbox" wire:model.live="eligibleSelectedIds" value="{{ $candidate->id }}" class="h-4 w-4 rounded border-slate-300">
                            <span class="min-w-0 flex-1">
                                <span class="block truncate font-semibold text-slate-900">{{ $candidate->application?->user?->name ?? '-' }}</span>
                                <span class="block text-xs text-slate-500">{{ $candidate->application?->registration_number ?? '-' }} · {{ $candidate->admissionPath?->name ?? '-' }}</span>
                            </span>
                            <span class="font-bold text-slate-900">{{ $formatRupiah($candidate->amount) }}</span>
                        </label>
                    @endforeach
                </div>
                <button type="button" wire:click="addSelectedItems" wire:loading.attr="disabled" class="adm-btn-secondary mt-4" @disabled(empty($eligibleSelectedIds))>
                    Tambahkan {{ count($eligibleSelectedIds) }} Komisi Terpilih
                </button>
            @endif
        </x-admin.card>

        <div class="grid gap-6 xl:grid-cols-2">
            <x-admin.card title="Finalisasi Pembayaran" subtitle="Metode non-tunai wajib bukti dan referensi. Finalisator tidak boleh menjadi penyetuju komisi dalam batch.">
                @if ($makerCheckerWarning)
                    <x-admin.alert type="warning">Anda menyetujui salah satu komisi dalam batch ini. Penyelesaian pembayaran harus dilakukan petugas lain.</x-admin.alert>
                @endif

                <label class="adm-label" for="finalize-method">Metode pembayaran</label>
                <select id="finalize-method" wire:model.live="methodId" class="adm-input">
                    <option value="">— Pilih metode aktif —</option>
                    @foreach ($methods as $method)
                        <option value="{{ $method->id }}">{{ $method->name }} ({{ $method->is_cash ? 'Tunai' : 'Non-tunai' }})</option>
                    @endforeach
                </select>
                @error('methodId') <span class="adm-error">{{ $message }}</span> @enderror

                <label class="adm-label mt-3" for="finalize-paid-at">Tanggal pembayaran</label>
                <input id="finalize-paid-at" type="datetime-local" wire:model="paidAt" class="adm-input sm:max-w-xs">
                @error('paidAt') <span class="adm-error">{{ $message }}</span> @enderror

                <label class="adm-label mt-3" for="finalize-reference">Nomor referensi transaksi</label>
                <input id="finalize-reference" type="text" wire:model="reference" maxlength="100" class="adm-input sm:max-w-md" placeholder="Wajib untuk metode non-tunai">
                @error('reference') <span class="adm-error">{{ $message }}</span> @enderror

                <label class="adm-label mt-3" for="finalize-proof">Bukti pembayaran</label>
                <input id="finalize-proof" type="file" wire:model="proof" accept=".jpg,.jpeg,.png,.pdf" class="adm-input sm:max-w-md">
                <div wire:loading wire:target="proof" class="mt-1 text-xs text-slate-500">Mengunggah berkas...</div>
                <p class="mt-1 text-xs text-slate-500">PDF/JPG/PNG maks. 5 MB. Wajib untuk metode non-tunai; tersimpan privat.</p>
                @error('proof') <span class="adm-error">{{ $message }}</span> @enderror

                <label class="adm-label mt-3" for="finalize-note">Catatan (opsional)</label>
                <textarea id="finalize-note" wire:model="note" rows="2" maxlength="500" class="adm-input"></textarea>
                @error('note') <span class="adm-error">{{ $message }}</span> @enderror

                <div class="mt-4 flex flex-wrap items-center gap-3">
                    <button type="button" wire:click="completePayment" wire:loading.attr="disabled" wire:confirm="Selesaikan pembayaran batch ini sebesar {{ $formatRupiah($payout->total_amount) }} kepada {{ $payout->referrer_name_snapshot }}?" class="adm-btn-primary">
                        Selesaikan Pembayaran
                    </button>
                    <span class="text-xs text-slate-500">Total batch: <strong class="text-slate-900">{{ $formatRupiah($payout->total_amount) }}</strong></span>
                </div>
            </x-admin.card>

            <x-admin.card title="Batalkan Draft" subtitle="Seluruh item dilepas dan allocation komisi kembali bebas.">
                <label class="adm-label" for="cancel-reason">Alasan pembatalan</label>
                <textarea id="cancel-reason" wire:model="cancelReason" rows="3" maxlength="500" class="adm-input" placeholder="Contoh: batch dibuat untuk penerima yang salah"></textarea>
                @error('cancelReason') <span class="adm-error">{{ $message }}</span> @enderror
                <button type="button" wire:click="cancelDraft" wire:loading.attr="disabled" wire:confirm="Batalkan draft batch ini? Seluruh reservasi komisi akan dilepas." class="adm-btn-danger mt-4">
                    Batalkan Draft
                </button>
            </x-admin.card>
        </div>
    @endif

    @if ($payout->kind === 'payment' && $payout->status === 'paid')
        <x-admin.card title="Reversal Pembayaran" subtitle="Reversal berlaku untuk seluruh batch dan tidak menghapus pembayaran asal." id="reversal-panel">
            @if ($liveReversal)
                <x-admin.alert type="warning">
                    Batch ini sudah memiliki reversal
                    <a href="{{ route('admin.referrals.payouts.show', $liveReversal) }}" class="font-bold underline">{{ $liveReversal->payout_number }}</a>
                    berstatus {{ $liveReversal->status === 'paid' ? 'Lunas' : 'Draft' }}. Reversal kedua tidak dapat dibuat.
                </x-admin.alert>
            @else
                <dl class="grid gap-3 text-sm sm:grid-cols-3">
                    <div>
                        <dt class="text-xs font-semibold uppercase tracking-wide text-slate-500">Batch Asal</dt>
                        <dd class="font-medium text-slate-900">{{ $payout->payout_number }}</dd>
                    </div>
                    <div>
                        <dt class="text-xs font-semibold uppercase tracking-wide text-slate-500">Referer</dt>
                        <dd class="font-medium text-slate-900">{{ $payout->referrer_name_snapshot }}</dd>
                    </div>
                    <div>
                        <dt class="text-xs font-semibold uppercase tracking-wide text-slate-500">Nilai yang Akan Direversal</dt>
                        <dd class="font-medium text-slate-900">{{ $formatRupiah($payout->total_amount) }} · {{ $payout->item_count }} komisi</dd>
                    </div>
                </dl>
                <x-admin.alert type="warning" class="mt-4">Reversal membuat transaksi kompensasi baru sebesar total batch ini. Pembayaran asal tetap tampil sebagai transaksi lunas dan tidak dihapus.</x-admin.alert>
                <label class="adm-label mt-4" for="reversal-reason">Alasan reversal</label>
                <textarea id="reversal-reason" wire:model="reversalReason" rows="3" maxlength="500" class="adm-input sm:max-w-xl" placeholder="Contoh: pembayaran salah rekening, dana dikembalikan"></textarea>
                @error('reversalReason') <span class="adm-error">{{ $message }}</span> @enderror
                <button type="button" wire:click="createReversal" wire:loading.attr="disabled" wire:confirm="Buat draft reversal untuk seluruh batch {{ $payout->payout_number }}?" class="adm-btn-danger mt-4">
                    Buat Draft Reversal
                </button>
            @endif
        </x-admin.card>
    @endif

    @if ($isReversalDraft)
        <div class="grid gap-6 xl:grid-cols-2">
            <x-admin.card title="Finalisasi Reversal" subtitle="Metode non-tunai wajib bukti dan referensi. Finalisator tidak boleh menjadi penyetuju komisi asal.">
                @if ($makerCheckerWarning)
                    <x-admin.alert type="warning">Anda menyetujui salah satu komisi asal dalam reversal ini. Finalisasi reversal harus dilakukan petugas lain.</x-admin.alert>
                @endif

                <label class="adm-label" for="reversal-method">Metode pembayaran</label>
                <select id="reversal-method" wire:model.live="reversalMethodId" class="adm-input">
                    <option value="">— Pilih metode aktif —</option>
                    @foreach ($methods as $method)
                        <option value="{{ $method->id }}">{{ $method->name }} ({{ $method->is_cash ? 'Tunai' : 'Non-tunai' }})</option>
                    @endforeach
                </select>
                @error('reversalMethodId') <span class="adm-error">{{ $message }}</span> @enderror

                <label class="adm-label mt-3" for="reversal-paid-at">Tanggal transaksi reversal</label>
                <input id="reversal-paid-at" type="datetime-local" wire:model="reversalPaidAt" class="adm-input sm:max-w-xs">
                @error('reversalPaidAt') <span class="adm-error">{{ $message }}</span> @enderror

                <label class="adm-label mt-3" for="reversal-reference">Nomor referensi transaksi</label>
                <input id="reversal-reference" type="text" wire:model="reversalReference" maxlength="100" class="adm-input sm:max-w-md" placeholder="Wajib untuk metode non-tunai">
                @error('reversalReference') <span class="adm-error">{{ $message }}</span> @enderror

                <label class="adm-label mt-3" for="reversal-proof">Bukti transaksi</label>
                <input id="reversal-proof" type="file" wire:model="reversalProof" accept=".jpg,.jpeg,.png,.pdf" class="adm-input sm:max-w-md">
                <div wire:loading wire:target="reversalProof" class="mt-1 text-xs text-slate-500">Mengunggah berkas...</div>
                <p class="mt-1 text-xs text-slate-500">PDF/JPG/PNG maks. 5 MB. Wajib untuk metode non-tunai; tersimpan privat.</p>
                @error('reversalProof') <span class="adm-error">{{ $message }}</span> @enderror

                <label class="adm-label mt-3" for="reversal-note">Catatan (opsional)</label>
                <textarea id="reversal-note" wire:model="reversalNote" rows="2" maxlength="500" class="adm-input"></textarea>
                @error('reversalNote') <span class="adm-error">{{ $message }}</span> @enderror

                <button type="button" wire:click="completeReversal" wire:loading.attr="disabled" wire:confirm="Selesaikan reversal batch ini? Komisi akan dikembalikan ke status sebelumnya dan pembayaran asal tetap tercatat lunas." class="adm-btn-danger mt-4">
                    Selesaikan Reversal
                </button>
            </x-admin.card>

            <x-admin.card title="Batalkan Draft Reversal" subtitle="Pembayaran asal tetap efektif; allocation kembali berstatus dibayar.">
                <label class="adm-label" for="reversal-cancel-reason">Alasan pembatalan</label>
                <textarea id="reversal-cancel-reason" wire:model="reversalCancelReason" rows="3" maxlength="500" class="adm-input" placeholder="Contoh: alasan reversal keliru, pembayaran asal benar"></textarea>
                @error('reversalCancelReason') <span class="adm-error">{{ $message }}</span> @enderror
                <button type="button" wire:click="cancelReversal" wire:loading.attr="disabled" wire:confirm="Batalkan draft reversal ini? Pembayaran asal tetap sah dan efektif." class="adm-btn-secondary mt-4">
                    Batalkan Draft Reversal
                </button>
            </x-admin.card>
        </div>
    @endif

    <x-admin.card title="Riwayat Audit Batch" subtitle="History commission yang berkaitan dengan batch ini.">
        @if ($history->isEmpty())
            <p class="py-4 text-center text-sm text-slate-500">Belum ada riwayat audit untuk batch ini.</p>
        @else
            <div class="divide-y divide-slate-100">
                @foreach ($history as $entry)
                    <div class="py-3 text-sm" wire:key="history-{{ $entry->id }}">
                        <p class="font-semibold text-slate-900">
                            {{ $entry->event_type }}
                            <span class="font-normal text-slate-500">· {{ $entry->commission?->application?->registration_number ?? '-' }}</span>
                        </p>
                        <p class="mt-0.5 text-xs text-slate-500">
                            {{ $entry->actor_name ?? 'Sistem' }} · {{ $entry->created_at?->translatedFormat('d M Y H:i') }}
                            @if ($entry->from_status || $entry->to_status)
                                · {{ $entry->from_status ?? '-' }} → {{ $entry->to_status ?? '-' }}
                            @endif
                            @if ($entry->reason) · {{ $entry->reason }} @endif
                        </p>
                    </div>
                @endforeach
            </div>
        @endif
    </x-admin.card>
</div>
