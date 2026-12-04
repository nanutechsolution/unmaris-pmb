@extends('layouts.public')
@section('title', 'Jadwal Penerimaan')

@section('content')
    <div class="border-b border-slate-200 bg-white">
        <div class="mx-auto w-full max-w-7xl px-4 py-10 sm:px-6 lg:px-8">
            <p class="text-xs font-bold uppercase tracking-[0.14em] text-unmaris-blue">PMB UNMARIS</p>
            <h1 class="mt-1 text-3xl font-bold tracking-tight text-slate-900">Jadwal Penerimaan</h1>
            <p class="mt-2 max-w-2xl text-sm text-slate-600">{{ $period?->name ?? 'Belum ada periode aktif' }}</p>
        </div>
    </div>

    <div class="mx-auto w-full max-w-4xl px-4 py-10 sm:px-6 lg:px-8">
        @if ($period)
            <div class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
                <dl class="grid gap-4 sm:grid-cols-3">
                    <div>
                        <dt class="text-xs font-semibold uppercase tracking-wide text-slate-400">Pendaftaran</dt>
                        <dd class="mt-1 text-sm font-bold text-slate-900">{{ $period->registration_start->translatedFormat('d M Y') }} – {{ $period->registration_end->translatedFormat('d M Y') }}</dd>
                    </div>
                    <div>
                        <dt class="text-xs font-semibold uppercase tracking-wide text-slate-400">Pengumuman</dt>
                        <dd class="mt-1 text-sm font-bold text-slate-900">{{ $period->announcement_date?->translatedFormat('d M Y') ?? 'Menyusul' }}</dd>
                    </div>
                    <div>
                        <dt class="text-xs font-semibold uppercase tracking-wide text-slate-400">Status</dt>
                        <dd class="mt-1 text-sm font-bold {{ $period->isOpen() ? 'text-emerald-700' : 'text-amber-700' }}">{{ $period->isOpen() ? 'Pendaftaran dibuka' : 'Pendaftaran ditutup' }}</dd>
                    </div>
                </dl>
            </div>

            <ol class="mt-6 space-y-3">
                @forelse ($items as $item)
                    <li class="flex gap-4 rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
                        <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-full bg-blue-50 text-xs font-bold text-unmaris-blue">{{ $loop->iteration }}</span>
                        <div class="min-w-0">
                            <p class="text-sm font-bold text-slate-900">{{ $item->title }}</p>
                            <p class="mt-1 text-xs font-medium text-slate-500">
                                @if ($item->starts_on && $item->ends_on && $item->starts_on->ne($item->ends_on))
                                    {{ $item->starts_on->translatedFormat('d M Y') }} – {{ $item->ends_on->translatedFormat('d M Y') }}
                                @elseif ($item->starts_on)
                                    {{ $item->starts_on->translatedFormat('d M Y') }}
                                @else
                                    Menyusul
                                @endif
                            </p>
                            @if ($item->description)<p class="mt-1 text-xs leading-relaxed text-slate-600">{{ $item->description }}</p>@endif
                        </div>
                    </li>
                @empty
                    <li class="rounded-xl border border-dashed border-slate-300 bg-white p-8 text-center text-sm text-slate-500">Rincian jadwal belum diatur.</li>
                @endforelse
            </ol>
        @else
            <div class="rounded-xl border border-dashed border-slate-300 bg-white p-10 text-center">
                <p class="text-sm font-semibold text-slate-700">Belum ada periode penerimaan aktif.</p>
                <p class="mt-1 text-xs text-slate-500">Silakan hubungi panitia PMB untuk informasi jadwal.</p>
            </div>
        @endif
    </div>
@endsection
