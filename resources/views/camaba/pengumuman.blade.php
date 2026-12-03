<div class="space-y-6">
    @php
        $status = $pendaftar->status_pendaftaran;

        $statusMeta = match ($status) {
            'lulus' => ['label' => 'Lulus seleksi', 'tone' => 'valid'],
            'gagal' => ['label' => 'Tidak lulus', 'tone' => 'rejected'],
            default => ['label' => 'Menunggu hasil', 'tone' => 'pending'],
        };
    @endphp

    <header class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
        <div>
            <h1 class="text-2xl font-semibold tracking-tight text-slate-900">Pengumuman Seleksi</h1>
            <p class="mt-1 text-sm text-slate-600">Hasil seleksi penerimaan mahasiswa baru UNMARIS.</p>
        </div>

        <x-camaba.badge :tone="$statusMeta['tone']">{{ $statusMeta['label'] }}</x-camaba.badge>
    </header>

    @if ($status === 'lulus')
        <section class="rounded-2xl border border-emerald-200 bg-white p-6 sm:p-8">
            <span class="flex h-12 w-12 items-center justify-center rounded-full bg-emerald-50 text-emerald-700">
                <x-camaba.icon name="check-circle" size="lg" />
            </span>

            <h2 class="mt-4 text-xl font-semibold text-slate-900">Selamat, Anda diterima</h2>
            <p class="mt-2 max-w-2xl text-sm text-slate-600">
                Selamat datang di keluarga besar Universitas Stella Maris Sumba. Perjalananmu dimulai dari sini.
            </p>

            <dl class="mt-5 max-w-md rounded-xl border border-slate-200 bg-slate-50 p-4">
                <dt class="text-xs font-medium uppercase tracking-wide text-slate-500">Program studi diterima</dt>
                <dd class="mt-1 text-lg font-semibold text-slate-900">{{ $pendaftar->prodi_diterima ?: 'Belum ditetapkan' }}</dd>
            </dl>

            <div class="mt-6">
                <x-camaba.button :href="route('camaba.pengumuman.cetak')" variant="primary">
                    <x-camaba.icon name="document" size="sm" />
                    Unduh surat keterangan lulus (PDF)
                </x-camaba.button>
            </div>
        </section>
    @elseif ($status === 'gagal')
        <section class="rounded-2xl border border-red-200 bg-white p-6 sm:p-8">
            <span class="flex h-12 w-12 items-center justify-center rounded-full bg-red-50 text-red-700">
                <x-camaba.icon name="x-mark" size="lg" />
            </span>

            <h2 class="mt-4 text-xl font-semibold text-slate-900">Mohon maaf, Anda belum lulus</h2>
            <p class="mt-2 max-w-2xl text-sm text-slate-600">
                Berdasarkan hasil seleksi, Anda dinyatakan belum lulus seleksi masuk UNMARIS tahun ini.
                Terima kasih sudah mengikuti seluruh proses seleksi.
            </p>

            <p class="mt-4 text-sm text-slate-500">
                Jika ada pertanyaan mengenai hasil seleksi, silakan hubungi panitia melalui menu Bantuan.
            </p>
        </section>
    @else
        <section class="rounded-2xl border border-amber-200 bg-white p-6 sm:p-8">
            <span class="flex h-12 w-12 items-center justify-center rounded-full bg-amber-50 text-amber-700">
                <x-camaba.icon name="clock" size="lg" />
            </span>

            <h2 class="mt-4 text-xl font-semibold text-slate-900">Hasil seleksi sedang diproses</h2>
            <p class="mt-2 max-w-2xl text-sm text-slate-600">
                Data pendaftaranmu sedang diverifikasi oleh panitia PMB. Silakan cek halaman ini secara berkala.
            </p>

            <div class="mt-5 inline-flex items-center gap-2 rounded-lg bg-slate-100 px-3 py-2 text-sm text-slate-700">
                <span class="font-medium">Status saat ini:</span>
                <span class="font-semibold">{{ strtoupper($status ?: 'PROSES') }}</span>
            </div>
        </section>
    @endif
</div>
