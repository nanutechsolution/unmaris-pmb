<div class="space-y-6">
    @php
        $namaDepan = explode(' ', trim((string) auth()->user()?->name))[0] ?? 'Camaba';

        // Kumpulan alasan dokumen yang ditolak admin (jika ada).
        $rejectionDetails = [];
        if ($pendaftar && ! empty($pendaftar->doc_status)) {
            $labelDokumen = [
                'ktp' => 'KTP',
                'kk' => 'Kartu Keluarga',
                'akta' => 'Akta Kelahiran',
                'ijazah' => 'Ijazah / SKL',
                'transkrip' => 'Transkrip Nilai',
                'beasiswa' => 'Berkas Beasiswa',
            ];

            foreach ($pendaftar->doc_status as $kunci => $status) {
                if (($status['status'] ?? null) === 'rejected') {
                    $rejectionDetails[] = ($labelDokumen[$kunci] ?? ucfirst($kunci)) . ': ' . ($status['reason'] ?? 'Tidak valid');
                }
            }
        }

        $langkah = null;

        if (! $pendaftar) {
            $langkah = [
                'tone' => 'info',
                'judul' => 'Lengkapi formulir pendaftaran',
                'deskripsi' => 'Isi biodata dan unggah berkas agar pendaftaranmu bisa diproses panitia.',
                'label' => 'Isi formulir',
                'route' => route('camaba.formulir'),
            ];
        } elseif ($pendaftar->status_pembayaran === 'ditolak') {
            $langkah = [
                'tone' => 'danger',
                'judul' => 'Bukti pembayaran ditolak',
                'deskripsi' => 'Periksa kembali nominal dan kejelasan foto bukti transfer, lalu unggah ulang.',
                'label' => 'Unggah ulang bukti',
                'route' => route('camaba.pembayaran'),
            ];
        } elseif ($pendaftar->status_pendaftaran === 'perbaikan') {
            $langkah = [
                'tone' => 'danger',
                'judul' => 'Perbaiki dokumen pendaftaran',
                'deskripsi' => 'Beberapa berkas perlu diperbaiki sebelum diverifikasi ulang oleh panitia.',
                'label' => 'Perbaiki dokumen',
                'route' => route('camaba.formulir'),
            ];
        } elseif ($pendaftar->status_pendaftaran === 'draft') {
            $langkah = [
                'tone' => 'info',
                'judul' => 'Formulir belum dikirim',
                'deskripsi' => 'Data masih tersimpan sebagai draf. Lengkapi lalu kirim agar dapat diperiksa panitia.',
                'label' => 'Lanjutkan pengisian',
                'route' => route('camaba.formulir'),
            ];
        } elseif ($pendaftar->status_pendaftaran === 'submit' && $pendaftar->status_pembayaran === 'belum_bayar') {
            $langkah = [
                'tone' => 'warning',
                'judul' => 'Selesaikan pembayaran',
                'deskripsi' => 'Formulir sudah terkirim. Lakukan pembayaran biaya pendaftaran agar berkasmu diproses.',
                'label' => 'Bayar sekarang',
                'route' => route('camaba.pembayaran'),
            ];
        } elseif ($pendaftar->status_pembayaran === 'menunggu_verifikasi') {
            $langkah = [
                'tone' => 'warning',
                'judul' => 'Bukti pembayaran sedang diverifikasi',
                'deskripsi' => 'Panitia sedang memeriksa bukti transfermu. Proses ini biasanya memakan waktu 1x24 jam.',
                'label' => null,
                'route' => null,
            ];
        } elseif ($pendaftar->status_pembayaran === 'lunas'
            && ! $pendaftar->jadwal_ujian
            && ! $pendaftar->jadwal_wawancara
            && (int) $pendaftar->nilai_ujian === 0
            && ! in_array($pendaftar->status_pendaftaran, ['lulus', 'gagal'], true)
            && empty($rejectionDetails)) {
            $langkah = [
                'tone' => 'info',
                'judul' => 'Menunggu jadwal ujian',
                'deskripsi' => 'Pembayaran dan berkas sudah beres. Panitia sedang menyusun jadwal seleksimu.',
                'label' => null,
                'route' => null,
            ];
        } elseif ($pendaftar->jadwal_ujian && (int) $pendaftar->nilai_ujian === 0) {
            $langkah = [
                'tone' => 'info',
                'judul' => 'Cetak kartu ujian',
                'deskripsi' => 'Jadwal ujian sudah terbit. Cetak kartu dan bawa saat pelaksanaan seleksi.',
                'label' => 'Cetak kartu ujian',
                'route' => route('camaba.cetak-kartu'),
            ];
        } elseif ($pendaftar->status_pendaftaran === 'lulus') {
            $langkah = [
                'tone' => 'success',
                'judul' => 'Selamat, Anda lulus seleksi',
                'deskripsi' => 'Silakan lihat pengumuman untuk mengunduh surat keterangan lulus.',
                'label' => 'Lihat pengumuman',
                'route' => route('camaba.pengumuman'),
            ];
        } elseif ($pendaftar->status_pendaftaran === 'gagal') {
            $langkah = [
                'tone' => 'neutral',
                'judul' => 'Hasil seleksi sudah keluar',
                'deskripsi' => 'Anda belum lulus pada tahap ini. Terima kasih sudah mengikuti seleksi UNMARIS.',
                'label' => null,
                'route' => null,
            ];
        }

        $borderTone = [
            'info' => 'border-l-brand-600',
            'warning' => 'border-l-amber-500',
            'danger' => 'border-l-red-500',
            'success' => 'border-l-emerald-500',
            'neutral' => 'border-l-slate-400',
        ][$langkah['tone'] ?? 'info'] ?? 'border-l-brand-600';

        $badgeTone = [
            'warning' => 'pending',
            'danger' => 'rejected',
            'success' => 'valid',
        ][$langkah['tone'] ?? ''] ?? 'info';

        $canPrintCard = $pendaftar
            && $pendaftar->status_pembayaran === 'lunas'
            && $pendaftar->jadwal_ujian;

        $canSeeResult = $pendaftar && in_array($pendaftar->status_pendaftaran, ['lulus', 'gagal'], true);

        $statusFormulir = match ($pendaftar?->status_pendaftaran) {
            'perbaikan' => ['label' => 'Perlu revisi', 'tone' => 'rejected'],
            'draft' => ['label' => 'Draf', 'tone' => 'pending'],
            'submit' => ['label' => 'Terkirim', 'tone' => 'valid'],
            'lulus' => ['label' => 'Lulus', 'tone' => 'valid'],
            'gagal' => ['label' => 'Tidak lulus', 'tone' => 'rejected'],
            default => ['label' => 'Belum diisi', 'tone' => 'neutral'],
        };

        $statusPembayaran = match ($pendaftar?->status_pembayaran) {
            'lunas' => ['label' => 'Lunas', 'tone' => 'valid'],
            'menunggu_verifikasi' => ['label' => 'Menunggu verifikasi', 'tone' => 'pending'],
            'ditolak' => ['label' => 'Ditolak', 'tone' => 'rejected'],
            default => ['label' => 'Belum bayar', 'tone' => 'neutral'],
        };
    @endphp

    {{-- Ringkasan progres --}}
    <section class="rounded-2xl border border-slate-200 bg-white p-5 sm:p-6">
        <div class="flex flex-col gap-4 sm:flex-row sm:items-start sm:justify-between">
            <div>
                <p class="text-sm text-slate-500">Selamat datang</p>
                <h1 class="mt-1 text-2xl font-semibold tracking-tight text-slate-900">Halo, {{ $namaDepan }}</h1>
                <p class="mt-1 text-sm text-slate-600">Pantau proses pendaftaranmu di satu tempat.</p>
            </div>

            <x-camaba.badge :tone="in_array($currentStage, ['Siap Ujian', 'Lulus Seleksi'], true) ? 'valid' : 'info'">
                {{ $currentStage }}
            </x-camaba.badge>
        </div>

        <div class="mt-5">
            <div class="flex items-center justify-between text-sm">
                <span class="font-medium text-slate-700">Progres pendaftaran</span>
                <span class="font-semibold text-slate-900">{{ $progress }}%</span>
            </div>
            <div class="mt-2 h-2 w-full overflow-hidden rounded-full bg-slate-100" role="progressbar"
                aria-valuemin="0" aria-valuemax="100" aria-valuenow="{{ $progress }}"
                aria-label="Progres pendaftaran {{ $progress }} persen">
                <div class="h-full rounded-full bg-brand-600 transition-all" style="width: {{ $progress }}%"></div>
            </div>
        </div>
    </section>

    {{-- Satu aksi utama --}}
    @if ($langkah)
        <section class="rounded-2xl border border-slate-200 border-l-4 bg-white p-5 sm:p-6 {{ $borderTone }}">
            <div class="flex flex-col gap-4 sm:flex-row sm:items-start sm:justify-between">
                <div class="min-w-0">
                    <x-camaba.badge :tone="$badgeTone">Langkah berikutnya</x-camaba.badge>
                    <h2 class="mt-3 text-lg font-semibold text-slate-900">{{ $langkah['judul'] }}</h2>
                    <p class="mt-1 text-sm text-slate-600">{{ $langkah['deskripsi'] }}</p>

                    @if (! empty($rejectionDetails))
                        <ul class="mt-3 list-disc space-y-1 pl-5 text-sm text-slate-700">
                            @foreach ($rejectionDetails as $detail)
                                <li>{{ $detail }}</li>
                            @endforeach
                        </ul>
                    @endif
                </div>

                @if ($langkah['label'] && $langkah['route'])
                    <x-camaba.button :href="$langkah['route']" variant="primary" class="sm:shrink-0">
                        {{ $langkah['label'] }}
                        <x-camaba.icon name="arrow-right" size="sm" />
                    </x-camaba.button>
                @endif
            </div>
        </section>
    @endif

    {{-- Jadwal --}}
    @if ($pendaftar && ($pendaftar->jadwal_ujian || $pendaftar->jadwal_wawancara))
        <section class="space-y-3">
            <h2 class="text-base font-semibold text-slate-900">Jadwal saya</h2>

            <div class="grid gap-3 sm:grid-cols-2">
                @if ($pendaftar->jadwal_ujian)
                    <article class="rounded-2xl border border-slate-200 bg-white p-5">
                        <div class="flex items-start gap-3">
                            <span class="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl bg-brand-50 text-brand-700">
                                <x-camaba.icon name="calendar" />
                            </span>
                            <div class="min-w-0">
                                <p class="text-xs font-semibold uppercase tracking-wide text-slate-500">Ujian tulis</p>
                                <p class="mt-1 font-semibold text-slate-900">{{ $pendaftar->jadwal_ujian->translatedFormat('l, d F Y') }}</p>
                                <p class="text-sm text-slate-600">Pukul {{ $pendaftar->jadwal_ujian->format('H:i') }} WITA</p>
                                @if ($pendaftar->lokasi_ujian)
                                    <p class="mt-2 flex items-start gap-1.5 text-sm text-slate-600">
                                        <x-camaba.icon name="map-pin" size="sm" class="mt-0.5" />
                                        <span>{{ $pendaftar->lokasi_ujian }}</span>
                                    </p>
                                @endif
                            </div>
                        </div>
                    </article>
                @endif

                @if ($pendaftar->jadwal_wawancara)
                    <article class="rounded-2xl border border-slate-200 bg-white p-5">
                        <div class="flex items-start gap-3">
                            <span class="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl bg-brand-50 text-brand-700">
                                <x-camaba.icon name="chat" />
                            </span>
                            <div class="min-w-0">
                                <p class="text-xs font-semibold uppercase tracking-wide text-slate-500">Wawancara</p>
                                <p class="mt-1 font-semibold text-slate-900">{{ $pendaftar->jadwal_wawancara->translatedFormat('l, d F Y') }}</p>
                                <p class="text-sm text-slate-600">Pukul {{ $pendaftar->jadwal_wawancara->format('H:i') }} WITA</p>
                                <p class="mt-2 text-sm text-slate-600">Penguji: {{ $pendaftar->pewawancara ?? 'Dosen Penguji' }}</p>
                            </div>
                        </div>
                    </article>
                @endif
            </div>
        </section>
    @endif

    {{-- Menu cepat --}}
    <section class="space-y-3">
        <h2 class="text-base font-semibold text-slate-900">Menu cepat</h2>

        <div class="grid gap-3 sm:grid-cols-2 lg:grid-cols-4">
            <a href="{{ route('camaba.formulir') }}"
                class="group flex min-h-[44px] flex-col gap-3 rounded-2xl border border-slate-200 bg-white p-5 transition hover:border-brand-300 hover:bg-brand-50/40 focus:outline-none focus-visible:ring-2 focus-visible:ring-brand-500">
                <span class="flex h-11 w-11 items-center justify-center rounded-xl bg-brand-50 text-brand-700">
                    <x-camaba.icon name="document" />
                </span>
                <span>
                    <span class="block font-semibold text-slate-900">Formulir</span>
                    <span class="mt-0.5 block text-xs text-slate-500">Biodata dan berkas</span>
                </span>
                <x-camaba.badge :tone="$statusFormulir['tone']" class="mt-auto self-start">{{ $statusFormulir['label'] }}</x-camaba.badge>
            </a>

            <a href="{{ route('camaba.pembayaran') }}"
                class="group flex min-h-[44px] flex-col gap-3 rounded-2xl border border-slate-200 bg-white p-5 transition hover:border-brand-300 hover:bg-brand-50/40 focus:outline-none focus-visible:ring-2 focus-visible:ring-brand-500">
                <span class="flex h-11 w-11 items-center justify-center rounded-xl bg-brand-50 text-brand-700">
                    <x-camaba.icon name="banknotes" />
                </span>
                <span>
                    <span class="block font-semibold text-slate-900">Pembayaran</span>
                    <span class="mt-0.5 block text-xs text-slate-500">Unggah bukti transfer</span>
                </span>
                <x-camaba.badge :tone="$statusPembayaran['tone']" class="mt-auto self-start">{{ $statusPembayaran['label'] }}</x-camaba.badge>
            </a>

            @if ($canPrintCard)
                <a href="{{ route('camaba.cetak-kartu') }}" target="_blank" rel="noopener"
                    class="group flex min-h-[44px] flex-col gap-3 rounded-2xl border border-slate-200 bg-white p-5 transition hover:border-brand-300 hover:bg-brand-50/40 focus:outline-none focus-visible:ring-2 focus-visible:ring-brand-500">
                    <span class="flex h-11 w-11 items-center justify-center rounded-xl bg-brand-50 text-brand-700">
                        <x-camaba.icon name="ticket" />
                    </span>
                    <span>
                        <span class="block font-semibold text-slate-900">Kartu ujian</span>
                        <span class="mt-0.5 block text-xs text-slate-500">Unduh dan cetak</span>
                    </span>
                    <x-camaba.badge tone="valid" class="mt-auto self-start">Siap</x-camaba.badge>
                </a>
            @else
                <div aria-disabled="true"
                    class="flex min-h-[44px] flex-col gap-3 rounded-2xl border border-dashed border-slate-200 bg-slate-50 p-5 text-slate-500">
                    <span class="flex h-11 w-11 items-center justify-center rounded-xl bg-slate-100">
                        <x-camaba.icon name="ticket" />
                    </span>
                    <span>
                        <span class="block font-semibold">Kartu ujian</span>
                        <span class="mt-0.5 block text-xs">Tersedia setelah pembayaran lunas dan jadwal ujian terbit.</span>
                    </span>
                    <x-camaba.icon name="lock-closed" size="sm" class="mt-auto" />
                </div>
            @endif

            @if ($canSeeResult)
                <a href="{{ route('camaba.pengumuman') }}"
                    class="group flex min-h-[44px] flex-col gap-3 rounded-2xl border border-slate-200 bg-white p-5 transition hover:border-brand-300 hover:bg-brand-50/40 focus:outline-none focus-visible:ring-2 focus-visible:ring-brand-500">
                    <span class="flex h-11 w-11 items-center justify-center rounded-xl bg-brand-50 text-brand-700">
                        <x-camaba.icon name="megaphone" />
                    </span>
                    <span>
                        <span class="block font-semibold text-slate-900">Pengumuman</span>
                        <span class="mt-0.5 block text-xs text-slate-500">Hasil seleksi</span>
                    </span>
                    <x-camaba.badge :tone="$pendaftar->status_pendaftaran === 'lulus' ? 'valid' : 'rejected'" class="mt-auto self-start">
                        {{ $pendaftar->status_pendaftaran === 'lulus' ? 'Lulus' : 'Tidak lulus' }}
                    </x-camaba.badge>
                </a>
            @else
                <div aria-disabled="true"
                    class="flex min-h-[44px] flex-col gap-3 rounded-2xl border border-dashed border-slate-200 bg-slate-50 p-5 text-slate-500">
                    <span class="flex h-11 w-11 items-center justify-center rounded-xl bg-slate-100">
                        <x-camaba.icon name="megaphone" />
                    </span>
                    <span>
                        <span class="block font-semibold">Pengumuman</span>
                        <span class="mt-0.5 block text-xs">Tersedia setelah hasil seleksi keluar.</span>
                    </span>
                    <x-camaba.icon name="lock-closed" size="sm" class="mt-auto" />
                </div>
            @endif
        </div>
    </section>

    {{-- Biodata ringkas --}}
    @if ($pendaftar && ! in_array($pendaftar->status_pendaftaran, ['lulus', 'gagal'], true))
        <section class="space-y-3">
            <h2 class="text-base font-semibold text-slate-900">Biodata saya</h2>

            <div class="grid gap-3 sm:grid-cols-2">
                <div class="rounded-2xl border border-slate-200 bg-white p-5">
                    <p class="text-xs font-medium uppercase tracking-wide text-slate-500">Nama lengkap</p>
                    <p class="mt-1 font-semibold text-slate-900">{{ $pendaftar->user->name }}</p>
                </div>

                <div class="rounded-2xl border border-slate-200 bg-white p-5">
                    <p class="text-xs font-medium uppercase tracking-wide text-slate-500">Nomor HP</p>
                    <p class="mt-1 font-semibold text-slate-900">{{ $pendaftar->nomor_hp ?: 'Belum diisi' }}</p>
                </div>
            </div>
        </section>
    @endif
</div>
