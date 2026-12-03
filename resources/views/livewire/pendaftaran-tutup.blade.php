<div class="mx-auto max-w-xl rounded-2xl border border-slate-200 bg-white p-8 text-center">
    <span class="mx-auto flex h-12 w-12 items-center justify-center rounded-full bg-slate-100 text-slate-600">
        <x-camaba.icon name="lock-closed" size="lg" />
    </span>

    <h1 class="mt-4 text-xl font-semibold text-slate-900">Pendaftaran ditutup</h1>
    <p class="mt-2 text-sm text-slate-600">
        Mohon maaf, saat ini tidak ada gelombang pendaftaran yang aktif.
        Silakan hubungi admin atau tunggu jadwal pendaftaran berikutnya.
    </p>

    <x-camaba.button :href="route('dashboard')" variant="secondary" class="mt-6">
        Kembali ke dashboard
    </x-camaba.button>
</div>
