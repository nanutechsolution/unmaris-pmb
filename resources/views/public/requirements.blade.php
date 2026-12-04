@extends('layouts.public')
@section('title', 'Persyaratan')

@section('content')
    <div class="border-b border-slate-200 bg-white">
        <div class="mx-auto w-full max-w-7xl px-4 py-10 sm:px-6 lg:px-8">
            <p class="text-xs font-bold uppercase tracking-[0.14em] text-unmaris-blue">PMB UNMARIS</p>
            <h1 class="mt-1 text-3xl font-bold tracking-tight text-slate-900">Persyaratan Dokumen</h1>
            <p class="mt-2 max-w-2xl text-sm text-slate-600">Siapkan dokumen berikut sebelum mengisi formulir. Seluruh berkas diunggah melalui portal dan disimpan secara privat.</p>
        </div>
    </div>

    <div class="mx-auto w-full max-w-4xl px-4 py-10 sm:px-6 lg:px-8">
        <div class="space-y-3">
            @forelse ($requirements as $requirement)
                <article class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
                    <div class="flex flex-wrap items-start justify-between gap-3">
                        <div class="min-w-0">
                            <h2 class="text-sm font-bold text-slate-900">{{ $requirement->name }}</h2>
                            <p class="mt-1 text-xs leading-relaxed text-slate-600">{{ $requirement->description }}</p>
                        </div>
                        <span @class([
                            'shrink-0 rounded-full px-2.5 py-1 text-[11px] font-bold',
                            'bg-red-50 text-red-700' => $requirement->is_required,
                            'bg-slate-100 text-slate-600' => ! $requirement->is_required,
                        ])>{{ $requirement->is_required ? 'Wajib' : 'Opsional' }}</span>
                    </div>
                    <p class="mt-3 text-[11px] text-slate-500">
                        Format: {{ strtoupper(str_replace(',', ', ', $requirement->allowed_extensions)) }} &middot;
                        Maksimal {{ number_format($requirement->max_size_kb / 1024, 0) }} MB
                        @if ($requirement->admissionPeriod) &middot; {{ $requirement->admissionPeriod->name }} @endif
                    </p>
                </article>
            @empty
                <div class="rounded-xl border border-dashed border-slate-300 bg-white p-10 text-center">
                    <p class="text-sm font-semibold text-slate-700">Persyaratan dokumen belum diatur.</p>
                </div>
            @endforelse
        </div>

        <div class="mt-8 rounded-xl bg-unmaris-blue p-6 text-white">
            <p class="font-bold">Sudah menyiapkan semua dokumen?</p>
            <p class="mt-1 text-sm text-blue-100">Buat akun, lengkapi formulir, lalu unggah berkas melalui portal camaba.</p>
            <a href="{{ route('register') }}" class="mt-4 inline-flex rounded-lg bg-unmaris-yellow px-5 py-2.5 text-sm font-bold text-unmaris-blue hover:bg-yellow-400">Daftar Sekarang</a>
        </div>
    </div>
@endsection
