@extends('layouts.public')
@section('title', 'Pertanyaan Umum')

@section('content')
    <x-public.page-header title="Pertanyaan Umum"
        description="Jawaban singkat untuk pertanyaan yang sering diajukan calon mahasiswa." />

    <section class="public-container max-w-4xl py-12 sm:py-16">
        <div class="space-y-3">
            @forelse ($faqs as $category => $items)
                <p class="pt-2 text-xs font-bold uppercase tracking-wide text-slate-500">{{ ucfirst($category) }}</p>
                @foreach ($items as $faq)
                    <details class="group public-card p-5">
                        <summary class="cursor-pointer list-none rounded text-sm font-bold text-slate-900 marker:hidden focus:outline-none focus-visible:ring-2 focus-visible:ring-unmaris-blue focus-visible:ring-offset-2">
                            <span class="flex items-center justify-between gap-4">
                                {{ $faq->question }}
                                <span class="text-slate-400 transition group-open:rotate-45" aria-hidden="true">+</span>
                            </span>
                        </summary>
                        <p class="mt-3 text-sm leading-relaxed text-slate-600">{{ $faq->answer }}</p>
                    </details>
                @endforeach
            @empty
                <div class="rounded-2xl border border-dashed border-slate-300 bg-white p-10 text-center text-sm text-slate-500">FAQ belum tersedia.</div>
            @endforelse
        </div>

        <div class="mt-10 rounded-2xl bg-unmaris-blue p-6 text-white sm:p-8">
            <p class="text-lg font-bold">Pertanyaan Anda belum terjawab?</p>
            <p class="mt-1 text-sm text-blue-100">Hubungi panitia PMB melalui halaman kontak atau WhatsApp resmi.</p>
            <a href="{{ route('public.contact') }}" class="mt-4 public-btn-primary">Lihat Kontak</a>
        </div>
    </section>
@endsection
