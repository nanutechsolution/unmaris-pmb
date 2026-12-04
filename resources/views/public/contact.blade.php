@extends('layouts.public')
@section('title', 'Kontak Panitia')

@section('content')
    <div class="border-b border-slate-200 bg-white">
        <div class="mx-auto w-full max-w-7xl px-4 py-10 sm:px-6 lg:px-8">
            <p class="text-xs font-bold uppercase tracking-[0.14em] text-unmaris-blue">PMB UNMARIS</p>
            <h1 class="mt-1 text-3xl font-bold tracking-tight text-slate-900">Kontak Panitia</h1>
            <p class="mt-2 max-w-2xl text-sm text-slate-600">Hubungi panitia pada jam kerja untuk bantuan pendaftaran.</p>
        </div>
    </div>

    <div class="mx-auto grid w-full max-w-5xl gap-6 px-4 py-10 sm:px-6 lg:grid-cols-[0.9fr_1.1fr] lg:px-8">
        <div class="rounded-xl border border-slate-200 bg-white p-6 shadow-sm">
            <h2 class="text-sm font-bold text-slate-900">Alamat Kampus</h2>
            <p class="mt-2 text-sm leading-relaxed text-slate-600">{{ $settings['campus_address'] ?? 'Jl. Karya Kasih No. 5, Tambolaka, Kabupaten Sumba Barat Daya' }}</p>
            <dl class="mt-5 space-y-3 text-sm">
                <div>
                    <dt class="text-xs font-semibold uppercase tracking-wide text-slate-400">Email</dt>
                    <dd class="mt-1 font-medium text-slate-800">{{ $settings['campus_email'] ?? 'pmb@unmaris.ac.id' }}</dd>
                </div>
                <div>
                    <dt class="text-xs font-semibold uppercase tracking-wide text-slate-400">WhatsApp Utama</dt>
                    <dd class="mt-1 font-medium text-slate-800">{{ $settings['campus_whatsapp'] ?? '6281216156883' }}</dd>
                </div>
            </dl>
            <a href="https://wa.me/{{ $settings['campus_whatsapp'] ?? '6281216156883' }}" target="_blank" rel="noopener"
               class="mt-5 inline-flex rounded-lg bg-unmaris-blue px-5 py-2.5 text-sm font-semibold text-white hover:bg-blue-900">Chat WhatsApp</a>
        </div>

        <div class="space-y-3">
            @forelse ($contacts as $contact)
                <div class="flex items-center justify-between gap-4 rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
                    <div class="min-w-0">
                        <p class="text-sm font-bold text-slate-900">{{ $contact->name }}</p>
                        <p class="mt-0.5 text-xs text-slate-500">{{ $contact->position ?: 'Panitia PMB' }}</p>
                    </div>
                    <a href="https://wa.me/{{ $contact->phone }}" target="_blank" rel="noopener"
                       class="shrink-0 rounded-lg border border-emerald-200 bg-emerald-50 px-3 py-2 text-xs font-bold text-emerald-700 hover:bg-emerald-100">WhatsApp</a>
                </div>
            @empty
                <div class="rounded-xl border border-dashed border-slate-300 bg-white p-8 text-center text-sm text-slate-500">Kontak panitia belum tersedia.</div>
            @endforelse
        </div>
    </div>
@endsection
