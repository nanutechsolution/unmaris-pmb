@extends('layouts.public')
@section('title', 'Program Studi')

@section('content')
    <x-public.page-header title="Program Studi"
        description="Program studi yang dibuka pada penerimaan mahasiswa baru. Data dikelola langsung oleh panitia PMB." />

    <section class="public-container py-12 sm:py-16">
        <figure class="mb-8 overflow-hidden rounded-3xl shadow-sm">
            <img src="{{ asset('images/auth/gedung-register-mobile.webp') }}"
                 alt="Mahasiswa UNMARIS di depan gedung kampus Universitas Stella Maris Sumba"
                 width="1920" height="1080" loading="lazy" decoding="async"
                 class="aspect-[16/9] w-full object-cover object-[center_25%] sm:aspect-[21/9]">
        </figure>

        <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
            @forelse ($programs as $program)
                <article class="public-card flex flex-col p-5">
                    <div class="flex items-start justify-between gap-3">
                        <h2 class="text-base font-bold text-slate-900">{{ $program->name }}</h2>
                        <span class="shrink-0 rounded-full bg-royal-50 px-2.5 py-1 text-[11px] font-bold text-royal-800">{{ $program->degree }}</span>
                    </div>
                    <dl class="mt-4 space-y-2 text-xs">
                        <div class="flex justify-between gap-3"><dt class="text-slate-500">Fakultas</dt><dd class="text-right font-medium text-slate-700">{{ $program->faculty ?: 'Belum dicantumkan' }}</dd></div>
                        <div class="flex justify-between gap-3"><dt class="text-slate-500">Akreditasi</dt><dd class="text-right font-medium text-slate-700">{{ $program->accreditation ?: 'Belum dicantumkan' }}</dd></div>
                        <div class="flex justify-between gap-3"><dt class="text-slate-500">Kuota</dt><dd class="text-right font-medium text-slate-700">{{ $program->quota ? $program->quota.' mahasiswa' : 'Belum ditetapkan' }}</dd></div>
                    </dl>
                    @if ($program->description)
                        <p class="mt-4 flex-1 text-xs leading-relaxed text-slate-600">{{ $program->description }}</p>
                    @endif
                    <a href="{{ route('register') }}" class="mt-4 public-link text-sm">Daftar program ini &rarr;</a>
                </article>
            @empty
                <div class="rounded-2xl border border-dashed border-slate-300 bg-white p-10 text-center sm:col-span-2 lg:col-span-3">
                    <p class="text-sm font-semibold text-slate-700">Belum ada program studi aktif.</p>
                    <p class="mt-1 text-xs text-slate-500">Silakan hubungi panitia PMB.</p>
                </div>
            @endforelse
        </div>

        <div class="mt-8 rounded-2xl border border-royal-100 bg-royal-50 p-5 text-sm text-royal-900">
            <p class="font-semibold">Informasi akreditasi</p>
            <p class="mt-1 text-royal-800">Kolom akreditasi hanya ditampilkan jika sudah diisi oleh admin berdasarkan data resmi. Hubungi panitia untuk informasi terbaru.</p>
        </div>

        <div class="mt-10 flex flex-col items-start justify-between gap-4 rounded-2xl bg-unmaris-blue p-6 text-white sm:flex-row sm:items-center sm:p-8">
            <div>
                <p class="text-lg font-bold">Sudah menemukan program studi pilihan Anda?</p>
                <p class="mt-1 text-sm text-blue-100">Buat akun dan mulai pendaftaran secara online.</p>
            </div>
            <a href="{{ route('register') }}" class="public-btn-primary shrink-0">Daftar Sekarang</a>
        </div>
    </section>
@endsection
