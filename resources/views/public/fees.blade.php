@extends('layouts.public')
@section('title', 'Biaya Pendaftaran')

@section('content')
    <div class="border-b border-slate-200 bg-white">
        <div class="mx-auto w-full max-w-7xl px-4 py-10 sm:px-6 lg:px-8">
            <p class="text-xs font-bold uppercase tracking-[0.14em] text-unmaris-blue">PMB UNMARIS</p>
            <h1 class="mt-1 text-3xl font-bold tracking-tight text-slate-900">Biaya Pendaftaran</h1>
            <p class="mt-2 max-w-2xl text-sm text-slate-600">Biaya mengikuti jalur penerimaan yang dipilih dan tercantum pada tagihan di portal camaba.</p>
        </div>
    </div>

    <div class="mx-auto w-full max-w-4xl px-4 py-10 sm:px-6 lg:px-8">
        <div class="overflow-hidden rounded-xl border border-slate-200 bg-white shadow-sm">
            <table class="min-w-full divide-y divide-slate-200 text-sm">
                <thead class="bg-slate-50">
                    <tr>
                        <th class="px-5 py-3 text-left text-[11px] font-bold uppercase tracking-wide text-slate-500">Jalur</th>
                        <th class="px-5 py-3 text-right text-[11px] font-bold uppercase tracking-wide text-slate-500">Biaya</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($fees as $fee)
                        <tr>
                            <td class="px-5 py-4">
                                <p class="font-semibold text-slate-900">{{ $fee->admissionPath?->name ?? '-' }}</p>
                                <p class="mt-0.5 text-xs text-slate-500">{{ $fee->admissionPath?->description }}</p>
                            </td>
                            <td class="px-5 py-4 text-right font-bold text-slate-900">Rp {{ number_format((float) $fee->amount, 0, ',', '.') }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="2" class="px-5 py-10 text-center text-sm text-slate-500">Biaya pendaftaran belum dikonfigurasi untuk periode aktif.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div class="mt-6 rounded-xl border border-amber-200 bg-amber-50 p-5 text-sm text-amber-900">
            <p class="font-semibold">Catatan pembayaran</p>
            <p class="mt-1">{{ $settings['registration_fee_note'] ?? 'Biaya pendaftaran sesuai jalur yang dipilih dan tercantum pada tagihan.' }}</p>
            <p class="mt-2">Pembayaran hanya melalui rekening resmi yang tertera di portal camaba. Panitia tidak pernah meminta transfer ke rekening pribadi.</p>
        </div>
    </div>
@endsection
