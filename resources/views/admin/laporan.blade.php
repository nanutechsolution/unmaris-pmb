<x-admin-layout>
    <x-slot name="header">Laporan Rekapitulasi</x-slot>

    <div class="adm-page max-w-4xl">
        <x-admin.page-header eyebrow="Laporan &amp; Ekspor" title="Cetak Laporan PDF"
            subtitle="Susun laporan rekapitulasi PMB berdasarkan program studi, status kelulusan, dan jalur masuk.">
            <x-slot:actions>
                <a href="{{ route('admin.export') }}" class="adm-btn-secondary">
                    <x-admin.icon name="download" class="h-4 w-4" />
                    Export Excel
                </a>
            </x-slot:actions>
        </x-admin.page-header>

        @php
            $prodiOptions = \App\Models\StudyProgram::query()->orderBy('name')->pluck('name');
        @endphp

        <x-admin.card>
            <form action="{{ route('admin.laporan.cetak') }}" method="GET" target="_blank" class="space-y-6">
                <div class="grid gap-5 sm:grid-cols-2">
                    <div>
                        <label class="adm-label" for="prodi">Program studi (pilihan 1)</label>
                        <select id="prodi" name="prodi" class="adm-select">
                            <option value="">Semua program studi</option>
                            @foreach ($prodiOptions as $prodi)
                                <option value="{{ $prodi }}">{{ $prodi }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div>
                        <label class="adm-label" for="status">Status kelulusan</label>
                        <select id="status" name="status" class="adm-select">
                            <option value="">Semua status</option>
                            <option value="lulus">Lulus seleksi</option>
                            <option value="gagal">Tidak lulus</option>
                            <option value="submit">Belum diverifikasi</option>
                            <option value="verifikasi">Terverifikasi</option>
                            <option value="draft">Draft</option>
                            <option value="perbaikan">Perlu perbaikan</option>
                        </select>
                    </div>

                    <div>
                        <label class="adm-label" for="jalur">Jalur masuk</label>
                        <select id="jalur" name="jalur" class="adm-select">
                            <option value="">Semua jalur</option>
                            <option value="reguler">Reguler</option>
                            <option value="pindahan">Pindahan</option>
                        </select>
                    </div>

                    <div class="flex items-end">
                        <div class="w-full rounded-lg border border-slate-200 bg-slate-50 px-4 py-3">
                            <p class="text-[11px] font-semibold uppercase tracking-wide text-slate-400">Cakupan data</p>
                            <p class="mt-0.5 text-sm font-medium text-slate-700">
                                {{ app(\App\Services\AcademicYearContext::class)->label() }}
                            </p>
                        </div>
                    </div>
                </div>

                <div class="flex flex-col-reverse items-stretch gap-2 border-t border-slate-100 pt-5 sm:flex-row sm:items-center sm:justify-end">
                    <button type="submit" class="adm-btn-primary">
                        <x-admin.icon name="printer" class="h-4 w-4" />
                        Cetak PDF
                    </button>
                </div>
            </form>
        </x-admin.card>

        <x-admin.alert type="info" title="Tips">
            Laporan mengikuti tahun akademik yang dipilih pada bilah atas. Untuk data seluruh periode,
            pilih <span class="font-semibold">Semua Tahun</span> pada pemilih tahun akademik.
        </x-admin.alert>
    </div>
</x-admin-layout>
