@extends('layouts.public')
@section('title', 'Persyaratan')

@section('content')
    <x-public.page-header title="Persyaratan Dokumen"
        description="Siapkan dokumen berikut sebelum mengisi formulir. Seluruh berkas diunggah melalui portal dan disimpan secara privat." />

    <section class="public-container max-w-4xl py-12 sm:py-16">
        <div class="space-y-3">
            @forelse ($requirements as $requirement)
                <article class="public-card p-5">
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
                <div class="rounded-2xl border border-dashed border-slate-300 bg-white p-10 text-center">
                    <p class="text-sm font-semibold text-slate-700">Persyaratan dokumen belum diatur.</p>
                </div>
            @endforelse
        </div>

        <div class="mt-8 rounded-2xl bg-unmaris-blue p-6 text-white sm:p-8">
            <p class="text-lg font-bold">Sudah menyiapkan semua dokumen?</p>
            <p class="mt-1 text-sm text-blue-100">Buat akun, lengkapi formulir, lalu unggah berkas melalui portal camaba.</p>
            <a href="{{ route('register') }}" class="mt-4 public-btn-primary">Daftar Sekarang</a>
        </div>
    </section>
@endsection
