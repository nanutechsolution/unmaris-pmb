@extends('layouts.public')
@section('title', 'Pertanyaan Umum')

@section('content')
    <div class="border-b border-slate-200 bg-white">
        <div class="mx-auto w-full max-w-7xl px-4 py-10 sm:px-6 lg:px-8">
            <p class="text-xs font-bold uppercase tracking-[0.14em] text-unmaris-blue">PMB UNMARIS</p>
            <h1 class="mt-1 text-3xl font-bold tracking-tight text-slate-900">Pertanyaan Umum</h1>
            <p class="mt-2 max-w-2xl text-sm text-slate-600">Jawaban singkat untuk pertanyaan yang sering diajukan calon mahasiswa.</p>
        </div>
    </div>

    <div class="mx-auto w-full max-w-4xl px-4 py-10 sm:px-6 lg:px-8">
        <div class="space-y-3">
            @forelse ($faqs as $category => $items)
                <p class="pt-2 text-xs font-bold uppercase tracking-wide text-slate-400">{{ ucfirst($category) }}</p>
                @foreach ($items as $faq)
                    <details class="group rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
                        <summary class="cursor-pointer list-none text-sm font-bold text-slate-900 marker:hidden">
                            <span class="flex items-center justify-between gap-4">
                                {{ $faq->question }}
                                <span class="text-slate-400 transition group-open:rotate-45">+</span>
                            </span>
                        </summary>
                        <p class="mt-3 text-sm leading-relaxed text-slate-600">{{ $faq->answer }}</p>
                    </details>
                @endforeach
            @empty
                <div class="rounded-xl border border-dashed border-slate-300 bg-white p-10 text-center text-sm text-slate-500">FAQ belum tersedia.</div>
            @endforelse
        </div>

        <div class="mt-8 rounded-xl bg-unmaris-blue p-6 text-white">
            <p class="font-bold">Pertanyaan Anda belum terjawab?</p>
            <p class="mt-1 text-sm text-blue-100">Hubungi panitia PMB melalui halaman kontak.</p>
            <a href="{{ route('public.contact') }}" class="mt-4 inline-flex rounded-lg bg-unmaris-yellow px-5 py-2.5 text-sm font-bold text-unmaris-blue hover:bg-yellow-400">Lihat Kontak</a>
        </div>
    </div>
@endsection
