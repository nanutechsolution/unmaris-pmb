@extends('layouts.public')
@section('title', 'Biaya Pendaftaran')

@section('content')
    <x-public.page-header title="Biaya Pendaftaran"
        description="Biaya mengikuti jalur penerimaan yang dipilih dan tercantum pada tagihan di portal camaba." />

    <section class="public-container max-w-4xl py-12 sm:py-16">
        @php($minFee = $fees->min('amount'))
        <div class="grid gap-4 sm:grid-cols-3">
            <div class="public-card p-5">
                <p class="text-[11px] font-bold uppercase tracking-wide text-slate-500">Biaya Pendaftaran Mulai</p>
                <p class="mt-1 text-xl font-black text-slate-900">@if ($minFee)Rp {{ number_format((float) $minFee, 0, ',', '.') }}@else<span class="text-base font-bold text-slate-500">Hubungi panitia</span>@endif</p>
                <p class="mt-0.5 text-xs text-slate-500">Sesuai jalur yang dipilih pada tagihan di portal.</p>
            </div>
            <div class="public-card p-5">
                <p class="text-[11px] font-bold uppercase tracking-wide text-slate-500">Dana Pembangunan</p>
                <p class="mt-1 text-xl font-black text-emerald-700">Gratis</p>
                <p class="mt-0.5 text-xs text-slate-500">Tanpa biaya dana pembangunan untuk mahasiswa baru.</p>
            </div>
            <div class="public-card p-5">
                <p class="text-[11px] font-bold uppercase tracking-wide text-slate-500">Cicilan Biaya Pendidikan</p>
                <p class="mt-1 text-xl font-black text-slate-900">3 tahap</p>
                <p class="mt-0.5 text-xs text-slate-500">Tahap I 50% &middot; Tahap II 25% &middot; Tahap III 25%.</p>
            </div>
        </div>

        <h2 class="mt-8 text-base font-bold text-slate-900">Biaya Pendaftaran per Jalur</h2>
        <div class="mt-3 overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-slate-200 text-sm">
                    <thead class="bg-slate-50">
                        <tr>
                            <th scope="col" class="px-5 py-3 text-left text-[11px] font-bold uppercase tracking-wide text-slate-500">Jalur</th>
                            <th scope="col" class="px-5 py-3 text-right text-[11px] font-bold uppercase tracking-wide text-slate-500">Biaya</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse ($fees as $fee)
                            <tr>
                                <td class="px-5 py-4">
                                    <p class="font-semibold text-slate-900">{{ $fee->admissionPath?->name ?? '-' }}</p>
                                    <p class="mt-0.5 text-xs text-slate-500">{{ $fee->admissionPath?->description }}</p>
                                </td>
                                <td class="whitespace-nowrap px-5 py-4 text-right font-bold text-slate-900">Rp {{ number_format((float) $fee->amount, 0, ',', '.') }}</td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="2" class="px-5 py-10 text-center text-sm text-slate-500">Biaya pendaftaran belum dikonfigurasi untuk periode aktif.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        <h2 class="mt-10 text-base font-bold text-slate-900">Biaya Pendidikan per Program Studi</h2>
        <div class="mt-3 overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-slate-200 text-sm">
                    <thead class="bg-slate-50">
                        <tr>
                            <th scope="col" class="px-5 py-3 text-left text-[11px] font-bold uppercase tracking-wide text-slate-500">Program Studi</th>
                            <th scope="col" class="px-5 py-3 text-right text-[11px] font-bold uppercase tracking-wide text-slate-500">Biaya Pendidikan</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse ($programs as $program)
                            <tr>
                                <td class="px-5 py-4">
                                    <p class="font-semibold text-slate-900">{{ $program->name }} <span class="font-medium text-slate-500">({{ $program->degree }})</span></p>
                                    @if ($program->faculty)<p class="mt-0.5 text-xs text-slate-500">{{ $program->faculty }}</p>@endif
                                </td>
                                <td class="whitespace-nowrap px-5 py-4 text-right font-bold text-slate-900">
                                    @if ($program->tuition_fee)Rp {{ number_format((float) $program->tuition_fee, 0, ',', '.') }}@else Hubungi panitia @endif
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="2" class="px-5 py-10 text-center text-sm text-slate-500">Biaya pendidikan belum dikonfigurasi.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
        <p class="mt-3 text-xs leading-relaxed text-slate-600">Biaya pendidikan dapat dibayar dalam 3 tahap (Tahap I 50%, Tahap II 25%, Tahap III 25%). Dana pembangunan gratis. Hubungi panitia PMB UNMARIS Sumba untuk informasi lengkap mengenai rincian biaya pendidikan dan mekanisme pembayaran.</p>

        <div class="mt-6 rounded-2xl border border-amber-200 bg-amber-50 p-5 text-sm text-amber-900">
            <p class="font-semibold">Catatan pembayaran</p>
            <p class="mt-1">{{ $settings['registration_fee_note'] ?? 'Biaya pendaftaran sesuai jalur yang dipilih dan tercantum pada tagihan.' }}</p>
            <p class="mt-2">Pembayaran hanya melalui rekening resmi yang tertera di portal camaba. Panitia tidak pernah meminta transfer ke rekening pribadi.</p>
        </div>

        <div class="mt-10 flex flex-col items-start justify-between gap-4 rounded-2xl bg-unmaris-blue p-6 text-white sm:flex-row sm:items-center sm:p-8">
            <div>
                <p class="text-lg font-bold">Siap melakukan pendaftaran?</p>
                <p class="mt-1 text-sm text-blue-100">Buat akun untuk melihat tagihan sesuai jalur pilihan Anda.</p>
            </div>
            <a href="{{ route('register') }}" class="public-btn-primary shrink-0">Daftar Sekarang</a>
        </div>
    </section>
@endsection
