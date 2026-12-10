@extends('layouts.public')
@section('title', 'Persyaratan')

@section('content')
    <x-public.page-header title="Persyaratan Dokumen"
        description="Siapkan dokumen berikut sebelum mengisi formulir. Seluruh berkas diunggah melalui portal dan disimpan secara privat." />

    <section class="public-container max-w-4xl py-12 sm:py-16">
        @if ($requirements->isEmpty())
            <div class="rounded-2xl border border-dashed border-slate-300 bg-white p-10 text-center">
                <p class="text-sm font-semibold text-slate-700">Persyaratan dokumen belum diatur.</p>
            </div>
        @else
            @php
                $requiredDocs = $requirements->where('is_required', true);
                $optionalDocs = $requirements->where('is_required', false);
            @endphp

            <div class="grid gap-4 sm:grid-cols-3">
                <div class="public-card p-5">
                    <p class="text-[11px] font-bold uppercase tracking-wide text-slate-500">Dokumen Wajib</p>
                    <p class="mt-1 text-2xl font-black text-slate-900">{{ $requiredDocs->count() }} <span class="text-sm font-semibold text-slate-500">dokumen</span></p>
                </div>
                <div class="public-card p-5">
                    <p class="text-[11px] font-bold uppercase tracking-wide text-slate-500">Format Unggahan</p>
                    <p class="mt-1 text-lg font-black text-slate-900">JPG &middot; PNG &middot; PDF</p>
                    <p class="mt-0.5 text-xs text-slate-500">Ukuran maksimal tertera pada tiap dokumen.</p>
                </div>
                <div class="public-card p-5">
                    <p class="text-[11px] font-bold uppercase tracking-wide text-slate-500">Keamanan Berkas</p>
                    <p class="mt-1 text-lg font-black text-slate-900">Tersimpan Privat</p>
                    <p class="mt-0.5 text-xs text-slate-500">Hanya dapat diakses oleh Anda dan panitia berwenang.</p>
                </div>
            </div>

            @foreach ([['Dokumen Wajib', $requiredDocs], ['Dokumen Opsional', $optionalDocs]] as [$groupTitle, $docs])
                @if ($docs->isNotEmpty())
                    <h2 class="mt-8 text-base font-bold text-slate-900">{{ $groupTitle }} <span class="text-sm font-normal text-slate-500">&middot; {{ $docs->count() }} dokumen</span></h2>
                    <div class="mt-3 space-y-3">
                        @foreach ($docs as $requirement)
                            <article class="public-card flex gap-4 p-5">
                                <span class="flex h-8 w-8 shrink-0 items-center justify-center rounded-full bg-royal-50 text-xs font-bold text-unmaris-blue">{{ $loop->iteration }}</span>
                                <div class="min-w-0 flex-1">
                                    <div class="flex flex-wrap items-start justify-between gap-3">
                                        <h3 class="text-sm font-bold text-slate-900">{{ $requirement->name }}</h3>
                                        <span @class([
                                            'shrink-0 rounded-full px-2.5 py-1 text-[11px] font-bold',
                                            'bg-red-50 text-red-700' => $requirement->is_required,
                                            'bg-slate-100 text-slate-600' => ! $requirement->is_required,
                                        ])>{{ $requirement->is_required ? 'Wajib' : 'Opsional' }}</span>
                                    </div>
                                    <p class="mt-1 text-xs leading-relaxed text-slate-600">{{ $requirement->description }}</p>
                                    <p class="mt-3 text-[11px] text-slate-500">
                                        Format: {{ strtoupper(str_replace(',', ', ', $requirement->allowed_extensions)) }} &middot;
                                        Maksimal {{ number_format($requirement->max_size_kb / 1024, 0) }} MB
                                        @if ($requirement->admissionPeriod) &middot; {{ $requirement->admissionPeriod->name }} @endif
                                    </p>
                                </div>
                            </article>
                        @endforeach
                    </div>
                @endif
            @endforeach
        @endif

        <div class="mt-8 rounded-2xl bg-unmaris-blue p-6 text-white sm:p-8">
            <p class="text-lg font-bold">Sudah menyiapkan semua dokumen?</p>
            <p class="mt-1 text-sm text-blue-100">Buat akun, lengkapi formulir, lalu unggah berkas melalui portal camaba.</p>
            <a href="{{ route('register') }}" class="mt-4 public-btn-primary">Daftar Sekarang</a>
        </div>
    </section>
@endsection
