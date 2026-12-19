@extends($user->user_type === \App\Enums\UserType::Camaba ? 'layouts.camaba' : 'layouts.public')
@section('title', 'Profil Saya')

@section('content')
    <div class="border-b border-slate-200 bg-white">
        <div class="mx-auto w-full max-w-4xl px-4 py-8 sm:px-6 lg:px-8">
            <p class="text-xs font-bold uppercase tracking-[0.14em] text-unmaris-blue">Akun</p>
            <h1 class="mt-1 text-2xl font-bold text-slate-900">Profil Saya</h1>
            <p class="mt-1 text-sm text-slate-600">Perbarui identitas akun dan kata sandi Anda.</p>
        </div>
    </div>

    <div class="mx-auto w-full max-w-4xl space-y-5 px-4 py-8 sm:px-6 lg:px-8">
        @if (session('status'))
            <div class="rounded-lg border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800">{{ session('status') }}</div>
        @endif

        @if ($user->user_type === \App\Enums\UserType::Camaba)
            <div class="rounded-xl border border-blue-100 bg-blue-50 p-4 text-sm leading-relaxed text-blue-900">
                <p class="font-bold">Halaman ini mengelola akun Anda</p>
                <p class="mt-1">Nama akun, email login, dan kata sandi di halaman ini hanya digunakan untuk masuk ke portal. Perubahan di sini <strong>tidak otomatis mengubah data formulir pendaftaran</strong> yang sudah Anda isi atau ajukan. Perbaikan data pendaftaran dilakukan melalui halaman Formulir Pendaftaran — atau oleh panitia bila pendaftaran Anda sudah diajukan.</p>
                <a href="{{ route('camaba.dashboard') }}" class="mt-2 inline-flex text-xs font-bold text-unmaris-blue hover:underline">Kembali ke Portal Camaba &rarr;</a>
            </div>
        @endif

        <div class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm sm:p-6">
            <h2 class="text-sm font-bold text-slate-900">Informasi Akun</h2>
            <form method="POST" action="{{ route('profile.update') }}" class="mt-4 space-y-4">
                @csrf
                @method('PATCH')
                <div class="grid gap-4 sm:grid-cols-2">
                    <div>
                        <label for="name" class="mb-1.5 block text-xs font-bold uppercase tracking-wide text-slate-500">Nama Lengkap</label>
                        <input id="name" name="name" type="text" value="{{ old('name', $user->name) }}" required
                               class="block w-full rounded-lg border border-slate-300 px-3 py-2.5 text-sm focus:border-unmaris-blue focus:outline-none focus:ring-1 focus:ring-unmaris-blue">
                        @error('name')<p class="mt-1 text-xs text-red-600">{{ $message }}</p>@enderror
                    </div>
                    <div>
                        <label for="nomor_hp" class="mb-1.5 block text-xs font-bold uppercase tracking-wide text-slate-500">Nomor HP</label>
                        <input id="nomor_hp" name="nomor_hp" type="tel" value="{{ old('nomor_hp', $user->nomor_hp) }}"
                               class="block w-full rounded-lg border border-slate-300 px-3 py-2.5 text-sm focus:border-unmaris-blue focus:outline-none focus:ring-1 focus:ring-unmaris-blue">
                        @error('nomor_hp')<p class="mt-1 text-xs text-red-600">{{ $message }}</p>@enderror
                    </div>
                </div>
                <div>
                    <label for="email" class="mb-1.5 block text-xs font-bold uppercase tracking-wide text-slate-500">Email</label>
                    <input id="email" name="email" type="email" value="{{ old('email', $user->email) }}" required
                           class="block w-full rounded-lg border border-slate-300 px-3 py-2.5 text-sm focus:border-unmaris-blue focus:outline-none focus:ring-1 focus:ring-unmaris-blue">
                    @error('email')<p class="mt-1 text-xs text-red-600">{{ $message }}</p>@enderror
                    <p class="mt-1 text-xs text-slate-500">Jika email diubah, Anda perlu memverifikasi alamat baru.</p>
                </div>
                <button type="submit" class="inline-flex min-h-[44px] items-center justify-center rounded-lg bg-unmaris-blue px-5 py-2.5 text-sm font-semibold text-white hover:bg-blue-900">Simpan Perubahan</button>
            </form>
        </div>

        <livewire:profile.whatsapp-verification />

        <div class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm sm:p-6">
            <h2 class="text-sm font-bold text-slate-900">Ubah Kata Sandi</h2>
            <form method="POST" action="{{ route('profile.password') }}" class="mt-4 space-y-4">
                @csrf
                @method('PUT')
                <div>
                    <label for="current_password" class="mb-1.5 block text-xs font-bold uppercase tracking-wide text-slate-500">Kata Sandi Saat Ini</label>
                    <input id="current_password" name="current_password" type="password" required autocomplete="current-password"
                           class="block w-full rounded-lg border border-slate-300 px-3 py-2.5 text-sm focus:border-unmaris-blue focus:outline-none focus:ring-1 focus:ring-unmaris-blue">
                    @error('current_password')<p class="mt-1 text-xs text-red-600">{{ $message }}</p>@enderror
                </div>
                <div class="grid gap-4 sm:grid-cols-2">
                    <div>
                        <label for="password" class="mb-1.5 block text-xs font-bold uppercase tracking-wide text-slate-500">Kata Sandi Baru</label>
                        <input id="password" name="password" type="password" required autocomplete="new-password"
                               class="block w-full rounded-lg border border-slate-300 px-3 py-2.5 text-sm focus:border-unmaris-blue focus:outline-none focus:ring-1 focus:ring-unmaris-blue">
                        @error('password')<p class="mt-1 text-xs text-red-600">{{ $message }}</p>@enderror
                    </div>
                    <div>
                        <label for="password_confirmation" class="mb-1.5 block text-xs font-bold uppercase tracking-wide text-slate-500">Ulangi Kata Sandi Baru</label>
                        <input id="password_confirmation" name="password_confirmation" type="password" required autocomplete="new-password"
                               class="block w-full rounded-lg border border-slate-300 px-3 py-2.5 text-sm focus:border-unmaris-blue focus:outline-none focus:ring-1 focus:ring-unmaris-blue">
                    </div>
                </div>
                <button type="submit" class="inline-flex min-h-[44px] items-center justify-center rounded-lg bg-unmaris-blue px-5 py-2.5 text-sm font-semibold text-white hover:bg-blue-900">Perbarui Kata Sandi</button>
            </form>
        </div>
    </div>
@endsection
