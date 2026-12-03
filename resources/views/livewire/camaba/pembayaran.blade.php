<div class="space-y-6">
    @php
        $statusPembayaran = $pendaftar->status_pembayaran;
    @endphp

    <header>
        <h1 class="text-2xl font-semibold tracking-tight text-slate-900">Administrasi Pendaftaran</h1>
        <p class="mt-1 text-sm text-slate-600">Lakukan pembayaran biaya pendaftaran untuk memproses berkasmu.</p>
    </header>

    @if (session('message'))
        <x-camaba.alert tone="success">{{ session('message') }}</x-camaba.alert>
    @endif

    <div class="grid gap-6 lg:grid-cols-2">
        {{-- Rekening tujuan --}}
        <section class="space-y-3">
            <div class="flex items-baseline justify-between gap-3">
                <h2 class="text-base font-semibold text-slate-900">Rekening tujuan</h2>
                <p class="text-sm text-slate-600">
                    Biaya: <span class="font-semibold text-slate-900">Rp {{ number_format((float) $biaya_pendaftaran, 0, ',', '.') }}</span>
                </p>
            </div>

            @forelse ($bank_accounts as $bank)
                <article class="rounded-xl border border-slate-200 bg-white p-4">
                    <p class="text-xs font-medium uppercase tracking-wide text-slate-500">{{ $bank['bank'] }}</p>
                    <p class="mt-1 font-mono text-lg font-semibold tracking-wide text-slate-900">{{ $bank['rekening'] }}</p>
                    <p class="mt-0.5 text-xs text-slate-500">a.n. {{ $bank['atas_nama'] }}</p>

                    <div x-data="{ copied: false }" class="mt-3">
                        <button type="button"
                            @click="navigator.clipboard?.writeText(@js($bank['rekening'])); copied = true; setTimeout(() => copied = false, 2000)"
                            class="inline-flex min-h-[44px] items-center gap-2 rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm font-medium text-slate-700 transition hover:bg-slate-50 focus:outline-none focus-visible:ring-2 focus-visible:ring-brand-500">
                            <x-camaba.icon name="clipboard" size="sm" />
                            <span x-text="copied ? 'Nomor tersalin' : 'Salin nomor rekening'">Salin nomor rekening</span>
                        </button>
                    </div>
                </article>
            @empty
                <x-camaba.alert tone="danger" title="Rekening belum tersedia">
                    Belum ada data rekening aktif. Silakan hubungi admin melalui menu Bantuan.
                </x-camaba.alert>
            @endforelse

            <x-camaba.alert tone="info">
                Pastikan nominal transfer sesuai, termasuk tiga digit terakhir, agar verifikasi lebih cepat.
            </x-camaba.alert>
        </section>

        {{-- Konfirmasi --}}
        <section class="h-fit rounded-2xl border border-slate-200 bg-white p-5 sm:p-6">
            <h2 class="text-base font-semibold text-slate-900">Konfirmasi pembayaran</h2>

            @if ($statusPembayaran === 'lunas')
                <div class="mt-5 rounded-xl border border-emerald-200 bg-emerald-50 p-5 text-center">
                    <span class="mx-auto flex h-12 w-12 items-center justify-center rounded-full bg-white text-emerald-700">
                        <x-camaba.icon name="check-circle" size="lg" />
                    </span>
                    <p class="mt-3 font-semibold text-emerald-900">Pembayaran lunas</p>
                    <p class="mt-1 text-sm text-emerald-800">Terima kasih. Data kamu sedang diproses ke tahap seleksi.</p>
                </div>

            @elseif ($statusPembayaran === 'menunggu_verifikasi' && ! $gantiFile)
                <div class="mt-5 space-y-4">
                    <div class="rounded-xl border border-amber-200 bg-amber-50 p-4">
                        <p class="flex items-center gap-2 font-semibold text-amber-900">
                            <x-camaba.icon name="clock" size="sm" />
                            Menunggu verifikasi
                        </p>
                        <p class="mt-1 text-sm text-amber-800">Admin sedang memeriksa bukti transfermu. Proses ini biasanya 1x24 jam.</p>
                    </div>

                    @if ($pendaftar->bukti_pembayaran)
                        @php
                            $buktiUrl = route('pembayaran.bukti', $pendaftar);
                            $buktiPdf = strtolower(pathinfo($pendaftar->bukti_pembayaran, PATHINFO_EXTENSION)) === 'pdf';
                        @endphp

                        <div>
                            <p class="mb-2 text-xs font-medium uppercase tracking-wide text-slate-500">Bukti terkirim</p>
                            <a href="{{ $buktiUrl }}" target="_blank" rel="noopener"
                                class="block overflow-hidden rounded-xl border border-slate-200 bg-slate-50">
                                @if ($buktiPdf)
                                    <span class="flex h-40 w-full items-center justify-center gap-2 text-sm font-medium text-slate-700">
                                        <x-camaba.icon name="document" size="sm" />
                                        Lihat bukti transfer (PDF)
                                    </span>
                                @else
                                    <img src="{{ $buktiUrl }}"
                                        alt="Bukti transfer yang sudah dikirim"
                                        class="h-40 w-full object-contain"
                                        onerror="this.style.display='none'">
                                @endif
                            </a>
                        </div>
                    @endif

                    <button type="button" wire:click="$set('gantiFile', true)"
                        class="inline-flex min-h-[44px] items-center gap-2 rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm font-medium text-slate-700 transition hover:bg-slate-50 focus:outline-none focus-visible:ring-2 focus-visible:ring-brand-500">
                        <x-camaba.icon name="upload" size="sm" />
                        Ganti bukti transfer
                    </button>
                </div>

            @else
                @if ($statusPembayaran === 'ditolak')
                    <div class="mt-5">
                        <x-camaba.alert tone="danger" title="Pembayaran ditolak">
                            Bukti transfer tidak valid. Periksa nominal dan kejelasan foto, lalu unggah ulang.
                        </x-camaba.alert>
                    </div>
                @endif

                <div class="mt-5">
                    @include('livewire.camaba.partials.inline-upload-logic')
                </div>

                @if ($statusPembayaran === 'menunggu_verifikasi' && $gantiFile)
                    <button type="button" wire:click="$set('gantiFile', false)"
                        class="mt-3 inline-flex min-h-[44px] items-center text-sm font-medium text-slate-600 hover:text-slate-900">
                        Batal mengganti bukti
                    </button>
                @endif
            @endif
        </section>
    </div>
</div>
