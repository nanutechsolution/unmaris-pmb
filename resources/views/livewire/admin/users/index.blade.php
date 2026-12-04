<div class="adm-page">
    <x-admin.page-header title="Manajemen Pengguna" eyebrow="Sistem" subtitle="Kelola akun petugas dan calon mahasiswa pada tahun akademik terpilih.">
        <x-slot:actions>
            <button type="button" wire:click="create" class="adm-btn-primary">
                <x-admin.icon name="user-plus" class="h-4 w-4" /> Tambah Petugas
            </button>
        </x-slot:actions>
    </x-admin.page-header>

    @if (session('status'))
        <x-admin.alert type="success">{{ session('status') }}</x-admin.alert>
    @endif
    @error('action') <x-admin.alert type="warning">{{ $message }}</x-admin.alert> @enderror

    <x-admin.card :padding="false">
        <div class="adm-toolbar">
            <div class="adm-filter sm:min-w-[240px] sm:flex-1">
                <div class="relative">
                    <span class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-3 text-slate-400"><x-admin.icon name="search" class="h-4 w-4" /></span>
                    <input type="search" wire:model.live.debounce.400ms="search" placeholder="Cari nama atau email..." class="adm-input pl-9">
                </div>
            </div>
            <div class="adm-filter sm:w-52">
                <label for="academic-year" class="sr-only">Tahun Akademik</label>
                <select id="academic-year" wire:model.live="academic_year" class="adm-select">
                    <option value="">Semua tahun akademik</option>
                    @foreach ($academicYears as $year)
                        <option value="{{ $year->id }}">{{ $year->name }}</option>
                    @endforeach
                </select>
            </div>
            <div class="adm-filter sm:w-52">
                <select wire:model.live="role" class="adm-select">
                    <option value="">Semua peran</option>
                    @foreach (\App\Enums\Role::options() as $value => $label)
                        <option value="{{ $value }}">{{ $label }}</option>
                    @endforeach
                </select>
            </div>
            <div class="adm-filter sm:w-40">
                <select wire:model.live="active" class="adm-select">
                    <option value="">Semua status</option>
                    <option value="1">Aktif</option>
                    <option value="0">Nonaktif</option>
                </select>
            </div>
        </div>

        @if ($users->isEmpty())
            <x-admin.empty-state icon="users" title="Tidak ada pengguna" description="Belum ada akun yang cocok dengan filter." />
        @else
            <div class="divide-y divide-slate-100">
                @foreach ($users as $user)
                    <div class="flex flex-col gap-3 px-5 py-4 lg:flex-row lg:items-center" wire:key="user-{{ $user->id }}">
                        <div class="flex min-w-0 flex-1 items-center gap-3">
                            <x-admin.avatar :name="$user->name" size="sm" />
                            <div class="min-w-0">
                                <div class="flex flex-wrap items-center gap-2">
                                    <p class="text-sm font-semibold text-slate-900">{{ $user->name }}</p>
                                    <x-admin.badge :tone="$user->is_active ? 'green' : 'slate'" dot>{{ $user->is_active ? 'Aktif' : 'Nonaktif' }}</x-admin.badge>
                                    @if ($user->id === auth()->id())
                                        <x-admin.badge tone="blue">Anda</x-admin.badge>
                                    @endif
                                </div>
                                <p class="truncate text-xs text-slate-500">{{ $user->email }}@if ($user->nomor_hp) · {{ $user->nomor_hp }}@endif</p>
                            </div>
                        </div>

                        <div class="flex flex-wrap items-center gap-2">
                            <select wire:change="updateRole({{ $user->id }}, $event.target.value)"
                                    class="adm-select adm-select-sm w-44 text-xs" @disabled($user->id === auth()->id() || $user->role === \App\Enums\Role::Camaba)>
                                @foreach ($roles as $value => $label)
                                    <option value="{{ $value }}" @selected($user->role->value === $value)>{{ $label }}</option>
                                @endforeach
                            </select>
                            <button type="button" wire:click="sendResetLink({{ $user->id }})" class="adm-btn-ghost adm-btn-sm">Reset Sandi</button>
                            @if ($user->id !== auth()->id())
                                <button type="button" wire:click="toggleActive({{ $user->id }})" class="adm-btn-secondary adm-btn-sm">{{ $user->is_active ? 'Nonaktifkan' : 'Aktifkan' }}</button>
                            @endif
                        </div>
                    </div>
                @endforeach
            </div>
            <div class="border-t border-slate-100 px-4 py-3">{{ $users->links() }}</div>
        @endif
    </x-admin.card>

    @if ($showForm)
        <div class="fixed inset-0 z-50 flex items-end justify-center bg-slate-900/60 p-0 backdrop-blur-sm sm:items-center sm:p-4">
            <div class="max-h-[92vh] w-full max-w-lg overflow-y-auto rounded-t-2xl bg-white shadow-2xl sm:rounded-2xl">
                <div class="flex items-start justify-between gap-3 border-b border-slate-100 px-5 py-4">
                    <h2 class="text-sm font-bold text-slate-900">Tambah Petugas</h2>
                    <button type="button" wire:click="$set('showForm', false)" class="adm-btn-icon" aria-label="Tutup"><x-admin.icon name="x" class="h-5 w-5" /></button>
                </div>
                <div class="grid gap-4 px-5 py-4 sm:grid-cols-2">
                    <div class="sm:col-span-2">
                        <label class="adm-label" for="u-name">Nama Lengkap</label>
                        <input id="u-name" type="text" wire:model="form.name" class="adm-input">
                        @error('form.name') <span class="adm-error">{{ $message }}</span> @enderror
                    </div>
                    <div class="sm:col-span-2">
                        <label class="adm-label" for="u-email">Email</label>
                        <input id="u-email" type="email" wire:model="form.email" class="adm-input">
                        @error('form.email') <span class="adm-error">{{ $message }}</span> @enderror
                    </div>
                    <div>
                        <label class="adm-label" for="u-phone">Nomor HP</label>
                        <input id="u-phone" type="text" wire:model="form.nomor_hp" class="adm-input" placeholder="08xxxxxxxxxx">
                        @error('form.nomor_hp') <span class="adm-error">{{ $message }}</span> @enderror
                    </div>
                    <div>
                        <label class="adm-label" for="u-role">Peran</label>
                        <select id="u-role" wire:model="form.role" class="adm-select">
                            @foreach ($roles as $value => $label)
                                <option value="{{ $value }}">{{ $label }}</option>
                            @endforeach
                        </select>
                        @error('form.role') <span class="adm-error">{{ $message }}</span> @enderror
                    </div>
                    <div>
                        <label class="adm-label" for="u-password">Kata Sandi</label>
                        <input id="u-password" type="password" wire:model="form.password" class="adm-input" autocomplete="new-password">
                        @error('form.password') <span class="adm-error">{{ $message }}</span> @enderror
                    </div>
                    <div>
                        <label class="adm-label" for="u-password-confirm">Konfirmasi Kata Sandi</label>
                        <input id="u-password-confirm" type="password" wire:model="form.password_confirmation" class="adm-input" autocomplete="new-password">
                    </div>
                </div>
                <div class="flex flex-col-reverse gap-2 border-t border-slate-100 px-5 py-4 sm:flex-row sm:justify-end">
                    <button type="button" wire:click="$set('showForm', false)" class="adm-btn-secondary">Batal</button>
                    <button type="button" wire:click="save" wire:loading.attr="disabled" class="adm-btn-primary">Buat Akun</button>
                </div>
            </div>
        </div>
    @endif
</div>
