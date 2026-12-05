@extends('layouts.public')
@section('title', 'Biaya Pendaftaran')

@section('content')
    <x-public.page-header title="Biaya Pendaftaran"
        description="Biaya mengikuti jalur penerimaan yang dipilih dan tercantum pada tagihan di portal camaba." />

    <section class="public-container max-w-4xl py-12 sm:py-16">
        <div class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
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
