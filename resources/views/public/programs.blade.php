@extends('layouts.public')
@section('title', 'Program Studi')

@section('content')
    <div class="border-b border-slate-200 bg-white">
        <div class="mx-auto w-full max-w-7xl px-4 py-10 sm:px-6 lg:px-8">
            <p class="text-xs font-bold uppercase tracking-[0.14em] text-unmaris-blue">PMB UNMARIS</p>
            <h1 class="mt-1 text-3xl font-bold tracking-tight text-slate-900">Program Studi</h1>
            <p class="mt-2 max-w-2xl text-sm text-slate-600">Program studi yang dibuka pada penerimaan mahasiswa baru. Data dikelola langsung oleh panitia PMB.</p>
        </div>
    </div>

    <div class="mx-auto w-full max-w-7xl px-4 py-10 sm:px-6 lg:px-8">
        <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
            @forelse ($programs as $program)
                <article class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
                    <div class="flex items-start justify-between gap-3">
                        <h2 class="text-base font-bold text-slate-900">{{ $program->name }}</h2>
                        <span class="shrink-0 rounded-full bg-blue-50 px-2.5 py-1 text-[11px] font-bold text-unmaris-blue">{{ $program->degree }}</span>
                    </div>
                    <dl class="mt-4 space-y-2 text-xs">
                        <div class="flex justify-between gap-3"><dt class="text-slate-500">Fakultas</dt><dd class="text-right font-medium text-slate-700">{{ $program->faculty ?: 'Belum dicantumkan' }}</dd></div>
                        <div class="flex justify-between gap-3"><dt class="text-slate-500">Akreditasi</dt><dd class="text-right font-medium text-slate-700">{{ $program->accreditation ?: 'Belum dicantumkan' }}</dd></div>
                        <div class="flex justify-between gap-3"><dt class="text-slate-500">Kuota</dt><dd class="text-right font-medium text-slate-700">{{ $program->quota ? $program->quota.' mahasiswa' : 'Belum ditetapkan' }}</dd></div>
                    </dl>
                    @if ($program->description)
                        <p class="mt-4 text-xs leading-relaxed text-slate-600">{{ $program->description }}</p>
                    @endif
                </article>
            @empty
                <div class="rounded-xl border border-dashed border-slate-300 bg-white p-10 text-center sm:col-span-2 lg:col-span-3">
                    <p class="text-sm font-semibold text-slate-700">Belum ada program studi aktif.</p>
                    <p class="mt-1 text-xs text-slate-500">Silakan hubungi panitia PMB.</p>
                </div>
            @endforelse
        </div>

        <div class="mt-8 rounded-xl border border-blue-100 bg-blue-50 p-5 text-sm text-blue-900">
            <p class="font-semibold">Informasi akreditasi</p>
            <p class="mt-1 text-blue-800">Kolom akreditasi hanya ditampilkan jika sudah diisi oleh admin berdasarkan data resmi. Hubungi panitia untuk informasi terbaru.</p>
        </div>
    </div>
@endsection
