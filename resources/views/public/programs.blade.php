@extends('layouts.public')
@section('title', 'Program Studi')

@section('content')
    <x-public.page-header title="Program Studi"
        description="Program studi yang dibuka pada penerimaan mahasiswa baru. Data dikelola langsung oleh panitia PMB." />

    <section class="public-container py-12 sm:py-16">
        @if ($programs->isEmpty())
            <div class="rounded-2xl border border-dashed border-slate-300 bg-white p-10 text-center">
                <p class="text-sm font-semibold text-slate-700">Belum ada program studi aktif.</p>
                <p class="mt-1 text-xs text-slate-500">Silakan hubungi panitia PMB.</p>
            </div>
        @else
            @php
                $facultyOrder = ['Fakultas Teknik', 'Fakultas Kesehatan', 'Fakultas Keguruan', 'Fakultas Ekonomi'];
                $groupedPrograms = $programs->groupBy(fn ($program) => $program->faculty ?: 'Program Studi Lainnya');
                $orderedFaculties = collect($facultyOrder)
                    ->filter(fn ($faculty) => $groupedPrograms->has($faculty))
                    ->concat($groupedPrograms->keys()->diff($facultyOrder));
            @endphp

            <div class="rounded-2xl border border-slate-200 bg-white p-4 shadow-sm sm:p-5">
                <div class="flex flex-col gap-4 lg:flex-row lg:items-end lg:justify-between">
                    <div class="w-full max-w-md">
                        <label for="program-search" class="text-xs font-semibold uppercase tracking-wide text-slate-500">Cari Program Studi</label>
                        <div class="relative mt-1.5">
                            <span class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-3 text-slate-400" aria-hidden="true">
                                <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-5.197-5.197m0 0A7.5 7.5 0 105.196 5.196a7.5 7.5 0 0010.607 10.607z" /></svg>
                            </span>
                            <input id="program-search" type="search" placeholder="Nama program, contoh: Teknik" autocomplete="off"
                                   class="w-full rounded-xl border border-slate-300 py-2.5 pl-10 pr-3 text-sm text-slate-800 placeholder:text-slate-400 focus:border-unmaris-blue focus:outline-none focus-visible:ring-2 focus-visible:ring-unmaris-blue">
                        </div>
                    </div>
                    <div>
                        <p class="text-xs font-semibold uppercase tracking-wide text-slate-500">Jenjang</p>
                        <div role="toolbar" aria-label="Saring berdasarkan jenjang" class="mt-1.5 flex flex-wrap gap-2">
                            <button type="button" data-degree-filter="" aria-pressed="true" tabindex="0"
                                    class="min-h-[40px] rounded-full border border-unmaris-blue bg-unmaris-blue px-4 text-sm font-semibold text-white transition hover:opacity-90 focus:outline-none focus-visible:ring-2 focus-visible:ring-unmaris-blue">Semua</button>
                            <button type="button" data-degree-filter="D3" aria-pressed="false" tabindex="-1"
                                    class="min-h-[40px] rounded-full border border-slate-300 bg-white px-4 text-sm font-semibold text-slate-700 transition hover:border-royal-300 hover:bg-royal-50 focus:outline-none focus-visible:ring-2 focus-visible:ring-unmaris-blue">D3</button>
                            <button type="button" data-degree-filter="S1" aria-pressed="false" tabindex="-1"
                                    class="min-h-[40px] rounded-full border border-slate-300 bg-white px-4 text-sm font-semibold text-slate-700 transition hover:border-royal-300 hover:bg-royal-50 focus:outline-none focus-visible:ring-2 focus-visible:ring-unmaris-blue">S1</button>
                        </div>
                    </div>
                </div>
                <div class="mt-4 flex flex-wrap items-center justify-between gap-3 border-t border-slate-100 pt-3">
                    <p id="program-count" aria-live="polite" class="text-xs text-slate-500">Menampilkan <strong class="text-slate-800">{{ $programs->count() }}</strong> dari {{ $programs->count() }} program studi</p>
                    <button type="button" data-program-reset class="hidden text-xs font-semibold text-unmaris-blue hover:underline focus:outline-none focus-visible:ring-2 focus-visible:ring-unmaris-blue">Atur ulang saringan</button>
                </div>
            </div>

            <nav aria-label="Loncat ke fakultas" class="mt-4 flex flex-wrap gap-2">
                @foreach ($orderedFaculties as $faculty)
                    <a href="#{{ \Illuminate\Support\Str::slug($faculty) }}"
                       class="inline-flex min-h-[36px] items-center rounded-full bg-slate-100 px-3.5 text-xs font-semibold text-slate-700 transition hover:bg-royal-100 hover:text-royal-900 focus:outline-none focus-visible:ring-2 focus-visible:ring-unmaris-blue">
                        {{ $faculty }} <span class="ml-1.5 text-slate-400">{{ $groupedPrograms[$faculty]->count() }}</span>
                    </a>
                @endforeach
            </nav>

            @foreach ($orderedFaculties as $faculty)
                <div data-faculty-group id="{{ \Illuminate\Support\Str::slug($faculty) }}" aria-labelledby="heading-{{ \Illuminate\Support\Str::slug($faculty) }}"
                     class="scroll-mt-28 {{ $loop->first ? 'mt-8' : 'mt-10' }}">
                    <h2 id="heading-{{ \Illuminate\Support\Str::slug($faculty) }}" class="text-lg font-bold text-slate-900">
                        {{ $faculty }}
                        <span class="ml-1 text-sm font-normal text-slate-500">&middot; {{ $groupedPrograms[$faculty]->count() }} program studi</span>
                    </h2>
                    <div class="mt-4 grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
                        @foreach ($groupedPrograms[$faculty] as $program)
                            <article data-program-card data-degree="{{ $program->degree }}"
                                     data-search="{{ strtolower($program->name.' '.$program->faculty.' '.$program->degree.' '.($program->description ?? '')) }}"
                                     class="public-card flex flex-col p-5">
                                <div class="flex flex-wrap items-center gap-2">
                                    <span class="rounded-full bg-royal-50 px-2.5 py-1 text-[11px] font-bold text-royal-800">{{ $program->degree }}</span>
                                    @if ($program->accreditation)
                                        <span class="inline-flex items-center gap-1 rounded-full bg-emerald-50 px-2.5 py-1 text-[11px] font-bold text-emerald-700">
                                            <svg class="h-3.5 w-3.5" fill="none" viewBox="0 0 24 24" stroke-width="2.2" stroke="currentColor" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M4.5 12.75l6 6 9-13.5" /></svg>
                                            Terakreditasi {{ $program->accreditation }}
                                        </span>
                                    @endif
                                </div>
                                <h3 class="mt-3 text-base font-bold text-slate-900">{{ $program->name }}</h3>
                                @if ($program->description)
                                    <p class="mt-2 flex-1 text-sm leading-relaxed text-slate-600">{{ $program->description }}</p>
                                @else
                                    <p class="flex-1"></p>
                                @endif
                                <div class="mt-auto pt-5">
                                    <dl class="space-y-1.5 border-t border-slate-100 pt-4 text-xs">
                                        <div class="flex items-baseline justify-between gap-3">
                                            <dt class="text-slate-500">Biaya Pendidikan</dt>
                                            <dd class="text-right text-sm font-bold text-slate-900">@if ($program->tuition_fee)Rp {{ number_format((float) $program->tuition_fee, 0, ',', '.') }}@else<span class="font-medium text-slate-500">Hubungi panitia</span>@endif</dd>
                                        </div>
                                        @if ($program->quota)
                                            <div class="flex justify-between gap-3"><dt class="text-slate-500">Kuota</dt><dd class="text-right font-medium text-slate-700">{{ $program->quota }} mahasiswa</dd></div>
                                        @endif
                                    </dl>
                                    <a href="{{ route('register') }}" class="public-btn-primary mt-4 w-full justify-center">Daftar {{ $program->name }} <span aria-hidden="true">&rarr;</span></a>
                                </div>
                            </article>
                        @endforeach
                    </div>
                </div>
            @endforeach

            <div id="program-empty" class="mt-8 hidden rounded-2xl border border-dashed border-slate-300 bg-white p-10 text-center">
                <p class="text-sm font-semibold text-slate-700">Tidak ada program yang cocok</p>
                <p class="mt-1 text-xs text-slate-500">Coba kata kunci lain atau atur ulang saringan.</p>
                <button type="button" data-program-reset class="mt-4 inline-flex min-h-[40px] items-center rounded-xl bg-unmaris-blue px-4 text-sm font-semibold text-white transition hover:bg-royal-800 focus:outline-none focus-visible:ring-2 focus-visible:ring-unmaris-blue">Atur ulang saringan</button>
            </div>

            @push('scripts')
                <script>
                    (function () {
                        var search = document.getElementById('program-search');
                        if (!search) return;
                        var chips = Array.prototype.slice.call(document.querySelectorAll('[data-degree-filter]'));
                        var cards = Array.prototype.slice.call(document.querySelectorAll('[data-program-card]'));
                        var groups = Array.prototype.slice.call(document.querySelectorAll('[data-faculty-group]'));
                        var count = document.getElementById('program-count');
                        var empty = document.getElementById('program-empty');
                        var resets = document.querySelectorAll('[data-program-reset]');
                        var activeDegree = '';
                        var onClasses = ['border-unmaris-blue', 'bg-unmaris-blue', 'text-white'];
                        var offClasses = ['border-slate-300', 'bg-white', 'text-slate-700'];
                        function setChip(chip, on) {
                            chip.setAttribute('aria-pressed', on ? 'true' : 'false');
                            chip.classList.remove.apply(chip.classList, on ? offClasses : onClasses);
                            chip.classList.add.apply(chip.classList, on ? onClasses : offClasses);
                        }
                        function apply() {
                            var q = search.value.trim().toLowerCase();
                            var visible = 0;
                            cards.forEach(function (card) {
                                var ok = (!activeDegree || card.dataset.degree === activeDegree) && (!q || card.dataset.search.indexOf(q) !== -1);
                                card.classList.toggle('hidden', !ok);
                                if (ok) visible++;
                            });
                            groups.forEach(function (group) {
                                var any = Array.prototype.some.call(group.querySelectorAll('[data-program-card]'), function (c) { return !c.classList.contains('hidden'); });
                                group.classList.toggle('hidden', !any);
                            });
                            if (count) count.innerHTML = 'Menampilkan <strong class="text-slate-800">' + visible + '</strong> dari ' + cards.length + ' program studi';
                            if (empty) empty.classList.toggle('hidden', visible !== 0);
                            var filtered = q !== '' || activeDegree !== '';
                            resets.forEach(function (b) { b.classList.toggle('hidden', !filtered); });
                        }
                        chips.forEach(function (chip, i) {
                            chip.addEventListener('click', function () {
                                activeDegree = chip.dataset.degreeFilter;
                                chips.forEach(function (c) { setChip(c, c === chip); });
                                apply();
                            });
                            chip.addEventListener('keydown', function (e) {
                                var idx = null;
                                if (e.key === 'ArrowRight') idx = (i + 1) % chips.length;
                                else if (e.key === 'ArrowLeft') idx = (i - 1 + chips.length) % chips.length;
                                else if (e.key === 'Home') idx = 0;
                                else if (e.key === 'End') idx = chips.length - 1;
                                if (idx !== null) {
                                    e.preventDefault();
                                    chips.forEach(function (c, j) { c.tabIndex = j === idx ? 0 : -1; });
                                    chips[idx].focus();
                                }
                            });
                        });
                        search.addEventListener('input', apply);
                        resets.forEach(function (b) {
                            b.addEventListener('click', function () {
                                search.value = '';
                                activeDegree = '';
                                chips.forEach(function (c) { setChip(c, c.dataset.degreeFilter === ''); });
                                apply();
                            });
                        });
                        apply();
                    })();
                </script>
            @endpush
        @endif

        <div class="mt-8 rounded-2xl border border-royal-100 bg-royal-50 p-5 text-sm text-royal-900">
            <p class="font-semibold">Informasi akreditasi</p>
            <p class="mt-1 text-royal-800">Akreditasi yang tercantum mengikuti data resmi panitia PMB. Hubungi panitia untuk informasi terbaru mengenai akreditasi setiap program studi.</p>
        </div>

        <div class="mt-10 flex flex-col items-start justify-between gap-4 rounded-2xl bg-unmaris-blue p-6 text-white sm:flex-row sm:items-center sm:p-8">
            <div>
                <p class="text-lg font-bold">Sudah menemukan program studi pilihan Anda?</p>
                <p class="mt-1 text-sm text-blue-100">Buat akun dan mulai pendaftaran secara online.</p>
            </div>
            <a href="{{ route('register') }}" class="public-btn-primary shrink-0">Daftar Sekarang</a>
        </div>
    </section>
@endsection
