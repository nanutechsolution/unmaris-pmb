@extends('layouts.public')
@section('title', 'Program Studi')

@section('content')
    <x-public.page-header title="Program Studi"
        description="Program studi yang dibuka pada penerimaan mahasiswa baru. Data dikelola langsung oleh panitia PMB." />

    <section class="public-container py-12 sm:py-16">
        @if ($programs->isEmpty())
            <div class="rounded-2xl border border-dashed border-slate-300 bg-white p-10 text-center">
                <p class="text-sm font-semibold text-slate-700">Belum ada program studi aktif.</p>
                <p class="mt-1 text-xs text-slate-500">Silakan hubungi panitia PMB.</p>
            </div>
        @else
            @php
                $facultyOrder = ['Fakultas Teknik', 'Fakultas Kesehatan', 'Fakultas Keguruan', 'Fakultas Ekonomi'];
                $groupedPrograms = $programs->groupBy(fn ($program) => $program->faculty ?: 'Program Studi Lainnya');
                $orderedFaculties = collect($facultyOrder)
                    ->filter(fn ($faculty) => $groupedPrograms->has($faculty))
                    ->concat($groupedPrograms->keys()->diff($facultyOrder));
            @endphp

            @foreach ($orderedFaculties as $faculty)
                <h2 class="text-lg font-bold text-slate-900 {{ $loop->first ? '' : 'mt-10' }}">{{ $faculty }}</h2>
                <div class="mt-4 grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
                    @foreach ($groupedPrograms[$faculty] as $program)
                        <article class="public-card flex flex-col p-5">
                            <div class="flex items-start justify-between gap-3">
                                <h3 class="text-base font-bold text-slate-900">{{ $program->name }}</h3>
                                <span class="shrink-0 rounded-full bg-royal-50 px-2.5 py-1 text-[11px] font-bold text-royal-800">{{ $program->degree }}</span>
                            </div>
                            <dl class="mt-4 space-y-2 text-xs">
                                <div class="flex justify-between gap-3"><dt class="text-slate-500">Fakultas</dt><dd class="text-right font-medium text-slate-700">{{ $program->faculty ?: 'Belum dicantumkan' }}</dd></div>
                                <div class="flex justify-between gap-3"><dt class="text-slate-500">Akreditasi</dt><dd class="text-right font-medium text-slate-700">{{ $program->accreditation ?: 'Belum dicantumkan' }}</dd></div>
                                <div class="flex justify-between gap-3"><dt class="text-slate-500">Kuota</dt><dd class="text-right font-medium text-slate-700">{{ $program->quota ? $program->quota.' mahasiswa' : 'Belum ditetapkan' }}</dd></div>
                                <div class="flex justify-between gap-3"><dt class="text-slate-500">Biaya Pendidikan</dt><dd class="text-right font-medium text-slate-700">@if ($program->tuition_fee)Rp {{ number_format((float) $program->tuition_fee, 0, ',', '.') }}@else Hubungi panitia @endif</dd></div>
                            </dl>
                            @if ($program->description)
                                <p class="mt-4 flex-1 text-xs leading-relaxed text-slate-600">{{ $program->description }}</p>
                            @endif
                            <a href="{{ route('register') }}" class="mt-4 public-link text-sm">Daftar program ini &rarr;</a>
                        </article>
                    @endforeach
                </div>
            @endforeach
        @endif

        <div class="mt-8 rounded-2xl border border-royal-100 bg-royal-50 p-5 text-sm text-royal-900">
            <p class="font-semibold">Informasi akreditasi</p>
            <p class="mt-1 text-royal-800">Akreditasi yang tercantum mengikuti data resmi panitia PMB. Hubungi panitia untuk informasi terbaru mengenai akreditasi setiap program studi.</p>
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
