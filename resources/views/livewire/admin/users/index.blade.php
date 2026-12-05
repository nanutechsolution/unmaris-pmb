<div class="adm-page">
    <x-admin.page-header title="Manajemen Pengguna" eyebrow="Sistem" subtitle="Kelola akun petugas, role ganda, data scope, dan masa akses pada tahun akademik terpilih.">
        <x-slot:actions>
            @can('users.create')
                <button type="button" wire:click="create" class="adm-btn-primary">
                    <x-admin.icon name="user-plus" class="h-4 w-4" /> Tambah Petugas
                </button>
            @endcan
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
                        <div class="flex min-w-0 flex-1 items-start gap-3">
                            <x-admin.avatar :name="$user->name" size="sm" />
                            <div class="min-w-0">
                                <div class="flex flex-wrap items-center gap-2">
                                    <p class="text-sm font-semibold text-slate-900">{{ $user->name }}</p>
                                    <x-admin.badge :tone="$user->is_active ? 'green' : 'slate'" dot>{{ $user->is_active ? 'Aktif' : 'Nonaktif' }}</x-admin.badge>
                                    @if ($user->user_type === \App\Enums\UserType::External)
                                        <x-admin.badge tone="yellow">Eksternal</x-admin.badge>
                                    @endif
                                    @if ($user->access_expires_at)
                                        <x-admin.badge tone="{{ $user->accountExpired() ? 'red' : 'slate' }}">Akses s.d. {{ $user->access_expires_at->format('d/m/Y') }}</x-admin.badge>
                                    @endif
                                    @if ($user->id === auth()->id())
                                        <x-admin.badge tone="blue">Anda</x-admin.badge>
                                    @endif
                                </div>
                                <p class="truncate text-xs text-slate-500">{{ $user->email }}@if ($user->nomor_hp) · {{ $user->nomor_hp }}@endif</p>
                                <div class="mt-1 flex flex-wrap items-center gap-1">
                                    @forelse ($user->roles as $assignedRole)
                                        <span class="rounded-full bg-slate-100 px-2 py-0.5 text-[10px] font-semibold text-slate-600">{{ $assignedRole->displayName() }}</span>
                                    @empty
                                        <span class="text-[10px] font-medium text-amber-600">Belum memiliki role baru</span>
                                    @endforelse
                                    <span class="text-[10px] text-slate-400">&middot; {{ $user->scope_mode === 'all' ? 'Semua data' : 'Data terbatas' }}</span>
                                </div>
                            </div>
                        </div>

                        <div class="flex flex-wrap items-center gap-2">
                            @can('users.assign_roles')
                                <select wire:change="updateRole({{ $user->id }}, $event.target.value)"
                                        class="adm-select adm-select-sm w-44 text-xs" @disabled($user->id === auth()->id() || $user->role === \App\Enums\Role::Camaba || $user->role === \App\Enums\Role::External)>
                                    @foreach ($roles as $value => $label)
                                        <option value="{{ $value }}" @selected($user->role?->value === $value)>{{ $label }}</option>
                                    @endforeach
                                </select>
                            @endcan
                            @can('scopes.manage')
                                <button type="button" wire:click="openAccess({{ $user->id }})" class="adm-btn-ghost adm-btn-sm">Kelola Akses</button>
                            @endcan
                            @can('users.update')
                                <button type="button" wire:click="sendResetLink({{ $user->id }})" class="adm-btn-ghost adm-btn-sm">Reset Sandi</button>
                            @endcan
                            @if ($user->id !== auth()->id())
                                @can('users.deactivate')
                                    <button type="button" wire:click="toggleActive({{ $user->id }})" class="adm-btn-secondary adm-btn-sm">{{ $user->is_active ? 'Nonaktifkan' : 'Aktifkan' }}</button>
                                @endcan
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
            <div class="max-h-[92vh] w-full max-w-2xl overflow-y-auto rounded-t-2xl bg-white shadow-2xl sm:rounded-2xl">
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
                        <label class="adm-label" for="u-type">Tipe Akun</label>
                        <select id="u-type" wire:model="form.user_type" class="adm-select">
                            @foreach ($userTypes as $value => $label)
                                <option value="{{ $value }}">{{ $label }}</option>
                            @endforeach
                        </select>
                        @error('form.user_type') <span class="adm-error">{{ $message }}</span> @enderror
                    </div>
                    <div>
                        <label class="adm-label" for="u-role">Peran Lama</label>
                        <select id="u-role" wire:model="form.role" class="adm-select">
                            @foreach ($roles as $value => $label)
                                <option value="{{ $value }}">{{ $label }}</option>
                            @endforeach
                        </select>
                        @error('form.role') <span class="adm-error">{{ $message }}</span> @enderror
                    </div>
                    <div>
                        <label class="adm-label" for="u-unit">Unit / Institusi</label>
                        <input id="u-unit" type="text" wire:model="form.unit_name" class="adm-input" placeholder="Contoh: BAAK / PDDikti">
                        @error('form.unit_name') <span class="adm-error">{{ $message }}</span> @enderror
                    </div>
                    <div>
                        <label class="adm-label" for="u-expiry">Akses Berakhir</label>
                        <input id="u-expiry" type="date" wire:model="form.access_expires_at" class="adm-input">
                        @error('form.access_expires_at') <span class="adm-error">{{ $message }}</span> @enderror
                    </div>
                    <div>
                        <label class="adm-label" for="u-scope">Mode Data</label>
                        <select id="u-scope" wire:model="form.scope_mode" class="adm-select">
                            <option value="all">Semua data</option>
                            <option value="scoped">Terbatas (data scope / penugasan)</option>
                        </select>
                        @error('form.scope_mode') <span class="adm-error">{{ $message }}</span> @enderror
                    </div>
                    <div class="sm:col-span-2">
                        <label class="adm-label">Role (boleh lebih dari satu)</label>
                        <div class="grid gap-2 sm:grid-cols-2">
                            @foreach ($staffRoles as $roleModel)
                                <label class="flex items-center gap-2 rounded-lg border border-slate-200 px-3 py-2 text-xs text-slate-600">
                                    <input type="checkbox" wire:model="form.roles" value="{{ $roleModel->name }}" class="rounded border-slate-300">
                                    <span>{{ $roleModel->displayName() }}</span>
                                </label>
                            @endforeach
                        </div>
                        @error('form.roles') <span class="adm-error">{{ $message }}</span> @enderror
                        @error('form.roles.*') <span class="adm-error">{{ $message }}</span> @enderror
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

    @if ($showAccess && $accessUserId)
        <div class="fixed inset-0 z-50 flex items-end justify-center bg-slate-900/60 p-0 backdrop-blur-sm sm:items-center sm:p-4">
            <div class="max-h-[92vh] w-full max-w-3xl overflow-y-auto rounded-t-2xl bg-white shadow-2xl sm:rounded-2xl">
                <div class="flex items-start justify-between gap-3 border-b border-slate-100 px-5 py-4">
                    <h2 class="text-sm font-bold text-slate-900">Kelola Akses Pengguna</h2>
                    <button type="button" wire:click="closeAccess" class="adm-btn-icon" aria-label="Tutup"><x-admin.icon name="x" class="h-5 w-5" /></button>
                </div>

                <div class="grid gap-4 px-5 py-4 sm:grid-cols-2">
                    <div>
                        <label class="adm-label" for="acc-type">Tipe Akun</label>
                        <select id="acc-type" wire:model="accessForm.user_type" class="adm-select">
                            @foreach ($userTypes as $value => $label)
                                <option value="{{ $value }}">{{ $label }}</option>
                            @endforeach
                        </select>
                        @error('accessForm.user_type') <span class="adm-error">{{ $message }}</span> @enderror
                    </div>
                    <div>
                        <label class="adm-label" for="acc-unit">Unit / Institusi</label>
                        <input id="acc-unit" type="text" wire:model="accessForm.unit_name" class="adm-input">
                        @error('accessForm.unit_name') <span class="adm-error">{{ $message }}</span> @enderror
                    </div>
                    <div>
                        <label class="adm-label" for="acc-expiry">Akses Berakhir</label>
                        <input id="acc-expiry" type="date" wire:model="accessForm.access_expires_at" class="adm-input">
                        @error('accessForm.access_expires_at') <span class="adm-error">{{ $message }}</span> @enderror
                    </div>
                    <div>
                        <label class="adm-label" for="acc-scope-mode">Mode Data</label>
                        <select id="acc-scope-mode" wire:model="accessForm.scope_mode" class="adm-select">
                            <option value="all">Semua data</option>
                            <option value="scoped">Terbatas (data scope / penugasan)</option>
                        </select>
                        @error('accessForm.scope_mode') <span class="adm-error">{{ $message }}</span> @enderror
                    </div>
                </div>

                <div class="border-t border-slate-100 px-5 py-4">
                    <p class="mb-2 text-xs font-semibold uppercase tracking-wide text-slate-500">Role</p>
                    <div class="grid gap-2 sm:grid-cols-2">
                        @foreach ($staffRoles as $roleModel)
                            <label class="flex items-start gap-2 rounded-lg border border-slate-200 px-3 py-2 text-xs text-slate-600">
                                <input type="checkbox" wire:model="accessForm.roles" value="{{ $roleModel->name }}" class="mt-0.5 rounded border-slate-300">
                                <span>
                                    <span class="block font-semibold text-slate-700">{{ $roleModel->displayName() }}</span>
                                    <span class="text-[10px] text-slate-400">{{ $roleModel->description }}</span>
                                </span>
                            </label>
                        @endforeach
                    </div>
                    @error('accessForm.roles') <span class="adm-error">{{ $message }}</span> @enderror
                    @error('accessForm.roles.*') <span class="adm-error">{{ $message }}</span> @enderror
                </div>

                <div class="border-t border-slate-100 px-5 py-4">
                    <p class="mb-2 text-xs font-semibold uppercase tracking-wide text-slate-500">Data Scope</p>
                    <p class="mb-3 text-[11px] text-slate-500">Hanya berlaku saat mode data "Terbatas". Penugasan per pendaftaran tetap memberikan akses.</p>

                    <label class="mb-3 flex items-center gap-2 text-xs font-semibold text-slate-700">
                        <input type="checkbox" wire:model="accessForm.scopes" value="all" class="rounded border-slate-300">
                        Semua data
                    </label>

                    <div class="grid gap-4 sm:grid-cols-3">
                        <div>
                            <p class="mb-1 text-[11px] font-bold text-slate-600">Periode</p>
                            <div class="space-y-1">
                                @foreach ($periods as $period)
                                    <label class="flex items-center gap-2 text-[11px] text-slate-600">
                                        <input type="checkbox" wire:model="accessForm.scopes" value="period:{{ $period->id }}" class="rounded border-slate-300">
                                        {{ $period->name }}
                                    </label>
                                @endforeach
                            </div>
                        </div>
                        <div>
                            <p class="mb-1 text-[11px] font-bold text-slate-600">Gelombang</p>
                            <div class="space-y-1">
                                @foreach ($waves as $wave)
                                    <label class="flex items-center gap-2 text-[11px] text-slate-600">
                                        <input type="checkbox" wire:model="accessForm.scopes" value="wave:{{ $wave->id }}" class="rounded border-slate-300">
                                        {{ $wave->name }}
                                    </label>
                                @endforeach
                            </div>
                        </div>
                        <div>
                            <p class="mb-1 text-[11px] font-bold text-slate-600">Program Studi</p>
                            <div class="max-h-44 space-y-1 overflow-y-auto pr-1">
                                @foreach ($programs as $program)
                                    <label class="flex items-center gap-2 text-[11px] text-slate-600">
                                        <input type="checkbox" wire:model="accessForm.scopes" value="program:{{ $program->id }}" class="rounded border-slate-300">
                                        {{ $program->name }}
                                    </label>
                                @endforeach
                            </div>
                        </div>
                    </div>
                    @error('accessForm.scopes.*') <span class="adm-error">{{ $message }}</span> @enderror
                </div>

                <div class="flex flex-col-reverse gap-2 border-t border-slate-100 px-5 py-4 sm:flex-row sm:justify-end">
                    <button type="button" wire:click="closeAccess" class="adm-btn-secondary">Batal</button>
                    <button type="button" wire:click="saveAccess" wire:loading.attr="disabled" class="adm-btn-primary">Simpan Akses</button>
                </div>
            </div>
        </div>
    @endif
</div>
