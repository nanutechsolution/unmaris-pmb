@php
    $generatedEvent = $timeline->firstWhere('event_type', 'generated');
    $formedAt = $generatedEvent?->created_at ?? $commission->created_at;
    $applicant = $commission->application;
    $eventLabels = [
        'generated' => 'Komisi terbentuk',
        'approved' => 'Disetujui',
        'ready_to_pay' => 'Ditandai siap dibayarkan',
        'payout_reserved' => 'Dimasukkan ke draft batch',
        'payout_item_released' => 'Dikeluarkan dari draft batch',
        'payout_draft_cancelled' => 'Draft batch dibatalkan (item dilepas)',
        'payout_paid' => 'Batch diselesaikan — komisi dibayarkan',
        'reversal_reserved' => 'Reversal dibuat (draft)',
        'reversal_draft_cancelled' => 'Draft reversal dibatalkan',
        'reversal_completed' => 'Reversal diselesaikan — komisi dikembalikan ke status sebelumnya',
        'cancelled_temporary' => 'Dibatalkan sementara',
        'cancelled_final' => 'Dibatalkan final',
        'reopened' => 'Dibuka kembali',
        'referrer_changed' => 'Referrer diubah petugas',
        'referrer_linked_backfill' => 'Referrer lama ditautkan ke master (backfill)',
    ];
@endphp

<div class="adm-page">
    <x-admin.page-header
        :title="'Komisi '.$commission->referrer_name"
        eyebrow="Detail Komisi Referral"
        :subtitle="($applicant?->user?->name ?? '-').' · '.($applicant?->registration_number ?? 'Belum ada nomor registrasi').' · '.($commission->admissionPath?->name ?? '-').' · '.($applicant?->admissionPeriod?->name ?? '-')" />

    @include('livewire.admin.referrals.partials.subnav')

    <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
        <x-admin.card>
            <p class="text-xs font-semibold uppercase tracking-wide text-slate-500">Status Komisi</p>
            <p class="mt-2"><x-admin.badge :tone="$commission->status->tone()" dot>{{ $commission->status->label() }}</x-admin.badge></p>
            <p class="mt-1 text-[11px] text-slate-400">Tahap batch: {{ $batchStageLabel }}</p>
        </x-admin.card>
        <x-admin.card>
            <p class="text-xs font-semibold uppercase tracking-wide text-slate-500">Nominal Komisi (Snapshot)</p>
            <p class="mt-1 text-2xl font-black text-slate-900">{{ $formatRupiah($commission->amount) }}</p>
            <p class="mt-0.5 text-xs text-slate-500">Sesuai snapshot saat komisi terbentuk</p>
        </x-admin.card>
        <x-admin.card>
            <p class="text-xs font-semibold uppercase tracking-wide text-slate-500">Terbentuk</p>
            <p class="mt-1 text-base font-bold text-slate-900">{{ $formedAt?->translatedFormat('d M Y H:i') ?? '-' }}</p>
            <p class="mt-0.5 text-xs text-slate-500">Dari pembayaran pendaftaran terverifikasi</p>
        </x-admin.card>
        <x-admin.card>
            <p class="text-xs font-semibold uppercase tracking-wide text-slate-500">Periode & Jalur</p>
            <p class="mt-1 text-base font-bold text-slate-900">{{ $applicant?->admissionPeriod?->name ?? '-' }}</p>
            <p class="mt-0.5 text-xs text-slate-500">{{ $commission->admissionPath?->name ?? '-' }}</p>
        </x-admin.card>
    </div>

    <x-admin.card title="Langkah Berikutnya">
        <p class="text-sm leading-relaxed text-slate-700">{{ $nextActionText }}</p>
        @if ($allocationAnomalous)
            <x-admin.alert type="warning" class="mt-3">
                Allocation komisi ini ditandai anomali. Periksa di halaman Rekonsiliasi sebelum memproses lebih lanjut.
                <a href="{{ route('admin.referrals.reconciliation') }}" class="font-bold underline">Buka Rekonsiliasi</a>
            </x-admin.alert>
        @endif
    </x-admin.card>

    <div class="grid gap-6 xl:grid-cols-2">
        <div class="space-y-6">
            <x-admin.card title="Pendaftar">
                <dl class="grid gap-4 sm:grid-cols-2">
                    <div><dt class="adm-eyebrow">Nama Calon Mahasiswa</dt><dd class="mt-1 text-sm font-semibold text-slate-900">{{ $applicant?->user?->name ?? '-' }}</dd></div>
                    <div><dt class="adm-eyebrow">Nomor Registrasi</dt><dd class="mt-1 text-sm text-slate-700">{{ $applicant?->registration_number ?? 'Belum diajukan' }}</dd></div>
                    <div><dt class="adm-eyebrow">Program Pilihan 1</dt><dd class="mt-1 text-sm text-slate-700">{{ $applicant?->firstChoice?->label() ?? '-' }}</dd></div>
                    <div><dt class="adm-eyebrow">Status Pendaftaran</dt><dd class="mt-1">@if ($applicant)<x-admin.badge :tone="$applicant->status->tone()" dot>{{ $applicant->status->label() }}</x-admin.badge>@else - @endif</dd></div>
                </dl>
                @if ($canViewApplication && $applicant)
                    <a href="{{ route('admin.applications.show', $applicant) }}" class="adm-btn-secondary adm-btn-sm mt-4">Buka Workspace Pendaftaran</a>
                @endif
            </x-admin.card>

            <x-admin.card title="Pemberi Referensi">
                <p class="text-xs font-bold uppercase tracking-wide text-slate-500">Snapshot Pendaftaran</p>
                <dl class="mt-3 grid gap-4 sm:grid-cols-2">
                    <div><dt class="adm-eyebrow">Nama (snapshot komisi)</dt><dd class="mt-1 text-sm font-semibold text-slate-900">{{ $commission->referrer_name }}</dd></div>
                    <div><dt class="adm-eyebrow">Kategori (snapshot)</dt><dd class="mt-1 text-sm text-slate-700">{{ $commission->referral_category_name ?? '-' }}</dd></div>
                    <div><dt class="adm-eyebrow">Kontak (tersamarkan)</dt><dd class="mt-1 text-sm text-slate-700">{{ $maskPhone($applicant?->referrer_identity) ?? '-' }}</dd></div>
                    <div><dt class="adm-eyebrow">Identitas Internal (NIM/NIP)</dt><dd class="mt-1 text-sm text-slate-700">{{ $applicant?->referrer_internal_id ?? '-' }}</dd></div>
                </dl>

                <p class="mt-6 border-t border-slate-100 pt-4 text-xs font-bold uppercase tracking-wide text-slate-500">Master Saat Ini</p>
                @if ($commission->referrer)
                    <dl class="mt-3 grid gap-4 sm:grid-cols-2">
                        <div><dt class="adm-eyebrow">Nama Master</dt><dd class="mt-1 text-sm font-semibold text-slate-900">{{ $commission->referrer->name }}</dd></div>
                        <div><dt class="adm-eyebrow">Kategori Master</dt><dd class="mt-1 text-sm text-slate-700">{{ $commission->referrer->referralCategory?->name ?? '-' }}</dd></div>
                        <div><dt class="adm-eyebrow">Identitas Internal</dt><dd class="mt-1 text-sm text-slate-700">{{ $commission->referrer->internal_id ?? '-' }}</dd></div>
                        <div><dt class="adm-eyebrow">Status Master</dt><dd class="mt-1"><x-admin.badge :tone="$commission->referrer->is_active ? 'green' : 'slate'" dot>{{ $commission->referrer->is_active ? 'Aktif' : 'Nonaktif' }}</x-admin.badge></dd></div>
                        <div><dt class="adm-eyebrow">Kontak Master (tersamarkan)</dt><dd class="mt-1 text-sm text-slate-700">@php($masterContacts = collect([$maskPhone($commission->referrer->phone), $maskEmail($commission->referrer->email)])->filter()){{ $masterContacts->isNotEmpty() ? $masterContacts->implode(' · ') : '-' }}</dd></div>
                    </dl>
                @else
                    <p class="mt-3 text-sm text-slate-600">Snapshot ini belum tertaut ke master referer. Identitas historis komisi tetap sesuai snapshot di atas.</p>
                    <a href="{{ route('admin.referrals.mapping') }}" class="adm-btn-secondary adm-btn-sm mt-3">Buka Pemetaan Referer Lama</a>
                @endif
            </x-admin.card>

            <x-admin.card title="Dasar Perhitungan Komisi">
                <dl class="grid gap-4 sm:grid-cols-2">
                    <div><dt class="adm-eyebrow">Nominal Hak (Snapshot)</dt><dd class="mt-1 text-base font-bold text-slate-900">{{ $formatRupiah($commission->amount) }}</dd></div>
                    <div><dt class="adm-eyebrow">Jalur Masuk</dt><dd class="mt-1 text-sm text-slate-700">{{ $commission->admissionPath?->name ?? '-' }}</dd></div>
                    <div><dt class="adm-eyebrow">Kategori Snapshot</dt><dd class="mt-1 text-sm text-slate-700">{{ $commission->referral_category_name ?? '-' }}</dd></div>
                    <div><dt class="adm-eyebrow">Pembayaran Pendaftar</dt><dd class="mt-1 text-sm text-slate-700">{{ $commission->payment?->paid_at?->translatedFormat('d M Y') ?? '-' }} (terverifikasi {{ $commission->payment?->verified_at?->translatedFormat('d M Y') ?? '-' }})</dd></div>
                </dl>
                @if ($commission->commissionRule)
                    <div class="mt-4 rounded-lg bg-slate-50 px-4 py-3 text-xs leading-relaxed text-slate-600">
                        <p><span class="font-semibold text-slate-800">Aturan master saat ini:</span> {{ $commission->commissionRule->admissionPath?->name ?? '-' }} × {{ $commission->commissionRule->referralCategory?->name ?? '-' }} — {{ $formatRupiah($commission->commissionRule->amount) }} <x-admin.badge :tone="$commission->commissionRule->is_active ? 'green' : 'slate'" dot>{{ $commission->commissionRule->is_active ? 'Aktif' : 'Nonaktif' }}</x-admin.badge></p>
                        @if ((int) $commission->commissionRule->amount !== (int) $commission->amount)
                            <p class="mt-1">Nominal aturan master telah berubah sejak komisi terbentuk. Nominal komisi tetap mengikuti snapshot saat terbentuk.</p>
                        @endif
                    </div>
                @else
                    <p class="mt-4 text-xs leading-relaxed text-slate-500">Aturan asal komisi ini tidak lagi tersedia di master. Nominal snapshot tetap menjadi dasar hak komisi.</p>
                @endif
            </x-admin.card>
        </div>

        <div class="space-y-6">
            <x-admin.card title="Pembayaran Komisi">
                @php($currentPayout = $commission->payoutAllocation?->currentItem?->payout)
                @if ($currentPayout)
                    <dl class="grid gap-4 sm:grid-cols-2">
                        <div><dt class="adm-eyebrow">Batch Terkait Saat Ini</dt><dd class="mt-1 text-sm font-semibold text-slate-900"><a href="{{ route('admin.referrals.payouts.show', $currentPayout) }}" class="text-unmaris-blue hover:underline">{{ $currentPayout->payout_number }}</a> <span class="font-normal text-slate-500">({{ $currentPayout->kind === 'reversal' ? 'Reversal' : 'Pembayaran' }} · {{ $currentPayout->status === 'paid' ? 'Lunas' : ($currentPayout->status === 'cancelled' ? 'Dibatalkan' : 'Draft') }})</span></dd></div>
                        <div><dt class="adm-eyebrow">Tahap Batch</dt><dd class="mt-1 text-sm text-slate-700">{{ $batchStageLabel }}</dd></div>
                        <div><dt class="adm-eyebrow">Metode Pembayaran</dt><dd class="mt-1 text-sm text-slate-700">{{ $currentPayout->payment_method_name_snapshot ?? $currentPayout->paymentMethod?->name ?? '-' }}</dd></div>
                        <div><dt class="adm-eyebrow">Tanggal Pembayaran</dt><dd class="mt-1 text-sm text-slate-700">{{ $currentPayout->paid_at?->translatedFormat('d M Y H:i') ?? '-' }}</dd></div>
                        <div><dt class="adm-eyebrow">Diselesaikan Oleh</dt><dd class="mt-1 text-sm text-slate-700">{{ $currentPayout->payer?->name ?? '-' }}</dd></div>
                        <div><dt class="adm-eyebrow">Nomor Referensi Transaksi</dt><dd class="mt-1 text-sm text-slate-700">{{ $currentPayout->transaction_reference ?? '-' }}</dd></div>
                    </dl>
                    @if ($currentPayout->proof_path && $currentPayout->status === 'paid')
                        <a href="{{ route('admin.referrals.payouts.proof', $currentPayout) }}" target="_blank" rel="noopener" class="adm-btn-secondary adm-btn-sm mt-4">Unduh Bukti Pembayaran</a>
                    @endif
                    @if ($currentPayout->paid_note)
                        <p class="mt-3 rounded-lg bg-slate-50 px-3 py-2 text-xs text-slate-600">Catatan penyelesaian: {{ $currentPayout->paid_note }}</p>
                    @endif
                @elseif ($commission->payoutAllocation?->state === 'paid_legacy')
                    <p class="text-sm leading-relaxed text-slate-700">Komisi ini dibayar manual lama sebelum ledger batch diterapkan.</p>
                @else
                    <p class="text-sm leading-relaxed text-slate-600">Belum ada batch pembayaran yang tertaut dengan komisi ini. Tahap batch saat ini: {{ $batchStageLabel }}.</p>
                @endif
            </x-admin.card>

            <x-admin.card title="Riwayat Item Batch" :padding="false">
                @if ($commission->payoutItems->isEmpty())
                    <p class="px-5 py-6 text-sm text-slate-500">Komisi ini belum pernah masuk batch pembayaran.</p>
                @else
                    <ol class="divide-y divide-slate-100">
                        @foreach ($commission->payoutItems->sortBy('id') as $item)
                            <li class="flex items-start justify-between gap-3 px-5 py-3">
                                <div class="min-w-0">
                                    <p class="text-sm font-semibold text-slate-900">
                                        <a href="{{ route('admin.referrals.payouts.show', $item->payout) }}" class="text-unmaris-blue hover:underline">{{ $item->payout?->payout_number ?? '-' }}</a>
                                        <span class="font-normal text-slate-500">· {{ $item->payout?->kind === 'reversal' ? 'Reversal' : 'Pembayaran' }} · {{ match ($item->status) { 'paid' => 'Lunas', 'released' => 'Dilepas dari draft', default => 'Draft' } }}</span>
                                    </p>
                                    <p class="mt-0.5 text-xs text-slate-500">{{ $formatRupiah($item->amount) }}@if ($item->payout?->paid_at) · {{ $item->payout->paid_at->translatedFormat('d M Y') }} @endif</p>
                                </div>
                            </li>
                        @endforeach
                    </ol>
                @endif
            </x-admin.card>
        </div>
    </div>

    <x-admin.card title="Timeline Perjalanan Komisi" subtitle="Seluruh peristiwa yang tercatat dalam audit log komisi, dari terbentuk sampai status saat ini." :padding="false">
        @if ($timeline->isEmpty())
            <p class="px-5 py-6 text-sm text-slate-500">Belum ada peristiwa tercatat untuk komisi ini.</p>
        @else
            <ol class="divide-y divide-slate-100">
                @foreach ($timeline as $event)
                    <li class="flex gap-3 px-5 py-4" wire:key="commission-history-{{ $event->id }}">
                        <span class="mt-1.5 h-2 w-2 shrink-0 rounded-full bg-unmaris-blue"></span>
                        <div class="min-w-0">
                            <p class="text-sm font-semibold text-slate-800">
                                {{ $eventLabels[$event->event_type] ?? $event->event_type }}
                                @if (! empty($event->meta['payout_number']))
                                    <span class="font-normal text-slate-500">· <a href="{{ route('admin.referrals.payouts.show', $event->meta['payout_id'] ?? '') }}" class="font-semibold text-unmaris-blue hover:underline">{{ $event->meta['payout_number'] }}</a></span>
                                @endif
                            </p>
                            @if ($event->from_status !== $event->to_status)
                                <p class="mt-0.5 text-xs text-slate-500">{{ \App\Enums\ReferralCommissionStatus::tryFrom((string) $event->from_status)?->label() ?? $event->from_status }} → {{ \App\Enums\ReferralCommissionStatus::tryFrom((string) $event->to_status)?->label() ?? $event->to_status }}</p>
                            @endif
                            @if ($event->reason)
                                <p class="mt-0.5 text-xs text-slate-600">Catatan: {{ $event->reason }}</p>
                            @elseif (isset($event->meta['amount']) && in_array($event->event_type, ['payout_reserved', 'payout_paid', 'reversal_completed'], true))
                                <p class="mt-0.5 text-xs text-slate-500">Nominal item: {{ $formatRupiah($event->meta['amount']) }}</p>
                            @endif
                            <p class="mt-0.5 text-[11px] text-slate-400">{{ $event->actor_name ?? 'Sistem' }} · {{ $event->created_at?->translatedFormat('d M Y H:i') }}</p>
                        </div>
                    </li>
                @endforeach
            </ol>
        @endif
        <p class="border-t border-slate-100 px-5 py-3 text-[11px] text-slate-400">Timeline hanya menampilkan peristiwa yang tercatat dalam audit log; peristiwa yang tidak tercatat tidak direkonstruksi.</p>
    </x-admin.card>
</div>
