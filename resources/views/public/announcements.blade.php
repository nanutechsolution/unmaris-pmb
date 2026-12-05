@extends('layouts.public')
@section('title', 'Pengumuman')

@section('content')
    <x-public.page-header title="Pengumuman"
        :description="'Informasi resmi seputar penerimaan mahasiswa baru'.($period?->academicYear?->name ? ' '.$period->academicYear->name : '').'.'" />

    <section class="public-container max-w-5xl py-12 sm:py-16">
        @if ($announcements->isEmpty())
            <div class="rounded-2xl border border-dashed border-slate-300 bg-white p-10 text-center text-sm text-slate-500">
                Belum ada pengumuman yang dipublikasikan.
            </div>
        @else
            <div class="grid gap-4 sm:grid-cols-2">
                @foreach ($announcements as $announcement)
                    <a href="{{ route('public.announcement', $announcement->slug) }}"
                       class="group flex flex-col rounded-2xl border border-slate-200 bg-white p-5 shadow-sm transition hover:border-royal-200 hover:shadow-md focus:outline-none focus-visible:ring-2 focus-visible:ring-unmaris-blue focus-visible:ring-offset-2">
                        <p class="text-xs font-medium text-slate-500">{{ $announcement->published_at?->translatedFormat('d M Y') }}</p>
                        <h2 class="mt-2 text-base font-bold text-slate-900 group-hover:text-unmaris-blue">{{ $announcement->title }}</h2>
                        <p class="mt-2 line-clamp-3 flex-1 text-sm leading-relaxed text-slate-600">{{ \Illuminate\Support\Str::limit(strip_tags($announcement->body), 160) }}</p>
                        <span class="mt-4 text-xs font-semibold text-unmaris-blue">Baca selengkapnya &rarr;</span>
                    </a>
                @endforeach
            </div>

            <div class="mt-8">{{ $announcements->links() }}</div>
        @endif
    </section>
@endsection
