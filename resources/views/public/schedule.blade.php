@extends('layouts.public')
@section('title', 'Jadwal Penerimaan')

@section('content')
    <x-public.page-header title="Jadwal Penerimaan"
        :description="$period?->name ?? 'Belum ada periode penerimaan aktif.'" />

    <section class="public-container max-w-4xl py-12 sm:py-16">
        @if ($period)
            <div class="public-card p-5 sm:p-6">
                <dl class="grid gap-5 sm:grid-cols-3">
                    <div>
                        <dt class="text-xs font-semibold uppercase tracking-wide text-slate-500">Pendaftaran</dt>
                        <dd class="mt-1 text-sm font-bold text-slate-900">{{ $period->registration_start->translatedFormat('d M Y') }} – {{ $period->registration_end->translatedFormat('d M Y') }}</dd>
                    </div>
                    @if ($activeWave)
                        <div>
                            <dt class="text-xs font-semibold uppercase tracking-wide text-slate-500">Gelombang Aktif</dt>
                            <dd class="mt-1 text-sm font-bold text-slate-900">{{ $activeWave->name }}</dd>
                            <dd class="mt-0.5 text-xs text-slate-500">{{ $activeWave->registration_start->translatedFormat('d M Y') }} – {{ $activeWave->registration_end->translatedFormat('d M Y') }}</dd>
                        </div>
                    @endif
                    <div>
                        <dt class="text-xs font-semibold uppercase tracking-wide text-slate-500">Pengumuman</dt>
                        <dd class="mt-1 text-sm font-bold text-slate-900">{{ $period->announcement_date?->translatedFormat('d M Y') ?? 'Menyusul' }}</dd>
                    </div>
                    <div>
                        <dt class="text-xs font-semibold uppercase tracking-wide text-slate-500">Status</dt>
                        <dd class="mt-1 text-sm font-bold {{ $period->isOpen() ? 'text-emerald-700' : 'text-amber-700' }}">{{ $period->isOpen() ? 'Pendaftaran dibuka' : 'Pendaftaran ditutup' }}</dd>
                    </div>
                </dl>
            </div>

            @php
                $today = now()->startOfDay();
                $nextItemId = $items->first(fn ($i) => $i->ends_on && $today->lte($i->ends_on))?->id;
                $statusFor = function ($item) use ($today) {
                    if ($item->starts_on && $today->lt($item->starts_on)) {
                        return ['Akan datang', 'bg-slate-100 text-slate-600'];
                    }
                    if ($item->ends_on && $today->gt($item->ends_on)) {
                        return ['Selesai', 'bg-slate-100 text-slate-500'];
                    }
                    return ['Berlangsung', 'bg-emerald-50 text-emerald-700'];
                };
            @endphp

            <ol class="relative mt-6 space-y-3 before:absolute before:bottom-6 before:left-[26px] before:top-6 before:w-px before:bg-slate-200">
                @forelse ($items as $item)
                    @php($status = $statusFor($item))
                    <li class="public-card relative flex gap-4 p-5 {{ $item->id === $nextItemId ? 'ring-2 ring-unmaris-blue/30' : '' }}">
                        <span class="relative z-10 flex h-9 w-9 shrink-0 items-center justify-center rounded-full bg-royal-50 text-xs font-bold text-unmaris-blue ring-4 ring-white">{{ $loop->iteration }}</span>
                        <div class="min-w-0 flex-1">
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
                        <span class="flex shrink-0 flex-col items-end gap-1.5">
                            @if ($item->id === $nextItemId)
                                <span class="rounded-full bg-amber-100 px-2.5 py-1 text-[11px] font-bold text-amber-800">Berikutnya</span>
                            @endif
                            <span class="rounded-full px-2.5 py-1 text-[11px] font-bold {{ $status[1] }}">{{ $status[0] }}</span>
                        </span>
                    </li>
                @empty
                    <li class="rounded-2xl border border-dashed border-slate-300 bg-white p-8 text-center text-sm text-slate-500">Rincian jadwal belum diatur.</li>
                @endforelse
            </ol>

            <div class="mt-10 flex flex-col items-start justify-between gap-4 rounded-2xl bg-unmaris-blue p-6 text-white sm:flex-row sm:items-center sm:p-8">
                <div>
                    <p class="text-lg font-bold">Jangan lewatkan jadwal pendaftaran.</p>
                    <p class="mt-1 text-sm text-blue-100">Daftar lebih awal agar memiliki waktu cukup untuk melengkapi dokumen.</p>
                </div>
                <a href="{{ route('register') }}" class="public-btn-primary shrink-0">Daftar Sekarang</a>
            </div>
        @else
            <div class="rounded-2xl border border-dashed border-slate-300 bg-white p-10 text-center">
                <p class="text-sm font-semibold text-slate-700">Belum ada periode penerimaan aktif.</p>
                <p class="mt-1 text-xs text-slate-500">Silakan hubungi panitia PMB untuk informasi jadwal.</p>
                <a href="{{ route('public.contact') }}" class="mt-4 public-btn-outline">Hubungi Panitia</a>
            </div>
        @endif
    </section>
@endsection
