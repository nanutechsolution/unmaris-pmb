@extends('layouts.public')
@section('title', 'Pertanyaan Umum')

@section('content')
    <x-public.page-header title="Pertanyaan Umum"
        description="Jawaban singkat untuk pertanyaan yang sering diajukan calon mahasiswa." />

    <section class="public-container max-w-4xl py-12 sm:py-16">
        @if ($faqs->isEmpty())
            <div class="rounded-2xl border border-dashed border-slate-300 bg-white p-10 text-center text-sm text-slate-500">FAQ belum tersedia.</div>
        @else
            @php($totalFaqs = $faqs->flatten()->count())

            <div class="rounded-2xl border border-slate-200 bg-white p-4 shadow-sm sm:p-5">
                <label for="faq-search" class="text-xs font-semibold uppercase tracking-wide text-slate-500">Cari Jawaban</label>
                <div class="relative mt-1.5">
                    <span class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-3 text-slate-400" aria-hidden="true">
                        <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-5.197-5.197m0 0A7.5 7.5 0 105.196 5.196a7.5 7.5 0 0010.607 10.607z" /></svg>
                    </span>
                    <input id="faq-search" type="search" placeholder="Kata kunci, contoh: biaya, beasiswa, gelombang" autocomplete="off"
                           class="w-full rounded-xl border border-slate-300 py-2.5 pl-10 pr-3 text-sm text-slate-800 placeholder:text-slate-400 focus:border-unmaris-blue focus:outline-none focus-visible:ring-2 focus-visible:ring-unmaris-blue">
                </div>
                <div class="mt-3 flex flex-wrap items-center justify-between gap-3 border-t border-slate-100 pt-3">
                    <p id="faq-count" aria-live="polite" class="text-xs text-slate-500">Menampilkan <strong class="text-slate-800">{{ $totalFaqs }}</strong> dari {{ $totalFaqs }} pertanyaan</p>
                    <button type="button" data-faq-reset class="hidden text-xs font-semibold text-unmaris-blue hover:underline focus:outline-none focus-visible:ring-2 focus-visible:ring-unmaris-blue">Atur ulang pencarian</button>
                </div>
            </div>

            <div class="mt-6 space-y-3">
                @foreach ($faqs as $category => $items)
                    <div data-faq-group class="space-y-3">
                        <p class="pt-2 text-xs font-bold uppercase tracking-wide text-slate-500">{{ ucfirst($category) }}</p>
                        @foreach ($items as $faq)
                            <details data-faq-item data-search="{{ strtolower($faq->question.' '.$faq->answer) }}" class="group public-card p-5">
                                <summary class="cursor-pointer list-none rounded text-sm font-bold text-slate-900 marker:hidden focus:outline-none focus-visible:ring-2 focus-visible:ring-unmaris-blue focus-visible:ring-offset-2">
                                    <span class="flex items-center justify-between gap-4">
                                        {{ $faq->question }}
                                        <span class="text-slate-400 transition group-open:rotate-45" aria-hidden="true">+</span>
                                    </span>
                                </summary>
                                <p class="mt-3 text-sm leading-relaxed text-slate-600">{{ $faq->answer }}</p>
                            </details>
                        @endforeach
                    </div>
                @endforeach
            </div>

            <div id="faq-empty" class="mt-6 hidden rounded-2xl border border-dashed border-slate-300 bg-white p-10 text-center">
                <p class="text-sm font-semibold text-slate-700">Tidak ada jawaban yang cocok</p>
                <p class="mt-1 text-xs text-slate-500">Coba kata kunci lain, atau hubungi panitia melalui halaman kontak.</p>
                <button type="button" data-faq-reset class="mt-4 inline-flex min-h-[40px] items-center rounded-xl bg-unmaris-blue px-4 text-sm font-semibold text-white transition hover:bg-royal-800 focus:outline-none focus-visible:ring-2 focus-visible:ring-unmaris-blue">Atur ulang pencarian</button>
            </div>

            @push('scripts')
                <script>
                    (function () {
                        var search = document.getElementById('faq-search');
                        if (!search) return;
                        var items = Array.prototype.slice.call(document.querySelectorAll('[data-faq-item]'));
                        var groups = Array.prototype.slice.call(document.querySelectorAll('[data-faq-group]'));
                        var count = document.getElementById('faq-count');
                        var empty = document.getElementById('faq-empty');
                        var resets = document.querySelectorAll('[data-faq-reset]');
                        function apply() {
                            var q = search.value.trim().toLowerCase();
                            var visible = 0;
                            items.forEach(function (item) {
                                var ok = !q || item.dataset.search.indexOf(q) !== -1;
                                item.classList.toggle('hidden', !ok);
                                if (ok) {
                                    visible++;
                                    if (q) item.open = true;
                                }
                            });
                            groups.forEach(function (group) {
                                var any = Array.prototype.some.call(group.querySelectorAll('[data-faq-item]'), function (i) { return !i.classList.contains('hidden'); });
                                group.classList.toggle('hidden', !any);
                            });
                            if (count) count.innerHTML = 'Menampilkan <strong class="text-slate-800">' + visible + '</strong> dari ' + items.length + ' pertanyaan';
                            if (empty) empty.classList.toggle('hidden', visible !== 0);
                            resets.forEach(function (b) { b.classList.toggle('hidden', !q); });
                        }
                        search.addEventListener('input', apply);
                        resets.forEach(function (b) {
                            b.addEventListener('click', function () {
                                search.value = '';
                                items.forEach(function (i) { i.open = false; });
                                apply();
                                search.focus();
                            });
                        });
                        apply();
                    })();
                </script>
            @endpush
        @endif

        <div class="mt-10 rounded-2xl bg-unmaris-blue p-6 text-white sm:p-8">
            <p class="text-lg font-bold">Pertanyaan Anda belum terjawab?</p>
            <p class="mt-1 text-sm text-blue-100">Hubungi panitia PMB melalui halaman kontak atau WhatsApp resmi.</p>
            <a href="{{ route('public.contact') }}" class="mt-4 public-btn-primary">Lihat Kontak</a>
        </div>
    </section>
@endsection
