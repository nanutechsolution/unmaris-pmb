@extends('layouts.public')
@section('title', $announcement->title)

@section('content')
    <section class="relative overflow-hidden border-b border-blue-900/20 bg-gradient-to-br from-unmaris-blue via-royal-800 to-unmaris-blue text-white">
        <div class="pointer-events-none absolute -right-20 -top-24 h-72 w-72 rounded-full bg-unmaris-yellow/15 blur-3xl" aria-hidden="true"></div>
        <div class="public-container relative py-10 sm:py-14">
            <a href="{{ route('public.announcements') }}" class="inline-flex rounded text-xs font-semibold text-blue-100 hover:text-white focus:outline-none focus-visible:ring-2 focus-visible:ring-white">&larr; Semua pengumuman</a>
            <h1 class="mt-3 max-w-3xl text-3xl font-black leading-tight tracking-tight sm:text-4xl">{{ $announcement->title }}</h1>
            <p class="mt-2 text-sm text-blue-100">Dipublikasikan {{ $announcement->published_at?->translatedFormat('d F Y H:i') }}</p>
        </div>
    </section>

    <section class="public-container max-w-4xl py-10 sm:py-14">
        <article class="public-card p-6 text-sm leading-relaxed text-slate-700 sm:p-8">
            {!! nl2br(e($announcement->body)) !!}
        </article>

        <div class="mt-8 flex flex-col items-start justify-between gap-4 rounded-2xl bg-unmaris-blue p-6 text-white sm:flex-row sm:items-center sm:p-8">
            <div>
                <p class="text-lg font-bold">Ingin bergabung dengan UNMARIS?</p>
                <p class="mt-1 text-sm text-blue-100">Pendaftaran mahasiswa baru dilakukan sepenuhnya online.</p>
            </div>
            <a href="{{ route('register') }}" class="public-btn-primary shrink-0">Daftar Sekarang</a>
        </div>
    </section>
@endsection
