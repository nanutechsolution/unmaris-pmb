@php
    $isCamaba = $user->user_type === \App\Enums\UserType::Camaba;
    $title = 'Profil Saya';
    $section = 'Akun';
    $cardClass = $isCamaba ? 'rounded-xl border border-slate-200 bg-white p-5 shadow-sm sm:p-6' : 'adm-card adm-card-body';
    $headingClass = $isCamaba ? 'text-sm font-bold text-slate-900' : 'adm-section-title';
    $labelClass = $isCamaba ? 'mb-1.5 block text-xs font-bold uppercase tracking-wide text-slate-500' : 'adm-label';
    $inputClass = $isCamaba
        ? 'block w-full rounded-lg border border-slate-300 px-3 py-2.5 text-sm focus:border-unmaris-blue focus:outline-none focus:ring-1 focus:ring-unmaris-blue'
        : 'adm-input';
    $errorClass = $isCamaba ? 'mt-1 text-xs text-red-600' : 'adm-error';
    $helpClass = $isCamaba ? 'mt-1 text-xs text-slate-500' : 'adm-help';
    $buttonClass = $isCamaba
        ? 'inline-flex min-h-[44px] items-center justify-center rounded-lg bg-unmaris-blue px-5 py-2.5 text-sm font-semibold text-white hover:bg-blue-900'
        : 'adm-btn adm-btn-primary';
@endphp
@extends($isCamaba ? 'layouts.camaba' : 'layouts.admin')
@section('title', 'Profil Saya')

@section('content')
    @if ($isCamaba)
        <div class="border-b border-slate-200 bg-white">
            <div class="mx-auto w-full max-w-4xl px-4 py-8 sm:px-6 lg:px-8">
                <p class="text-xs font-bold uppercase tracking-[0.14em] text-unmaris-blue">Akun</p>
                <h1 class="mt-1 text-2xl font-bold text-slate-900">Profil Saya</h1>
                <p class="mt-1 text-sm text-slate-600">Perbarui identitas akun dan kata sandi Anda.</p>
            </div>
        </div>

        <div class="mx-auto w-full max-w-4xl space-y-5 px-4 py-8 sm:px-6 lg:px-8">
    @else
        <div class="adm-page">
            <x-admin.page-header title="Profil Saya" eyebrow="Akun" subtitle="Perbarui identitas akun dan kata sandi Anda." />
    @endif

        @if (session('status'))
            @if ($isCamaba)
                <div class="rounded-lg border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800">{{ session('status') }}</div>
            @else
                <x-admin.alert type="success">{{ session('status') }}</x-admin.alert>
            @endif
        @endif

        @if ($isCamaba)
            <div class="rounded-xl border border-blue-100 bg-blue-50 p-4 text-sm leading-relaxed text-blue-900">
                <p class="font-bold">Halaman ini mengelola akun Anda</p>
                <p class="mt-1">Nama akun, email login, dan kata sandi di halaman ini hanya digunakan untuk masuk ke portal. Perubahan di sini <strong>tidak otomatis mengubah data formulir pendaftaran</strong> yang sudah Anda isi atau ajukan. Perbaikan data pendaftaran dilakukan melalui halaman Formulir Pendaftaran — atau oleh panitia bila pendaftaran Anda sudah diajukan.</p>
                <a href="{{ route('camaba.dashboard') }}" class="mt-2 inline-flex text-xs font-bold text-unmaris-blue hover:underline">Kembali ke Portal Camaba &rarr;</a>
            </div>
        @endif

        <div class="{{ $cardClass }}">
            <h2 class="{{ $headingClass }}">Informasi Akun</h2>
            <form method="POST" action="{{ route('profile.update') }}" class="mt-4 space-y-4">
                @csrf
                @method('PATCH')
                <div class="grid gap-4 sm:grid-cols-2">
                    <div>
                        <label for="name" class="{{ $labelClass }}">Nama Lengkap</label>
                        <input id="name" name="name" type="text" value="{{ old('name', $user->name) }}" required class="{{ $inputClass }}">
                        @error('name')<p class="{{ $errorClass }}">{{ $message }}</p>@enderror
                    </div>
                    <div>
                        <label for="nomor_hp" class="{{ $labelClass }}">Nomor HP</label>
                        <input id="nomor_hp" name="nomor_hp" type="tel" value="{{ old('nomor_hp', $user->nomor_hp) }}" class="{{ $inputClass }}">
                        @error('nomor_hp')<p class="{{ $errorClass }}">{{ $message }}</p>@enderror
                    </div>
                </div>
                <div>
                    <label for="email" class="{{ $labelClass }}">Email</label>
                    <input id="email" name="email" type="email" value="{{ old('email', $user->email) }}" required class="{{ $inputClass }}">
                    @error('email')<p class="{{ $errorClass }}">{{ $message }}</p>@enderror
                    <p class="{{ $helpClass }}">Jika email diubah, Anda perlu memverifikasi alamat baru.</p>
                </div>
                <button type="submit" class="{{ $buttonClass }}">Simpan Perubahan</button>
            </form>
        </div>

        @if ($isCamaba)
            <livewire:profile.whatsapp-verification />
        @endif

        <div class="{{ $cardClass }}">
            <h2 class="{{ $headingClass }}">Ubah Kata Sandi</h2>
            <form method="POST" action="{{ route('profile.password') }}" class="mt-4 space-y-4">
                @csrf
                @method('PUT')
                <div>
                    <label for="current_password" class="{{ $labelClass }}">Kata Sandi Saat Ini</label>
                    <input id="current_password" name="current_password" type="password" required autocomplete="current-password" class="{{ $inputClass }}">
                    @error('current_password')<p class="{{ $errorClass }}">{{ $message }}</p>@enderror
                </div>
                <div class="grid gap-4 sm:grid-cols-2">
                    <div>
                        <label for="password" class="{{ $labelClass }}">Kata Sandi Baru</label>
                        <input id="password" name="password" type="password" required autocomplete="new-password" class="{{ $inputClass }}">
                        @error('password')<p class="{{ $errorClass }}">{{ $message }}</p>@enderror
                    </div>
                    <div>
                        <label for="password_confirmation" class="{{ $labelClass }}">Ulangi Kata Sandi Baru</label>
                        <input id="password_confirmation" name="password_confirmation" type="password" required autocomplete="new-password" class="{{ $inputClass }}">
                    </div>
                </div>
                <button type="submit" class="{{ $buttonClass }}">Perbarui Kata Sandi</button>
            </form>
        </div>
    </div>
@endsection
