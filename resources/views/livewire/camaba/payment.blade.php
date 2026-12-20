<div class="space-y-5">
    @if ($setupError)
        <x-camaba.alert tone="warning">{{ $setupError }}</x-camaba.alert>
    @endif

    @if (! $application)
        <x-camaba.card class="text-center">
            <h1 class="text-lg font-bold text-slate-900">Pembayaran belum tersedia</h1>
            <p class="mt-2 text-sm text-slate-600">{{ $setupError ?? 'Belum ada pendaftaran aktif.' }}</p>
            <x-camaba.button href="{{ route('camaba.dashboard') }}" variant="secondary" class="mt-4">Kembali ke Beranda</x-camaba.button>
        </x-camaba.card>
    @else
        <div>
            <p class="text-xs font-bold uppercase tracking-[0.14em] text-unmaris-blue">Keuangan</p>
            <h1 class="mt-1 text-2xl font-bold text-slate-900">Pembayaran Pendaftaran</h1>
            <p class="mt-1 text-sm text-slate-600">
                @if ($application->payment?->status?->value === 'verified')
                    Pembayaran pendaftaran Anda telah diterima. Unduh kuitansi resmi sebagai bukti pembayaran.
                @elseif ($cashMethod)
                    Transfer sesuai nominal tagihan lalu unggah bukti pembayaran, atau bayar tunai langsung kepada panitia PMB.
                @else
                    Transfer sesuai nominal tagihan, lalu unggah bukti pembayaran.
                @endif
            </p>
        </div>

        @if ($statusMessage)
            <x-camaba.alert tone="success">{{ $statusMessage }}</x-camaba.alert>
        @endif

        @if (! $application->payment)
            <x-camaba.alert tone="warning" title="Tagihan belum tersedia">Tagihan dibuat setelah Anda mengonfirmasi jalur dan program studi pada langkah Mulai Pendaftaran.</x-camaba.alert>
            <x-camaba.button href="{{ route('camaba.mulai') }}" variant="primary">Mulai Pendaftaran</x-camaba.button>
        @else
            @php $payment = $application->payment; @endphp

            <div class="grid gap-4 sm:grid-cols-[1.1fr_0.9fr]">
                <x-camaba.card>
                    <div class="flex items-start justify-between gap-3">
                        <div>
                            <p class="text-xs font-bold uppercase tracking-wide text-slate-400">Tagihan</p>
                            <p class="mt-1 font-mono text-sm font-bold text-slate-900">{{ $payment->invoice_number }}</p>
                        </div>
                        <span @class([
                            'rounded-full px-2.5 py-1 text-[11px] font-bold',
                            'bg-slate-100 text-slate-600' => $payment->status->value === 'unpaid',
                            'bg-amber-50 text-amber-700' => $payment->status->value === 'pending',
                            'bg-emerald-50 text-emerald-700' => $payment->status->value === 'verified',
                            'bg-red-50 text-red-700' => $payment->status->value === 'rejected',
                        ])>{{ $payment->status->label() }}</span>
                    </div>
                    <p class="mt-4 text-3xl font-black tracking-tight text-slate-900">Rp {{ number_format((float) $payment->amount, 0, ',', '.') }}</p>
                    @php $isCashPayment = (bool) $payment->method?->isCash(); @endphp
                    <dl class="mt-4 space-y-2 text-xs">
                        <div class="flex justify-between gap-3"><dt class="text-slate-500">Jalur</dt><dd class="font-semibold text-slate-700">{{ $application->admissionPath?->name ?? '-' }}</dd></div>
                        <div class="flex justify-between gap-3"><dt class="text-slate-500">{{ $isCashPayment ? 'Tanggal pembayaran' : 'Tanggal transfer' }}</dt><dd class="font-semibold text-slate-700">{{ $payment->paid_at?->translatedFormat('d M Y') ?? '-' }}</dd></div>
                        <div class="flex justify-between gap-3"><dt class="text-slate-500">{{ $isCashPayment ? 'Metode pembayaran' : 'Rekening tujuan' }}</dt><dd class="text-right font-semibold text-slate-700">{{ $payment->method?->name ?? '-' }}</dd></div>
                    </dl>

                    @if ($payment->rejection_reason)
                        <div class="mt-4 rounded-lg border border-red-200 bg-red-50 px-3 py-2 text-xs text-red-700">
                            <p class="font-bold">Bukti pembayaran ditolak</p>
                            <p class="mt-0.5">{{ $payment->rejection_reason }}</p>
                        </div>
                    @endif

                    @if ($payment->hasProof())
                        <a href="{{ route('files.payment', $payment) }}" target="_blank" rel="noopener" class="mt-4 inline-flex text-xs font-bold text-unmaris-blue hover:underline">Lihat bukti pembayaran &rarr;</a>
                    @endif

                    @if ($payment->submissions->isNotEmpty())
                        <details class="mt-4 border-t border-slate-100 pt-3" open>
                            <summary class="cursor-pointer text-xs font-bold text-slate-700">Riwayat pengajuan ({{ $payment->submissions->count() }})</summary>
                            <ul class="mt-2 space-y-2">
                                @foreach ($payment->submissions as $submission)
                                    <li class="rounded-lg border border-slate-200 px-3 py-2" wire:key="submission-{{ $submission->id }}">
                                        <div class="flex items-center justify-between gap-2">
                                            <span class="text-xs font-semibold text-slate-700">Versi {{ $submission->version_number }}</span>
                                            <span @class([
                                                'rounded-full px-2 py-0.5 text-[10px] font-bold',
                                                'bg-slate-100 text-slate-600' => $submission->status->value === 'unpaid',
                                                'bg-amber-50 text-amber-700' => $submission->status->value === 'pending',
                                                'bg-emerald-50 text-emerald-700' => $submission->status->value === 'verified',
                                                'bg-red-50 text-red-700' => $submission->status->value === 'rejected',
                                            ])>{{ $submission->status->label() }}</span>
                                        </div>
                                        <p class="mt-1 text-[11px] text-slate-500">{{ $submission->paid_at?->translatedFormat('d M Y') ?? '-' }} · {{ $submission->method?->name ?? '-' }}</p>
                                        @if ($submission->rejection_reason)
                                            <p class="mt-1 text-[11px] text-red-600">Ditolak: {{ $submission->rejection_reason }}</p>
                                        @endif
                                        @if ($submission->hasProof())
                                            <a href="{{ route('files.payment.submission', $submission) }}" target="_blank" rel="noopener" class="mt-1 inline-block text-[11px] font-semibold text-unmaris-blue hover:underline">Lihat bukti versi {{ $submission->version_number }}</a>
                                        @endif
                                    </li>
                                @endforeach
                            </ul>
                        </details>
                    @endif
                </x-camaba.card>

                <x-camaba.card>
                    @if ($payment->status->value === 'verified')
                        <h2 class="text-sm font-bold text-slate-900">Pembayaran Diterima</h2>
                        <dl class="mt-3 space-y-2 text-xs">
                            <div class="flex justify-between gap-3"><dt class="text-slate-500">Metode</dt><dd class="text-right font-semibold text-slate-700">{{ $payment->method?->name ?? '-' }}</dd></div>
                            <div class="flex justify-between gap-3"><dt class="text-slate-500">Dibayar</dt><dd class="font-semibold text-slate-700">{{ $payment->paid_at?->translatedFormat('d M Y') ?? '-' }}</dd></div>
                            <div class="flex justify-between gap-3"><dt class="text-slate-500">Kuitansi</dt><dd class="font-mono font-semibold text-slate-700">{{ $payment->receipt_number ?? '-' }}</dd></div>
                        </dl>
                    @else
                        <h2 class="text-sm font-bold text-slate-900">Metode Pembayaran</h2>
                        <div class="mt-3 space-y-3">
                            @forelse ($methods as $method)
                                <div class="rounded-lg border border-slate-200 p-3">
                                    <p class="text-xs font-bold text-slate-800">Transfer &middot; {{ $method->name }}</p>
                                    <p class="mt-1 font-mono text-sm font-bold text-slate-900">{{ $method->account_number }}</p>
                                    <p class="mt-0.5 text-[11px] text-slate-500">a.n. {{ $method->account_holder }}</p>
                                </div>
                            @empty
                                <p class="rounded-lg border border-amber-200 bg-amber-50 px-3 py-2 text-xs text-amber-800">Belum ada rekening tujuan transfer yang aktif. Hubungi panitia PMB.</p>
                            @endforelse
                            @if ($cashMethod)
                                <div class="rounded-lg border border-emerald-200 bg-emerald-50 p-3">
                                    <div class="flex items-start justify-between gap-2">
                                        <div>
                                            <p class="text-xs font-bold text-emerald-900">Pembayaran tunai tersedia</p>
                                            <p class="mt-0.5 text-[11px] font-semibold text-emerald-800">{{ $cashMethod->name }} &middot; bayar di loket panitia</p>
                                        </div>
                                        <span class="shrink-0 rounded-full bg-emerald-100 px-2 py-0.5 text-[10px] font-bold text-emerald-700">Tersedia</span>
                                    </div>
                                    <p class="mt-2 text-[11px] leading-relaxed text-emerald-800">{{ $cashMethod->instructions ?: 'Bayar tunai langsung kepada panitia PMB.' }}</p>
                                    <p class="mt-1.5 text-[11px] leading-relaxed text-emerald-800">Metode {{ $cashMethod->name }} tidak dipilih melalui unggah bukti transfer. Bayar langsung kepada petugas panitia agar pembayaran dicatat dan kuitansi resmi diterbitkan.</p>
                                </div>
                            @endif
                        </div>
                        <p class="mt-3 text-[11px] leading-relaxed text-slate-500">Panitia tidak pernah meminta transfer ke rekening pribadi.</p>
                    @endif
                </x-camaba.card>
            </div>

            @if ($application->isFinal() && $payment->status->value !== 'verified')
                <x-camaba.alert tone="warning" title="Pendaftaran sudah final">Pendaftaran ini telah selesai atau dibatalkan. Bukti pembayaran tidak dapat diunggah lagi.</x-camaba.alert>
            @elseif ($payment->status->value !== 'verified' && $payment->status->value !== 'pending')
                <x-camaba.card>
                    <h2 class="text-sm font-bold text-slate-900">Unggah Bukti Transfer</h2>
                    @if ($methods->isEmpty())
                        <x-camaba.alert tone="warning" class="mt-3" title="Rekening transfer belum tersedia">
                            Belum ada rekening tujuan transfer yang aktif. Hubungi panitia PMB untuk informasi pembayaran.
                        </x-camaba.alert>
                    @else
                        <p class="mt-1 text-xs text-slate-500">Pastikan nominal, tanggal, dan tujuan transfer terlihat jelas.</p>

                        @error('proof') <x-camaba.alert tone="danger" class="mt-3">{{ $message }}</x-camaba.alert> @enderror

                        <form wire:submit="uploadProof" class="mt-4 grid gap-4 sm:grid-cols-2"
                              x-data="{ uploading: false, progress: 0 }"
                              x-on:livewire-upload-start="uploading = true; progress = 0"
                              x-on:livewire-upload-progress="progress = $event.detail.progress"
                              x-on:livewire-upload-finish="uploading = false"
                              x-on:livewire-upload-error="uploading = false">
                            <div>
                                <label class="mb-1.5 block text-xs font-bold uppercase tracking-wide text-slate-500">Rekening Tujuan</label>
                                <select wire:model="payment_method_id" class="block w-full rounded-lg border border-slate-300 px-3 py-2.5 text-sm focus:border-unmaris-blue focus:outline-none focus:ring-1 focus:ring-unmaris-blue">
                                    <option value="">Pilih rekening</option>
                                    @foreach ($methods as $method)
                                        <option value="{{ $method->id }}">{{ $method->name }} – {{ $method->account_number }}</option>
                                    @endforeach
                                </select>
                                @error('payment_method_id')<p class="mt-1 text-xs text-red-600">{{ $message }}</p>@enderror
                            </div>
                            <div>
                                <label class="mb-1.5 block text-xs font-bold uppercase tracking-wide text-slate-500">Tanggal Transfer</label>
                                <input type="date" max="{{ now()->format('Y-m-d') }}" wire:model="paid_at" class="block w-full rounded-lg border border-slate-300 px-3 py-2.5 text-sm focus:border-unmaris-blue focus:outline-none focus:ring-1 focus:ring-unmaris-blue">
                                @error('paid_at')<p class="mt-1 text-xs text-red-600">{{ $message }}</p>@enderror
                            </div>
                            <div class="sm:col-span-2">
                                <label class="mb-1.5 block text-xs font-bold uppercase tracking-wide text-slate-500">Bukti Transfer (JPG, PNG, PDF maks. 5 MB)</label>
                                <input type="file" wire:model="proof" accept=".jpg,.jpeg,.png,.pdf"
                                       class="block w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-xs text-slate-600 file:mr-3 file:rounded-md file:border-0 file:bg-slate-100 file:px-3 file:py-1.5 file:text-xs file:font-semibold file:text-slate-700">
                                <div x-show="uploading" x-cloak class="mt-2">
                                    <div class="flex items-center justify-between text-[11px] font-semibold text-unmaris-blue">
                                        <span>Mengunggah bukti transfer...</span>
                                        <span x-text="progress + '%'"></span>
                                    </div>
                                    <div class="mt-1 h-1.5 w-full overflow-hidden rounded-full bg-slate-100">
                                        <div class="h-full rounded-full bg-unmaris-blue transition-all duration-150" :style="'width: ' + progress + '%'"></div>
                                    </div>
                                </div>
                                @error('proof')<p class="mt-1 text-xs text-red-600">{{ $message }}</p>@enderror
                            </div>
                            <div class="sm:col-span-2">
                                <button type="submit" wire:loading.attr="disabled" :disabled="uploading"
                                        class="inline-flex min-h-[44px] items-center justify-center rounded-lg bg-unmaris-blue px-5 py-2.5 text-sm font-bold text-white hover:bg-blue-900 disabled:cursor-not-allowed disabled:opacity-60">
                                    <span x-show="! uploading">Kirim Bukti Pembayaran</span>
                                    <span x-show="uploading" x-cloak>Menunggu unggahan selesai...</span>
                                </button>
                            </div>
                        </form>
                    @endif
                </x-camaba.card>
            @elseif ($payment->status->value === 'pending')
                <x-camaba.alert tone="info" title="Menunggu verifikasi">
                    Bukti pembayaran Anda sudah kami terima dan sedang menunggu verifikasi panitia. Anda tidak dapat mengunggah bukti baru sampai proses verifikasi selesai atau bukti sebelumnya ditolak.
                </x-camaba.alert>
            @else
                <x-camaba.alert tone="success" title="Pembayaran terverifikasi">Pembayaran Anda telah terverifikasi. Pantau status pendaftaran Anda di beranda.</x-camaba.alert>
                <div class="flex flex-col gap-2 sm:flex-row">
                    @if ($payment->receipt_number)
                        <a href="{{ route('camaba.pembayaran.receipt', $payment) }}" target="_blank" rel="noopener"
                           class="inline-flex min-h-[44px] items-center justify-center rounded-lg bg-unmaris-blue px-5 py-2.5 text-sm font-bold text-white transition hover:bg-blue-900">
                            Unduh Kuitansi ({{ $payment->receipt_number }})
                        </a>
                    @endif
                    <x-camaba.button href="{{ route('camaba.dashboard') }}" variant="secondary">Kembali ke Beranda</x-camaba.button>
                </div>

                @if ($payment->method?->is_cash)
                    <x-camaba.card>
                        <h2 class="text-sm font-bold text-slate-900">Unggah Bukti Kuitansi Tunai (Cap Basah)</h2>
                        <p class="mt-1 text-xs leading-relaxed text-slate-500">
                            Jika panitia telah mencatat pembayaran tunai dan menyerahkan kuitansi resmi bertanda tangan/cap basah, unggah foto atau PDF kuitansi tersebut sebagai arsip bukti pembayaran Anda.
                        </p>
                        @if ($payment->hasProof())
                            <a href="{{ route('files.payment', $payment) }}" target="_blank" rel="noopener"
                               class="mt-3 inline-flex text-xs font-bold text-unmaris-blue hover:underline">
                                Lihat bukti kuitansi tunai yang sudah diunggah &rarr;
                            </a>
                        @endif

                        @error('cashReceiptProof') <x-camaba.alert tone="danger" class="mt-3">{{ $message }}</x-camaba.alert> @enderror

                        <form wire:submit="uploadCashReceiptProof" class="mt-4 grid gap-4"
                              x-data="{ uploading: false, progress: 0 }"
                              x-on:livewire-upload-start="uploading = true; progress = 0"
                              x-on:livewire-upload-progress="progress = $event.detail.progress"
                              x-on:livewire-upload-finish="uploading = false"
                              x-on:livewire-upload-error="uploading = false">
                            <div>
                                <label class="mb-1.5 block text-xs font-bold uppercase tracking-wide text-slate-500">
                                    {{ $payment->hasProof() ? 'Unggah Ulang / Perbarui Bukti Kuitansi (JPG, PNG, PDF maks. 5 MB)' : 'Bukti Kuitansi Tunai (JPG, PNG, PDF maks. 5 MB)' }}
                                </label>
                                <input type="file" wire:model="cashReceiptProof" accept=".jpg,.jpeg,.png,.pdf"
                                       class="block w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-xs text-slate-600 file:mr-3 file:rounded-md file:border-0 file:bg-slate-100 file:px-3 file:py-1.5 file:text-xs file:font-semibold file:text-slate-700">
                                <div x-show="uploading" x-cloak class="mt-2">
                                    <div class="flex items-center justify-between text-[11px] font-semibold text-unmaris-blue">
                                        <span>Mengunggah bukti kuitansi...</span>
                                        <span x-text="progress + '%'"></span>
                                    </div>
                                    <div class="mt-1 h-1.5 w-full overflow-hidden rounded-full bg-slate-100">
                                        <div class="h-full rounded-full bg-unmaris-blue transition-all duration-150" :style="'width: ' + progress + '%'"></div>
                                    </div>
                                </div>
                                @error('cashReceiptProof')<p class="mt-1 text-xs text-red-600">{{ $message }}</p>@enderror
                            </div>
                            <div>
                                <button type="submit" wire:loading.attr="disabled" :disabled="uploading"
                                        class="inline-flex min-h-[44px] items-center justify-center rounded-lg bg-unmaris-blue px-5 py-2.5 text-sm font-bold text-white transition hover:bg-blue-900 disabled:cursor-not-allowed disabled:opacity-60">
                                    <span x-show="! uploading">Unggah Bukti Kuitansi Tunai</span>
                                    <span x-show="uploading" x-cloak>Menunggu unggahan selesai...</span>
                                </button>
                            </div>
                        </form>
                    </x-camaba.card>
                @endif
            @endif
        @endif
    @endif
</div>
