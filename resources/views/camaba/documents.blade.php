<div class="space-y-6">
    <header class="flex flex-col gap-3 sm:flex-row sm:items-start sm:justify-between">
        <div>
            <h1 class="text-2xl font-semibold tracking-tight text-slate-900">Dokumen pendaftaran</h1>
            <p class="mt-1 text-sm text-slate-600">
                Pantau status verifikasi setiap berkas yang kamu unggah.
            </p>
        </div>

        <x-camaba.button :href="route('camaba.formulir')" variant="secondary" class="sm:shrink-0">
            <x-camaba.icon name="document" size="sm" />
            Buka formulir
        </x-camaba.button>
    </header>

    <x-camaba.alert tone="info">
        Setelah dokumen berstatus <strong>Valid</strong>, dokumen terkunci dan tidak dapat diubah
        atau dihapus. Hubungi panitia melalui menu Bantuan bila ada kekeliruan.
    </x-camaba.alert>

    {{-- Ringkasan --}}
    <section aria-label="Ringkasan dokumen" class="grid grid-cols-2 gap-3 lg:grid-cols-4">
        <div class="rounded-xl border border-slate-200 bg-white p-4">
            <p class="text-xs font-medium uppercase tracking-wide text-slate-500">Total</p>
            <p class="mt-1 text-2xl font-semibold text-slate-900">{{ $ringkasan['total'] }}</p>
            <p class="text-xs text-slate-500">dokumen terdaftar</p>
        </div>

        <div class="rounded-xl border border-emerald-200 bg-emerald-50 p-4">
            <p class="text-xs font-medium uppercase tracking-wide text-emerald-800">Valid</p>
            <p class="mt-1 text-2xl font-semibold text-emerald-900">{{ $ringkasan['valid'] }}</p>
            <p class="text-xs text-emerald-800">sudah diverifikasi</p>
        </div>

        <div class="rounded-xl border border-amber-200 bg-amber-50 p-4">
            <p class="text-xs font-medium uppercase tracking-wide text-amber-800">Menunggu</p>
            <p class="mt-1 text-2xl font-semibold text-amber-900">{{ $ringkasan['menunggu'] }}</p>
            <p class="text-xs text-amber-800">sedang diperiksa</p>
        </div>

        <div @class([
            'rounded-xl border p-4',
            'border-red-200 bg-red-50' => $ringkasan['perlu_aksi'] > 0,
            'border-slate-200 bg-white' => $ringkasan['perlu_aksi'] === 0,
        ])>
            <p @class([
                'text-xs font-medium uppercase tracking-wide',
                'text-red-700' => $ringkasan['perlu_aksi'] > 0,
                'text-slate-500' => $ringkasan['perlu_aksi'] === 0,
            ])>Perlu tindakan</p>
            <p @class([
                'mt-1 text-2xl font-semibold',
                'text-red-800' => $ringkasan['perlu_aksi'] > 0,
                'text-slate-900' => $ringkasan['perlu_aksi'] === 0,
            ])>{{ $ringkasan['perlu_aksi'] }}</p>
            <p @class([
                'text-xs',
                'text-red-700' => $ringkasan['perlu_aksi'] > 0,
                'text-slate-500' => $ringkasan['perlu_aksi'] === 0,
            ])>belum lengkap / ditolak</p>
        </div>
    </section>

    {{-- Daftar dokumen --}}
    <section aria-label="Daftar dokumen" class="space-y-3">
        @foreach ($documents as $doc)
            <article class="rounded-2xl border border-slate-200 bg-white p-4 sm:p-5">
                <div class="flex flex-col gap-3 sm:flex-row sm:items-start sm:justify-between">
                    <div class="flex min-w-0 items-start gap-3">
                        <span @class([
                            'flex h-11 w-11 shrink-0 items-center justify-center rounded-xl',
                            'bg-emerald-50 text-emerald-700' => $doc['status'] === 'verified',
                            'bg-amber-50 text-amber-700' => $doc['status'] === 'waiting',
                            'bg-red-50 text-red-700' => $doc['status'] === 'rejected',
                            'bg-slate-100 text-slate-600' => ! in_array($doc['status'], ['verified', 'waiting', 'rejected'], true),
                        ])>
                            @if ($doc['key'] === 'foto')
                                <x-camaba.icon name="photo" />
                            @elseif ($doc['locked'])
                                <x-camaba.icon name="lock-closed" />
                            @else
                                <x-camaba.icon name="document" />
                            @endif
                        </span>

                        <div class="min-w-0">
                            <div class="flex flex-wrap items-center gap-2">
                                <h2 class="text-base font-semibold text-slate-900">{{ $doc['label'] }}</h2>

                                @if ($doc['wajib'])
                                    <span class="rounded-full bg-slate-100 px-2 py-0.5 text-[11px] font-medium text-slate-600">Wajib</span>
                                @else
                                    <span class="rounded-full bg-slate-100 px-2 py-0.5 text-[11px] font-medium text-slate-600">Opsional</span>
                                @endif

                                <x-camaba.badge :tone="$doc['tone']">{{ $doc['status_label'] }}</x-camaba.badge>
                            </div>

                            <p class="mt-1 text-sm text-slate-600">{{ $doc['keterangan'] }}</p>

                            @if ($doc['status'] === 'rejected' && $doc['reason'])
                                <p class="mt-2 rounded-lg bg-red-50 px-3 py-2 text-sm text-red-800">
                                    <span class="font-semibold">Alasan penolakan:</span> {{ $doc['reason'] }}
                                </p>
                            @endif

                            @if ($doc['locked'])
                                <p class="mt-2 flex items-center gap-1.5 text-xs font-medium text-emerald-800">
                                    <x-camaba.icon name="lock-closed" size="sm" />
                                    Sudah divalidasi dan terkunci.
                                </p>
                            @elseif ($doc['status'] === 'waiting')
                                <p class="mt-2 flex items-center gap-1.5 text-xs font-medium text-amber-800">
                                    <x-camaba.icon name="clock" size="sm" />
                                    Sedang diperiksa panitia.
                                </p>
                            @endif
                        </div>
                    </div>

                    <div class="flex shrink-0 flex-wrap items-center gap-2 sm:justify-end">
                        @if ($doc['url'])
                            <x-camaba.button :href="$doc['url']" variant="secondary" target="_blank" rel="noopener">
                                <x-camaba.icon name="eye" size="sm" />
                                Lihat berkas
                            </x-camaba.button>
                        @endif

                        @if ($doc['bisa_ubah'])
                            <x-camaba.button :href="route('camaba.formulir')" variant="primary">
                                <x-camaba.icon name="upload" size="sm" />
                                {{ $doc['status'] === 'rejected' ? 'Perbaiki' : ($doc['path'] ? 'Ganti' : 'Unggah') }}
                            </x-camaba.button>
                        @endif
                    </div>
                </div>
            </article>
        @endforeach
    </section>

    @if ($pendaftar->status_pendaftaran === 'perbaikan')
        <x-camaba.alert tone="warning" title="Formulir dalam mode perbaikan">
            Perbaiki dokumen yang ditolak melalui formulir, lalu kirim ulang agar dapat diverifikasi.
        </x-camaba.alert>
    @endif
</div>
