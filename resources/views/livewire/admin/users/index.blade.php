<div class="adm-page">
    <x-admin.page-header title="Manajemen Petugas" eyebrow="Sistem" subtitle="Kelola akun petugas, role, cakupan data, dan masa akses dalam satu tempat.">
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
            <div class="adm-filter sm:w-56">
                <select wire:model.live="role" class="adm-select">
                    <option value="">Semua role petugas</option>
                    @foreach ($filterRoles as $filterRole)
                        <option value="{{ $filterRole->name }}">{{ $filterRole->displayName() }}</option>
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
            <x-admin.empty-state icon="users" title="Tidak ada akun" description="Belum ada akun yang cocok dengan filter." />
        @else
            <div class="divide-y divide-slate-100">
                @foreach ($users as $user)
                    @php
                        $isApplicant = $user->user_type === \App\Enums\UserType::Camaba;
                        $hasAllScope = $user->dataScopes->contains(fn ($scope) => $scope->scope_type === \App\Models\UserDataScope::TYPE_ALL);
                    @endphp
                    <div class="flex flex-col gap-3 px-5 py-4 lg:flex-row lg:items-center" wire:key="user-{{ $user->id }}">
                        <div class="flex min-w-0 flex-1 items-start gap-3">
                            <x-admin.avatar :name="$user->name" size="sm" />
                            <div class="min-w-0">
                                <div class="flex flex-wrap items-center gap-2">
                                    <p class="text-sm font-semibold text-slate-900">{{ $user->name }}</p>
                                    <x-admin.badge :tone="$user->is_active ? 'green' : 'slate'" dot>{{ $user->is_active ? 'Aktif' : 'Nonaktif' }}</x-admin.badge>
                                    @if ($isApplicant)
                                        <x-admin.badge tone="blue">Calon Mahasiswa</x-admin.badge>
                                    @elseif ($user->user_type === \App\Enums\UserType::External)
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
                                        <span class="text-[10px] font-medium text-slate-400">{{ $isApplicant ? 'Tanpa role petugas' : 'Belum memiliki role' }}</span>
                                    @endforelse
                                    @unless ($isApplicant)
                                        <span class="text-[10px] text-slate-400">
                                            &middot; {{ $hasAllScope ? 'Semua data' : ($user->dataScopes->count().' cakupan data') }}
                                        </span>
                                    @endunless
                                </div>
                            </div>
                        </div>

                        <div class="flex flex-wrap items-center gap-2">
                            <button type="button" wire:click="openDetail({{ $user->id }})" class="adm-btn-ghost adm-btn-sm">Detail</button>

                            @unless ($isApplicant)
                                @can('users.update')
                                    <button type="button" wire:click="edit({{ $user->id }})" class="adm-btn-secondary adm-btn-sm">Edit</button>
                                @endcan
                            @endunless

                            @if ($user->email_verified_at === null)
                                @can('users.update')
                                    <button type="button" wire:click="openConfirmVerify({{ $user->id }})" class="adm-btn-ghost adm-btn-sm">Verifikasi Email</button>
                                @endcan
                            @endif

                            @can('users.update')
                                <button type="button" wire:click="openConfirmReset({{ $user->id }})" class="adm-btn-ghost adm-btn-sm">Reset Sandi</button>
                            @endcan

                            @if ($user->id !== auth()->id())
                                @can('users.deactivate')
                                    <button type="button" wire:click="openConfirmToggle({{ $user->id }})" class="adm-btn-secondary adm-btn-sm">{{ $user->is_active ? 'Nonaktifkan' : 'Aktifkan' }}</button>
                                @endcan
                            @endif
                        </div>
                    </div>
                @endforeach
            </div>
            <div class="flex flex-wrap items-center justify-between gap-3 border-t border-slate-100 px-4 py-3">@include('livewire.admin.partials.per-page-select'){{ $users->links() }}</div>
        @endif
    </x-admin.card>

    @if ($showForm)
        <div class="fixed inset-0 z-50 flex items-end justify-center bg-slate-900/60 p-0 backdrop-blur-sm sm:items-center sm:p-4">
            <div class="max-h-[92vh] w-full max-w-3xl overflow-y-auto rounded-t-2xl bg-white shadow-2xl sm:rounded-2xl">
                <div class="flex items-start justify-between gap-3 border-b border-slate-100 px-5 py-4">
                    <div>
                        <h2 class="text-sm font-bold text-slate-900">{{ $editingId ? 'Edit Petugas' : 'Tambah Petugas' }}</h2>
                        <p class="mt-0.5 text-xs text-slate-500">{{ $editingId ? 'Perbarui identitas, role, atau cakupan data petugas.' : 'Buat akun petugas baru dan tentukan hak aksesnya.' }}</p>
                    </div>
                    <button type="button" wire:click="closeForm" class="adm-btn-icon" aria-label="Tutup"><x-admin.icon name="x" class="h-5 w-5" /></button>
                </div>

                @if ($errors->any())
                    <div class="px-5 pt-4">
                        <x-admin.alert type="danger">
                            <p class="font-semibold">Periksa kembali data berikut:</p>
                            <ul class="mt-1 list-disc space-y-0.5 pl-5">
                                @foreach ($errors->all() as $error)
                                    <li>{{ $error }}</li>
                                @endforeach
                            </ul>
                        </x-admin.alert>
                    </div>
                @endif

                <div class="space-y-6 px-5 py-4">
                    <section class="space-y-3">
                        <div>
                            <h3 class="text-xs font-bold uppercase tracking-wide text-slate-500">Identitas</h3>
                            <p class="text-[11px] text-slate-400">Nama dan kontak yang dipakai petugas untuk masuk.</p>
                        </div>
                        <div class="grid gap-4 sm:grid-cols-2">
                            <div class="sm:col-span-2">
                                <label class="adm-label" for="u-name">Nama Lengkap <span class="text-red-500">*</span></label>
                                <input id="u-name" type="text" wire:model="form.name" class="adm-input" autocomplete="name">
                                @error('form.name') <span class="adm-error">{{ $message }}</span> @enderror
                            </div>
                            <div>
                                <label class="adm-label" for="u-email">Email <span class="text-red-500">*</span></label>
                                <input id="u-email" type="email" wire:model="form.email" class="adm-input" autocomplete="email">
                                @error('form.email') <span class="adm-error">{{ $message }}</span> @enderror
                            </div>
                            <div>
                                <label class="adm-label" for="u-phone">Nomor HP / WhatsApp</label>
                                <input id="u-phone" type="text" wire:model="form.nomor_hp" class="adm-input" placeholder="08xxxxxxxxxx" inputmode="numeric">
                                @error('form.nomor_hp') <span class="adm-error">{{ $message }}</span> @enderror
                            </div>
                        </div>
                    </section>

                    <section class="space-y-3 border-t border-slate-100 pt-5">
                        <div>
                            <h3 class="text-xs font-bold uppercase tracking-wide text-slate-500">Akun & Masa Akses</h3>
                            <p class="text-[11px] text-slate-400">Tipe akun hanya menjelaskan asal petugas. Hak akses tetap ditentukan oleh role.</p>
                        </div>
                        <div class="grid gap-4 sm:grid-cols-2">
                            <div>
                                <label class="adm-label" for="u-type">Tipe Akun <span class="text-red-500">*</span></label>
                                <select id="u-type" wire:model.live="form.user_type" class="adm-select">
                                    @foreach ($userTypes as $value => $label)
                                        <option value="{{ $value }}">{{ $label }}</option>
                                    @endforeach
                                </select>
                                @error('form.user_type') <span class="adm-error">{{ $message }}</span> @enderror
                            </div>
                            <div>
                                <label class="adm-label" for="u-unit">Unit / Institusi</label>
                                <input id="u-unit" type="text" wire:model="form.unit_name" class="adm-input" placeholder="Contoh: BAAK / PDDikti">
                                @error('form.unit_name') <span class="adm-error">{{ $message }}</span> @enderror
                            </div>
                            <div>
                                <label class="adm-label" for="u-expiry">
                                    Masa Akses Berakhir
                                    @if ($form['user_type'] === \App\Enums\UserType::External->value)
                                        <span class="text-red-500">*</span>
                                    @endif
                                </label>
                                <input id="u-expiry" type="date" wire:model="form.access_expires_at" class="adm-input">
                                <p class="mt-1 text-[11px] text-slate-400">
                                    {{ $form['user_type'] === \App\Enums\UserType::External->value ? 'Wajib diisi untuk akun eksternal.' : 'Kosongkan jika akses tidak dibatasi tanggal.' }}
                                </p>
                                @error('form.access_expires_at') <span class="adm-error">{{ $message }}</span> @enderror
                            </div>
                            <div>
                                <label class="adm-label" for="u-active">Status Akun</label>
                                <label class="mt-2 flex items-center gap-2 text-sm text-slate-700">
                                    <input id="u-active" type="checkbox" wire:model="form.is_active" class="rounded border-slate-300">
                                    Akun aktif dan dapat masuk
                                </label>
                                @error('form.is_active') <span class="adm-error">{{ $message }}</span> @enderror
                            </div>
                        </div>
                    </section>

                    <section class="space-y-3 border-t border-slate-100 pt-5">
                        <div>
                            <h3 class="text-xs font-bold uppercase tracking-wide text-slate-500">Role & Hak Akses <span class="text-red-500">*</span></h3>
                            <p class="text-[11px] text-slate-400">Pilih satu atau lebih role. Izin fitur mengikuti role yang dipilih.</p>
                        </div>
                        <div class="grid gap-2 sm:grid-cols-2">
                            @foreach ($staffRoles as $roleModel)
                                <label class="flex cursor-pointer items-start gap-2 rounded-lg border border-slate-200 px-3 py-2.5 text-xs text-slate-600 transition hover:border-slate-300 hover:bg-slate-50">
                                    <input type="checkbox" wire:model="form.roles" value="{{ $roleModel->name }}" class="mt-0.5 rounded border-slate-300">
                                    <span>
                                        <span class="block font-semibold text-slate-700">{{ $roleModel->displayName() }}</span>
                                        <span class="mt-0.5 block text-[11px] leading-snug text-slate-400">{{ $roleModel->description ?: 'Tidak ada deskripsi.' }}</span>
                                        <span class="mt-1 block text-[10px] font-medium text-slate-400">{{ $roleModel->permissions_count }} izin</span>
                                    </span>
                                </label>
                            @endforeach
                        </div>
                        @error('form.roles') <span class="adm-error">{{ $message }}</span> @enderror
                    </section>

                    <section class="space-y-3 border-t border-slate-100 pt-5">
                        <div>
                            <h3 class="text-xs font-bold uppercase tracking-wide text-slate-500">Cakupan Data <span class="text-red-500">*</span></h3>
                            <p class="text-[11px] text-slate-400">Tentukan pendaftaran yang dapat dilihat petugas. Penugasan per pendaftaran tetap memberikan akses.</p>
                        </div>

                        <label class="flex items-center gap-2 rounded-lg border border-slate-200 px-3 py-2.5 text-xs font-semibold text-slate-700">
                            <input type="checkbox" wire:model.live="form.scopes" value="all" class="rounded border-slate-300">
                            Semua data
                        </label>

                        @if (! in_array('all', $form['scopes'], true))
                            <div class="grid gap-4 sm:grid-cols-3">
                                <div>
                                    <p class="mb-1 text-[11px] font-bold text-slate-600">Periode</p>
                                    <div class="max-h-40 space-y-1 overflow-y-auto pr-1">
                                        @forelse ($periods as $period)
                                            <label class="flex items-center gap-2 text-[11px] text-slate-600">
                                                <input type="checkbox" wire:model.live="form.scopes" value="period:{{ $period->id }}" class="rounded border-slate-300">
                                                {{ $period->name }}
                                            </label>
                                        @empty
                                            <p class="text-[11px] text-slate-400">Belum ada periode.</p>
                                        @endforelse
                                    </div>
                                </div>
                                <div>
                                    <p class="mb-1 text-[11px] font-bold text-slate-600">Gelombang</p>
                                    <div class="max-h-40 space-y-1 overflow-y-auto pr-1">
                                        @forelse ($waves as $wave)
                                            <label class="flex items-center gap-2 text-[11px] text-slate-600">
                                                <input type="checkbox" wire:model.live="form.scopes" value="wave:{{ $wave->id }}" class="rounded border-slate-300">
                                                {{ $wave->name }}
                                            </label>
                                        @empty
                                            <p class="text-[11px] text-slate-400">Belum ada gelombang.</p>
                                        @endforelse
                                    </div>
                                </div>
                                <div>
                                    <p class="mb-1 text-[11px] font-bold text-slate-600">Program Studi</p>
                                    <div class="max-h-40 space-y-1 overflow-y-auto pr-1">
                                        @forelse ($programs as $program)
                                            <label class="flex items-center gap-2 text-[11px] text-slate-600">
                                                <input type="checkbox" wire:model.live="form.scopes" value="program:{{ $program->id }}" class="rounded border-slate-300">
                                                {{ $program->name }}
                                            </label>
                                        @empty
                                            <p class="text-[11px] text-slate-400">Belum ada program studi.</p>
                                        @endforelse
                                    </div>
                                </div>
                            </div>
                        @endif
                        @error('form.scopes') <span class="adm-error">{{ $message }}</span> @enderror
                    </section>

                    <section class="space-y-3 border-t border-slate-100 pt-5">
                        <div>
                            <h3 class="text-xs font-bold uppercase tracking-wide text-slate-500">Keamanan</h3>
                            <p class="text-[11px] text-slate-400">{{ $editingId ? 'Kosongkan kata sandi jika tidak ingin mengubahnya.' : 'Gunakan minimal 8 karakter, kombinasi huruf dan angka.' }}</p>
                        </div>
                        <div class="grid gap-4 sm:grid-cols-2">
                            <div>
                                <label class="adm-label" for="u-password">Kata Sandi @if (! $editingId) <span class="text-red-500">*</span> @endif</label>
                                <input id="u-password" type="password" wire:model="form.password" class="adm-input" autocomplete="new-password">
                                @error('form.password') <span class="adm-error">{{ $message }}</span> @enderror
                            </div>
                            <div>
                                <label class="adm-label" for="u-password-confirm">Konfirmasi Kata Sandi</label>
                                <input id="u-password-confirm" type="password" wire:model="form.password_confirmation" class="adm-input" autocomplete="new-password">
                            </div>
                        </div>
                    </section>
                </div>

                <div class="flex flex-col-reverse gap-2 border-t border-slate-100 px-5 py-4 sm:flex-row sm:justify-end">
                    <button type="button" wire:click="closeForm" class="adm-btn-secondary">Batal</button>
                    <button type="button" wire:click="save" wire:loading.attr="disabled" class="adm-btn-primary">
                        {{ $editingId ? 'Simpan Perubahan' : 'Buat Akun Petugas' }}
                    </button>
                </div>
            </div>
        </div>
    @endif

    @if ($showDetail && $detailUser)
        <div class="fixed inset-0 z-50 flex items-end justify-center bg-slate-900/60 p-0 backdrop-blur-sm sm:items-center sm:p-4">
            <div class="max-h-[92vh] w-full max-w-xl overflow-y-auto rounded-t-2xl bg-white shadow-2xl sm:rounded-2xl">
                <div class="flex items-start justify-between gap-3 border-b border-slate-100 px-5 py-4">
                    <div>
                        <h2 class="text-sm font-bold text-slate-900">Detail Petugas</h2>
                        <p class="mt-0.5 text-xs text-slate-500">Ringkasan akun dan hak akses.</p>
                    </div>
                    <button type="button" wire:click="closeDetail" class="adm-btn-icon" aria-label="Tutup"><x-admin.icon name="x" class="h-5 w-5" /></button>
                </div>

                <div class="space-y-4 px-5 py-4 text-sm">
                    <div class="flex items-center gap-3">
                        <x-admin.avatar :name="$detailUser->name" size="md" />
                        <div>
                            <p class="font-semibold text-slate-900">{{ $detailUser->name }}</p>
                            <p class="text-xs text-slate-500">{{ $detailUser->email }}</p>
                            <div class="mt-1 flex flex-wrap gap-1">
                                <x-admin.badge :tone="$detailUser->is_active ? 'green' : 'slate'" dot>{{ $detailUser->is_active ? 'Aktif' : 'Nonaktif' }}</x-admin.badge>
                                <x-admin.badge tone="slate">{{ $detailUser->user_type?->label() ?? 'Tanpa tipe' }}</x-admin.badge>
                            </div>
                        </div>
                    </div>

                    <dl class="grid gap-3 sm:grid-cols-2">
                        <div>
                            <dt class="text-[11px] font-semibold uppercase tracking-wide text-slate-400">Nomor HP</dt>
                            <dd class="mt-0.5 text-slate-700">{{ $detailUser->nomor_hp ?: '-' }}</dd>
                        </div>
                        <div>
                            <dt class="text-[11px] font-semibold uppercase tracking-wide text-slate-400">Unit / Institusi</dt>
                            <dd class="mt-0.5 text-slate-700">{{ $detailUser->unit_name ?: '-' }}</dd>
                        </div>
                        <div>
                            <dt class="text-[11px] font-semibold uppercase tracking-wide text-slate-400">Masa Akses</dt>
                            <dd class="mt-0.5 text-slate-700">
                                {{ $detailUser->access_expires_at?->translatedFormat('d M Y') ?? 'Tidak dibatasi' }}
                                @if ($detailUser->accountExpired())
                                    <span class="text-red-600">(kedaluwarsa)</span>
                                @endif
                            </dd>
                        </div>
                        <div>
                            <dt class="text-[11px] font-semibold uppercase tracking-wide text-slate-400">Penugasan</dt>
                            <dd class="mt-0.5 text-slate-700">{{ $detailUser->staff_assignments_count }} tugas · {{ $detailUser->committee_memberships_count }} kepanitiaan</dd>
                        </div>
                    </dl>

                    <div>
                        <p class="text-[11px] font-semibold uppercase tracking-wide text-slate-400">Role</p>
                        <div class="mt-1 flex flex-wrap gap-1">
                            @forelse ($detailUser->roles as $roleModel)
                                <span class="rounded-full bg-slate-100 px-2 py-0.5 text-[10px] font-semibold text-slate-600">{{ $roleModel->displayName() }}</span>
                            @empty
                                <span class="text-xs text-slate-500">Belum memiliki role.</span>
                            @endforelse
                        </div>
                    </div>

                    <div>
                        <p class="text-[11px] font-semibold uppercase tracking-wide text-slate-400">Cakupan Data</p>
                        <div class="mt-1 flex flex-wrap gap-1">
                            @forelse ($detailUser->dataScopes as $scope)
                                <span class="rounded-full bg-slate-100 px-2 py-0.5 text-[10px] font-semibold text-slate-600">
                                    {{ $scope->scope_type === \App\Models\UserDataScope::TYPE_ALL ? 'Semua data' : ucfirst($scope->scope_type).' #'.$scope->scope_id }}
                                </span>
                            @empty
                                <span class="text-xs text-slate-500">Hanya melalui penugasan.</span>
                            @endforelse
                        </div>
                    </div>
                </div>

                <div class="flex justify-end border-t border-slate-100 px-5 py-4">
                    <button type="button" wire:click="closeDetail" class="adm-btn-secondary">Tutup</button>
                </div>
            </div>
        </div>
    @endif

    <x-admin.confirm-modal
        :show="$confirmingUserId !== null"
        :title="$confirmKind === 'verify'
            ? 'Verifikasi Email Manual'
            : ($confirmKind === 'reset' ? 'Kirim Email Reset Password' : ($confirmCurrentActive ? 'Nonaktifkan Akun' : 'Aktifkan Akun'))"
        :identity="$confirmName.' · '.$confirmEmail"
        :consequence="$confirmKind === 'verify'
            ? 'Alamat email akun ini akan ditandai terverifikasi tanpa menunggu pendaftar mengklik tautan email. Gunakan hanya setelah identitas pemilik email dipastikan. Tindakan ini tercatat di log audit.'
            : ($confirmKind === 'reset'
                ? 'Sistem akan mengirim email tautan reset kata sandi ke alamat email akun ini sesuai mekanisme yang berlaku.'
                : ($confirmCurrentActive
                    ? 'Akun ini tidak dapat masuk ke portal selama dinonaktifkan. Data dan riwayat akun tetap tersimpan.'
                    : 'Akun ini dapat kembali masuk ke portal sesuai role dan cakupan datanya.'))"
        :confirm-label="$confirmKind === 'verify'
            ? 'Verifikasi Email'
            : ($confirmKind === 'reset' ? 'Kirim Email Reset Password' : ($confirmCurrentActive ? 'Nonaktifkan Akun' : 'Aktifkan Akun'))"
        confirm-action="confirmAction"
        error-key="action" />
</div>
