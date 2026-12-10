<div class="adm-page">
    <x-admin.page-header title="Verifikasi Pembayaran" eyebrow="Keuangan" subtitle="Periksa bukti transfer dan pastikan nominal sesuai tagihan.">
        <x-slot:actions>
            @if (auth()->user()->hasPermission(\App\Enums\Permission::ApplicationsViewAny))
                <a href="{{ route('admin.dashboard') }}" class="adm-btn-secondary"><x-admin.icon name="home" class="h-4 w-4" /> Dashboard</a>
            @endif
        </x-slot:actions>
    </x-admin.page-header>

    @if (session('status'))
        <x-admin.alert type="success">{{ session('status') }}</x-admin.alert>
    @endif
    @error('review') <x-admin.alert type="warning">{{ $message }}</x-admin.alert> @enderror

    <x-admin.card :padding="false">
        <div class="adm-toolbar">
            <div class="adm-filter sm:min-w-[260px] sm:flex-1">
                <div class="relative">
                    <span class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-3 text-slate-400"><x-admin.icon name="search" class="h-4 w-4" /></span>
                    <input type="search" wire:model.live.debounce.400ms="search" placeholder="Cari invoice, nama, atau nomor pendaftaran..." class="adm-input pl-9">
                </div>
            </div>
            <div class="adm-filter sm:w-56">
                <select wire:model.live="status" class="adm-select">
                    <option value="">Semua status</option>
                    @foreach ($statuses as $value => $label)
                        <option value="{{ $value }}">{{ $label }}</option>
                    @endforeach
                </select>
            </div>
        </div>

        @if ($payments->isEmpty())
            <x-admin.empty-state icon="banknotes" title="Tidak ada pembayaran" description="Belum ada tagihan yang cocok dengan filter saat ini." />
            <div class="px-5 pb-5 text-center">
                <button type="button" wire:click="clearFilters" class="adm-btn-secondary adm-btn-sm">Atur Ulang Filter</button>
            </div>
        @else
            <div class="divide-y divide-slate-100">
                @foreach ($payments as $payment)
                    <div class="flex flex-col gap-4 px-5 py-4 lg:flex-row lg:items-center" wire:key="payment-{{ $payment->id }}">
                        <div class="flex min-w-0 flex-1 items-start gap-3">
                            <span class="inline-flex h-10 w-10 shrink-0 items-center justify-center rounded-lg bg-amber-50 text-amber-700">
                                <x-admin.icon name="banknotes" class="h-5 w-5" />
                            </span>
                            <div class="min-w-0">
                                <div class="flex flex-wrap items-center gap-2">
                                    <p class="font-mono text-xs font-bold text-slate-900">{{ $payment->invoice_number }}</p>
                                    <x-admin.badge :tone="$payment->status->tone()" dot>{{ $payment->status->label() }}</x-admin.badge>
                                </div>
                                <p class="mt-0.5 text-sm font-semibold text-slate-800">
                                    @if ($payment->application)
                                        <a href="{{ route('admin.applications.show', $payment->application) }}?tab=pembayaran" class="hover:text-unmaris-blue hover:underline">{{ $payment->application->user?->name ?? '-' }}</a>
                                    @else
                                        -
                                    @endif
                                </p>
                                <p class="text-xs text-slate-500">{{ $payment->application?->user?->email }} · {{ $payment->application?->registration_number ?? '-' }}</p>
                                @php($queueAssignment = $payment->application?->staffAssignments->first(fn ($assignment) => $assignment->task_type === \App\Enums\AssignmentTaskType::PaymentVerification))
                                @if ($queueAssignment)
                                    <p class="mt-0.5 text-[11px] {{ $queueAssignment->due_at?->isPast() ? 'font-semibold text-red-600' : 'text-slate-400' }}">Penanggung jawab: {{ $queueAssignment->user?->name ?? '-' }}@if ($queueAssignment->due_at) · Tenggat {{ $queueAssignment->due_at->translatedFormat('d M Y') }}@endif</p>
                                @endif
                                @if ($payment->status === \App\Enums\PaymentStatus::Pending && $payment->paid_at)
                                    <p class="mt-0.5 text-[11px] font-medium text-amber-600">Menunggu sejak {{ $payment->paid_at->translatedFormat('d M Y') }} ({{ $payment->paid_at->diffForHumans(null, true) }})</p>
                                @endif
                                <p class="mt-1 text-xs text-slate-500">
                                    Nominal <span class="font-semibold text-slate-800">Rp {{ number_format((float) $payment->amount, 0, ',', '.') }}</span>
                                    @if ($payment->paid_at) · Transfer {{ $payment->paid_at->translatedFormat('d M Y') }} @endif
                                    @if ($payment->method) · {{ $payment->method->name }} @endif
                                </p>
                            </div>
                        </div>

                        <div class="flex flex-wrap items-center gap-2">
                            @if ($payment->hasProof())
                                <a href="{{ route('files.payment', $payment) }}" target="_blank" rel="noopener" class="adm-btn-secondary adm-btn-sm">
                                    <x-admin.icon name="eye" class="h-3.5 w-3.5" /> Bukti
                                </a>
                            @else
                                <span class="text-[11px] text-slate-400">Belum ada bukti</span>
                            @endif
                            @if ($payment->status === \App\Enums\PaymentStatus::Pending && $payment->hasProof() && auth()->user()->can('verify', $payment))
                                <button type="button" wire:click="openReview({{ $payment->id }}, 'verified')" class="adm-btn-primary adm-btn-sm">Verifikasi</button>
                                @can('payments.reject')
                                    <button type="button" wire:click="openReview({{ $payment->id }}, 'rejected')" class="adm-btn-danger-soft adm-btn-sm">Tolak</button>
                                @endcan
                            @elseif ($payment->verifier)
                                <span class="text-[11px] text-slate-400">oleh {{ $payment->verifier->name }}</span>
                            @endif
                        </div>
                    </div>
                @endforeach
            </div>
            <div class="flex flex-wrap items-center justify-between gap-3 border-t border-slate-100 px-4 py-3">@include('livewire.admin.partials.per-page-select'){{ $payments->links() }}</div>
        @endif
    </x-admin.card>

    @if ($reviewing)
        <div class="fixed inset-0 z-50 flex items-end justify-center bg-slate-900/60 p-0 backdrop-blur-sm sm:items-center sm:p-4" wire:key="payment-review-modal">
            <div class="w-full max-w-lg overflow-hidden rounded-t-2xl bg-white shadow-2xl sm:rounded-2xl">
                <div class="flex items-start justify-between gap-3 border-b border-slate-100 px-5 py-4">
                    <div>
                        <h2 class="text-sm font-bold text-slate-900">{{ $decision === 'verified' ? 'Verifikasi Pembayaran' : 'Tolak Pembayaran' }}</h2>
                        <p class="mt-0.5 text-xs text-slate-500">{{ $reviewing->invoice_number }} · {{ $reviewing->application?->user?->name }}</p>
                    </div>
                    <button type="button" wire:click="closeReview" class="adm-btn-icon" aria-label="Tutup"><x-admin.icon name="x" class="h-5 w-5" /></button>
                </div>
                <div class="space-y-4 px-5 py-4">
                    @error('review') <x-admin.alert type="warning">{{ $message }}</x-admin.alert> @enderror
                    <div class="rounded-lg bg-slate-50 px-4 py-3 text-xs text-slate-600">
                        <p>Nominal tagihan: <span class="font-bold text-slate-900">Rp {{ number_format((float) $reviewing->amount, 0, ',', '.') }}</span></p>
                        <p class="mt-1">Rekening tujuan: {{ $reviewing->method?->name ?? '-' }}</p>
                        <p class="mt-1">Tanggal transfer: {{ $reviewing->paid_at?->translatedFormat('d M Y') ?? '-' }}</p>
                    </div>
                    @if ($reviewing->hasProof())
                        <a href="{{ route('files.payment', $reviewing) }}" target="_blank" rel="noopener" class="inline-flex text-xs font-semibold text-unmaris-blue hover:underline">Buka bukti transfer di tab baru &rarr;</a>
                    @endif
                    <div>
                        <label class="adm-label" for="payment-notes">{{ $decision === 'rejected' ? 'Alasan Penolakan' : 'Catatan (opsional)' }}</label>
                        <textarea id="payment-notes" rows="3" wire:model="notes" class="adm-textarea" placeholder="{{ $decision === 'rejected' ? 'Contoh: nominal tidak sesuai atau bukti tidak terbaca...' : 'Catatan internal verifikasi...' }}"></textarea>
                        @error('notes') <span class="adm-error">{{ $message }}</span> @enderror
                    </div>
                </div>
                <div class="flex flex-col-reverse gap-2 border-t border-slate-100 px-5 py-4 sm:flex-row sm:justify-end">
                    <button type="button" wire:click="closeReview" class="adm-btn-secondary">Batal</button>
                    <button type="button" wire:click="confirmReview" wire:loading.attr="disabled"
                            class="{{ $decision === 'verified' ? 'adm-btn-primary' : 'adm-btn-danger' }}">
                        {{ $decision === 'verified' ? 'Verifikasi Pembayaran' : 'Tolak Pembayaran' }}
                    </button>
                </div>
            </div>
        </div>
    @endif
</div>
