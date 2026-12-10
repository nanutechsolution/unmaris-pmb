@extends('layouts.public')
@section('title', 'Kontak Panitia')

@section('content')
    <x-public.page-header title="Kontak Panitia"
        description="Hubungi panitia pada jam kerja untuk bantuan pendaftaran, dokumen, dan pembayaran." />

    <section class="public-container py-12 sm:py-16">
        <div class="grid gap-6 lg:grid-cols-[0.85fr_1.15fr]">
            <div class="public-card h-fit p-6">
                <h2 class="text-sm font-bold text-slate-900">Sekretariat PMB</h2>
                <address class="mt-2 not-italic text-sm leading-relaxed text-slate-600">{{ $settings['campus_address'] ?? 'Jl. Karya Kasih No. 5, Tambolaka, Kabupaten Sumba Barat Daya' }}</address>
                <dl class="mt-5 space-y-4 text-sm">
                    <div>
                        <dt class="text-xs font-semibold uppercase tracking-wide text-slate-500">Email</dt>
                        <dd class="mt-1">
                            <a href="mailto:{{ $settings['campus_email'] ?? 'pmb@unmaris.ac.id' }}" class="public-link">{{ $settings['campus_email'] ?? 'pmb@unmaris.ac.id' }}</a>
                        </dd>
                    </div>
                    <div>
                        <dt class="text-xs font-semibold uppercase tracking-wide text-slate-500">WhatsApp Utama</dt>
                        <dd class="mt-1 font-medium text-slate-800">{{ $settings['campus_whatsapp'] ?? '6281216156883' }}</dd>
                    </div>
                </dl>
                <a href="https://wa.me/{{ $settings['campus_whatsapp'] ?? '6281216156883' }}" target="_blank" rel="noopener"
                   class="mt-5 inline-flex min-h-[44px] items-center justify-center rounded-xl bg-unmaris-blue px-5 py-2.5 text-sm font-semibold text-white transition hover:bg-royal-800 focus:outline-none focus-visible:ring-2 focus-visible:ring-unmaris-blue focus-visible:ring-offset-2">
                    Chat WhatsApp
                </a>
                <p class="mt-4 text-xs leading-relaxed text-slate-500">Panitia tidak pernah meminta transfer ke rekening pribadi. Pembayaran hanya melalui rekening resmi di portal camaba.</p>
                @php($contactSocials = array_filter([
                    'Instagram' => $settings['campus_instagram'] ?? null,
                    'TikTok' => $settings['campus_tiktok'] ?? null,
                    'Facebook' => $settings['campus_facebook'] ?? null,
                    'YouTube' => $settings['campus_youtube'] ?? null,
                ]))
                @if ($contactSocials)
                    <p class="mt-5 text-xs font-bold uppercase tracking-wider text-slate-500">Media Sosial</p>
                    <ul class="mt-2 space-y-1.5 text-sm">
                        @foreach ($contactSocials as $platform => $url)
                            <li>
                                <a href="{{ $url }}" target="_blank" rel="noopener"
                                   class="inline-flex rounded font-semibold text-slate-700 hover:text-unmaris-blue focus:outline-none focus-visible:ring-2 focus-visible:ring-unmaris-blue">
                                    {{ $platform }}
                                    <span class="ml-1.5 text-xs font-normal text-slate-500">{{ \Illuminate\Support\Str::afterLast(rtrim($url, '/'), '/') }}</span>
                                </a>
                            </li>
                        @endforeach
                    </ul>
                @endif
            </div>

            <div>
                <h2 class="text-sm font-bold text-slate-900">Panitia yang dapat dihubungi <span class="font-normal text-slate-500">&middot; {{ $contacts->count() }} orang</span></h2>
                <div class="mt-3 space-y-3">
                    @forelse ($contacts as $member)
                        <div class="flex items-center justify-between gap-4 public-card p-5">
                            <div class="min-w-0">
                                <p class="text-sm font-bold text-slate-900">{{ $member->user?->name ?? 'Panitia PMB' }}</p>
                                <p class="mt-0.5 text-xs font-medium text-unmaris-blue">{{ $member->position->label() }}</p>
                                @if ($member->user?->nomor_hp)
                                    <p class="mt-0.5 text-xs text-slate-500"><a href="tel:{{ $member->user->nomor_hp }}" class="rounded hover:text-unmaris-blue focus:outline-none focus-visible:ring-2 focus-visible:ring-unmaris-blue">{{ $member->user->nomor_hp }}</a></p>
                                @endif
                            </div>
                            @if ($member->whatsappNumber())
                                <a href="https://wa.me/{{ $member->whatsappNumber() }}" target="_blank" rel="noopener"
                                   aria-label="Hubungi {{ $member->user?->name ?? 'panitia' }} melalui WhatsApp"
                                   class="shrink-0 rounded-xl border border-emerald-200 bg-emerald-50 px-3 py-2 text-xs font-bold text-emerald-700 transition hover:bg-emerald-100 focus:outline-none focus-visible:ring-2 focus-visible:ring-emerald-500 focus-visible:ring-offset-2">WhatsApp</a>
                            @elseif ($member->user?->email)
                                <a href="mailto:{{ $member->user->email }}"
                                   aria-label="Kirim email ke {{ $member->user?->name ?? 'panitia' }}"
                                   class="shrink-0 rounded-xl border border-royal-200 bg-royal-50 px-3 py-2 text-xs font-bold text-royal-700 transition hover:bg-royal-100 focus:outline-none focus-visible:ring-2 focus-visible:ring-unmaris-blue focus-visible:ring-offset-2">Email</a>
                            @endif
                        </div>
                    @empty
                        <div class="rounded-2xl border border-dashed border-slate-300 bg-white p-8 text-center text-sm text-slate-500">
                            Kontak panitia belum tersedia. Silakan hubungi WhatsApp utama kampus.
                        </div>
                    @endforelse
                </div>
            </div>
        </div>
        <div class="mt-10 flex flex-col items-start justify-between gap-4 rounded-2xl bg-unmaris-blue p-6 text-white sm:flex-row sm:items-center sm:p-8">
            <div>
                <p class="text-lg font-bold">Sudah siap mendaftar?</p>
                <p class="mt-1 text-sm text-blue-100">Buat akun dan mulai proses pendaftaran secara online.</p>
            </div>
            <a href="{{ route('register') }}" class="public-btn-primary shrink-0">Daftar Sekarang</a>
        </div>
    </section>
@endsection
