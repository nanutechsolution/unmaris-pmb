<div class="adm-page">
    <x-admin.page-header eyebrow="Ringkasan Operasional" title="Dashboard PMB"
        subtitle="Pantau pendaftaran, verifikasi, seleksi, dan pembayaran dalam satu tampilan.">
        <x-slot:actions>
            <a href="{{ route('admin.pendaftar.create') }}" class="adm-btn-secondary">
                <x-admin.icon name="user-plus" class="h-4 w-4" />
                Tambah Pendaftar
            </a>
            <a href="{{ route('admin.export') }}" class="adm-btn-primary">
                <x-admin.icon name="download" class="h-4 w-4" />
                Export Excel
            </a>
        </x-slot:actions>
    </x-admin.page-header>

    {{-- Konteks data aktif --}}
    <div class="flex flex-wrap items-center gap-x-4 gap-y-2 text-xs text-slate-500">
        <span class="inline-flex items-center gap-1.5">
            <x-admin.icon name="calendar" class="h-4 w-4 text-slate-400" />
            {{ $contextLabel }}
        </span>
        @if ($gelombangAktif)
            <span class="inline-flex items-center gap-1.5">
                <span class="h-1.5 w-1.5 rounded-full bg-emerald-500"></span>
                Gelombang aktif: <span class="font-semibold text-slate-700">{{ $gelombangAktif->nama_gelombang }}</span>
            </span>
        @else
            <span class="inline-flex items-center gap-1.5">
                <span class="h-1.5 w-1.5 rounded-full bg-slate-300"></span>
                Tidak ada gelombang yang sedang dibuka
            </span>
        @endif
        <span class="inline-flex items-center gap-1.5">
            <x-admin.icon name="building" class="h-4 w-4 text-slate-400" />
            {{ $totalProdi }} program studi
        </span>
    </div>

    @if ($totalProdi === 0)
        <x-admin.alert type="warning" title="Data program studi masih kosong">
            Formulir pendaftaran belum dapat digunakan. Sinkronkan data program studi dari SIAKAD terlebih dahulu.
            <a href="{{ route('admin.settings') }}" class="adm-link ml-1">Buka pengaturan</a>
        </x-admin.alert>
    @endif

    {{-- KPI --}}
    <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
        <x-admin.stat label="Total Pendaftar" :value="number_format($totalPendaftar, 0, ',', '.')" icon="users"
            tone="blue" hint="Seluruh calon mahasiswa pada periode ini" :href="route('admin.pendaftar.index')" />

        <x-admin.stat label="Perlu Verifikasi" :value="number_format($menungguVerifikasi, 0, ',', '.')" icon="clipboard"
            tone="yellow" hint="Berkas berstatus submit" :href="route('admin.pendaftar.index')" />

        <x-admin.stat label="Lulus Seleksi" :value="number_format($sudahLulus, 0, ',', '.')" icon="academic-cap"
            tone="green" hint="Calon mahasiswa yang dinyatakan lulus"
            :href="in_array(auth()->user()?->role, ['admin', 'akademik'], true) ? route('admin.seleksi.index') : null" />

        <x-admin.stat label="Menunggu Pembayaran" :value="number_format($menungguPembayaran, 0, ',', '.')" icon="banknotes"
            tone="red" hint="Bukti bayar menunggu diverifikasi"
            :href="in_array(auth()->user()?->role, ['admin', 'keuangan'], true) ? route('admin.payment-report') : null" />
    </div>

    {{-- Work queue: pusat kendali operasional --}}
    @if (!empty($workQueue))
        <x-admin.card title="Antrean Pekerjaan"
            subtitle="Tugas yang membutuhkan tindakan Anda. Angka diambil langsung dari data periode aktif."
            :padding="false">
            <div class="grid gap-px bg-slate-100 sm:grid-cols-2 xl:grid-cols-4">
                @foreach ($workQueue as $task)
                    @php
                        $toneMap = [
                            'blue' => ['icon' => 'bg-blue-50 text-unmaris-blue', 'count' => 'bg-blue-100 text-blue-700'],
                            'amber' => ['icon' => 'bg-amber-50 text-amber-700', 'count' => 'bg-amber-100 text-amber-800'],
                            'orange' => ['icon' => 'bg-orange-50 text-orange-700', 'count' => 'bg-orange-100 text-orange-800'],
                            'red' => ['icon' => 'bg-red-50 text-red-700', 'count' => 'bg-red-100 text-red-700'],
                            'violet' => ['icon' => 'bg-violet-50 text-violet-700', 'count' => 'bg-violet-100 text-violet-700'],
                            'slate' => ['icon' => 'bg-slate-100 text-slate-600', 'count' => 'bg-slate-200 text-slate-700'],
                        ];
                        $t = $toneMap[$task['tone']] ?? $toneMap['slate'];
                    @endphp
                    <a href="{{ $task['href'] }}"
                        class="group flex items-start gap-3 bg-white p-4 transition hover:bg-slate-50 {{ $task['count'] === 0 ? 'opacity-60' : '' }}">
                        <span class="inline-flex h-9 w-9 shrink-0 items-center justify-center rounded-lg {{ $t['icon'] }}">
                            <x-admin.icon :name="$task['icon']" class="h-4 w-4" />
                        </span>
                        <span class="min-w-0 flex-1">
                            <span class="flex items-start justify-between gap-2">
                                <span class="text-sm font-semibold leading-snug text-slate-800 group-hover:text-unmaris-blue">
                                    {{ $task['label'] }}
                                </span>
                                <span class="shrink-0 rounded-full px-2 py-0.5 text-xs font-bold tabular-nums {{ $t['count'] }}">
                                    {{ number_format($task['count'], 0, ',', '.') }}
                                </span>
                            </span>
                            <span class="mt-0.5 block text-xs leading-relaxed text-slate-500">{{ $task['description'] }}</span>
                        </span>
                    </a>
                @endforeach
            </div>
        </x-admin.card>
    @endif

    <div class="grid gap-6 xl:grid-cols-3">
        {{-- Pipeline status --}}
        <x-admin.card class="xl:col-span-2" title="Pipeline Pendaftaran"
            subtitle="Distribusi status pendaftaran pada tahun akademik terpilih.">
            <div class="space-y-4">
                @php
                    $statusMeta = [
                        'draft' => ['label' => 'Draft', 'tone' => 'bg-slate-400'],
                        'submit' => ['label' => 'Submit / Baru', 'tone' => 'bg-blue-500'],
                        'verifikasi' => ['label' => 'Terverifikasi', 'tone' => 'bg-amber-500'],
                        'lulus' => ['label' => 'Lulus', 'tone' => 'bg-emerald-500'],
                        'gagal' => ['label' => 'Tidak Lulus', 'tone' => 'bg-red-500'],
                        'perbaikan' => ['label' => 'Perlu Perbaikan', 'tone' => 'bg-orange-500'],
                    ];
                @endphp

                @foreach ($statusMeta as $status => $meta)
                    @php
                        $count = $pipeline[$status] ?? 0;
                        $percent = $totalPendaftar > 0 ? round(($count / $totalPendaftar) * 100, 1) : 0;
                    @endphp
                    <div>
                        <div class="mb-1.5 flex items-center justify-between gap-3 text-sm">
                            <span class="flex items-center gap-2 font-medium text-slate-700">
                                <span class="h-2 w-2 rounded-full {{ $meta['tone'] }}"></span>
                                {{ $meta['label'] }}
                            </span>
                            <span class="tabular-nums text-slate-500">
                                <span class="font-semibold text-slate-900">{{ number_format($count, 0, ',', '.') }}</span>
                                <span class="text-xs">({{ $percent }}%)</span>
                            </span>
                        </div>
                        <div class="adm-progress">
                            <div class="adm-progress-bar {{ $meta['tone'] }}" style="width: {{ $percent }}%"></div>
                        </div>
                    </div>
                @endforeach
            </div>
        </x-admin.card>

        {{-- Peminat prodi --}}
        <x-admin.card title="Peminat Program Studi" subtitle="Enam pilihan pertama terbanyak.">
            @if ($statsProdi->isEmpty())
                <x-admin.empty-state icon="building" title="Belum ada data peminat"
                    description="Data akan muncul setelah calon mahasiswa mengirim formulir." />
            @else
                <div class="space-y-4">
                    @foreach ($statsProdi as $stat)
                        @php
                            $percent = $prodiTeratas > 0 ? round(($stat->total / $prodiTeratas) * 100) : 0;
                        @endphp
                        <div>
                            <div class="mb-1.5 flex items-start justify-between gap-3">
                                <span class="text-sm font-medium leading-snug text-slate-700">{{ $stat->pilihan_prodi_1 }}</span>
                                <span class="shrink-0 text-sm font-semibold tabular-nums text-slate-900">{{ $stat->total }}</span>
                            </div>
                            <div class="adm-progress">
                                <div class="adm-progress-bar" style="width: {{ $percent }}%"></div>
                            </div>
                        </div>
                    @endforeach
                </div>
            @endif
        </x-admin.card>
    </div>

    <div class="grid gap-6 xl:grid-cols-3">
        {{-- Pendaftar terbaru --}}
        <x-admin.card class="xl:col-span-2" title="Pendaftar Terbaru" subtitle="Delapan pendaftaran terakhir."
            :padding="false">
            <x-slot:actions>
                <a href="{{ route('admin.pendaftar.index') }}" class="adm-btn-ghost adm-btn-sm">
                    Lihat semua
                    <x-admin.icon name="arrow-right" class="h-3.5 w-3.5" />
                </a>
            </x-slot:actions>

            @if ($terbaru->isEmpty())
                <x-admin.empty-state icon="users" title="Belum ada pendaftar"
                    description="Pendaftaran baru akan tampil di sini." />
            @else
                <div class="overflow-x-auto">
                    <table class="adm-table">
                        <thead class="adm-thead">
                            <tr>
                                <th class="adm-th">Calon Mahasiswa</th>
                                <th class="adm-th hidden sm:table-cell">Program Studi</th>
                                <th class="adm-th">Status</th>
                                <th class="adm-th text-right">Masuk</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100 bg-white">
                            @foreach ($terbaru as $p)
                                <tr class="adm-tr">
                                    <td class="adm-td">
                                        <a href="{{ route('admin.pendaftar.show', $p->id) }}"
                                            class="flex items-center gap-3">
                                            <x-admin.avatar :name="$p->user->name ?? '?'" size="sm" />
                                            <span class="min-w-0">
                                                <span class="block truncate font-semibold text-slate-900">{{ $p->user->name ?? '-' }}</span>
                                                <span class="block truncate text-xs text-slate-500">{{ $p->user->email ?? '-' }}</span>
                                            </span>
                                        </a>
                                    </td>
                                    <td class="adm-td hidden sm:table-cell">
                                        <span class="block max-w-[220px] truncate text-slate-600">{{ $p->pilihan_prodi_1 ?? '-' }}</span>
                                        <span class="block text-xs text-slate-400">{{ $p->gelombang->nama_gelombang ?? 'Tanpa gelombang' }}</span>
                                    </td>
                                    <td class="adm-td">
                                        <x-admin.status type="pendaftaran" :value="$p->status_pendaftaran" />
                                    </td>
                                    <td class="adm-td text-right text-xs text-slate-500">
                                        {{ $p->created_at?->diffForHumans(null, true) }}
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </x-admin.card>

        {{-- Ringkasan operasional --}}
        <x-admin.card title="Ringkasan Operasional" subtitle="Kondisi pembayaran dan integrasi SIAKAD.">
            <dl class="space-y-3">
                <div class="flex items-center justify-between gap-3">
                    <dt class="flex items-center gap-2 text-sm text-slate-600">
                        <span class="h-2 w-2 rounded-full bg-emerald-500"></span> Pembayaran lunas
                    </dt>
                    <dd class="text-sm font-semibold tabular-nums text-slate-900">{{ number_format($lunas, 0, ',', '.') }}</dd>
                </div>
                <div class="flex items-center justify-between gap-3">
                    <dt class="flex items-center gap-2 text-sm text-slate-600">
                        <span class="h-2 w-2 rounded-full bg-amber-500"></span> Menunggu verifikasi
                    </dt>
                    <dd class="text-sm font-semibold tabular-nums text-slate-900">{{ number_format($menungguPembayaran, 0, ',', '.') }}</dd>
                </div>
                <div class="flex items-center justify-between gap-3">
                    <dt class="flex items-center gap-2 text-sm text-slate-600">
                        <span class="h-2 w-2 rounded-full bg-slate-300"></span> Belum membayar
                    </dt>
                    <dd class="text-sm font-semibold tabular-nums text-slate-900">{{ number_format($belumBayar, 0, ',', '.') }}</dd>
                </div>
                <div class="flex items-center justify-between gap-3 border-t border-slate-100 pt-3">
                    <dt class="flex items-center gap-2 text-sm text-slate-600">
                        <span class="h-2 w-2 rounded-full bg-blue-500"></span> Tersinkron SIAKAD
                    </dt>
                    <dd class="text-sm font-semibold tabular-nums text-slate-900">{{ number_format($tersinkron, 0, ',', '.') }}</dd>
                </div>
            </dl>

            <div class="mt-5 border-t border-slate-100 pt-5">
                <p class="adm-eyebrow mb-3">Tren 7 hari terakhir</p>
                <div class="flex h-24 items-end gap-1.5" role="img" aria-label="Grafik pendaftaran tujuh hari terakhir">
                    @foreach ($tren as $day)
                        @php $height = max(4, round(($day['total'] / $trenMax) * 100)); @endphp
                        <div class="group flex flex-1 flex-col items-center justify-end gap-1">
                            <span class="text-[10px] font-semibold text-slate-500">{{ $day['total'] }}</span>
                            <div class="w-full rounded-t bg-unmaris-blue/80 transition group-hover:bg-unmaris-blue"
                                style="height: {{ $height }}%" title="{{ $day['date'] }}: {{ $day['total'] }} pendaftar"></div>
                            <span class="text-[9px] uppercase tracking-wide text-slate-400">{{ $day['label'] }}</span>
                        </div>
                    @endforeach
                </div>
            </div>

            @if ($jalurStats->isNotEmpty())
                <div class="mt-5 border-t border-slate-100 pt-4">
                    <p class="adm-eyebrow mb-2">Jalur pendaftaran</p>
                    <div class="flex flex-wrap gap-1.5">
                        @foreach ($jalurStats as $jalur)
                            <span class="adm-chip">
                                {{ ucfirst($jalur->jalur_pendaftaran ?: 'Lainnya') }}
                                <span class="font-semibold text-slate-900">{{ $jalur->total }}</span>
                            </span>
                        @endforeach
                    </div>
                </div>
            @endif
        </x-admin.card>
    </div>
</div>
