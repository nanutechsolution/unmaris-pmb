<div class="adm-page">
    <x-admin.page-header title="Role & Izin" eyebrow="Sistem" subtitle="Kelola role dan tetapkan izin granular untuk setiap modul PMB.">
        <x-slot:actions>
            <button type="button" wire:click="create" class="adm-btn-primary">
                <x-admin.icon name="user-plus" class="h-4 w-4" /> Tambah Role
            </button>
        </x-slot:actions>
    </x-admin.page-header>

    @if (session('status'))
        <x-admin.alert type="success">{{ session('status') }}</x-admin.alert>
    @endif
    @error('action') <x-admin.alert type="warning">{{ $message }}</x-admin.alert> @enderror

    <x-admin.card :padding="false">
        <div class="divide-y divide-slate-100">
            @foreach ($roles as $role)
                <div class="flex flex-col gap-3 px-5 py-4 lg:flex-row lg:items-center" wire:key="role-{{ $role->id }}">
                    <div class="min-w-0 flex-1">
                        <div class="flex flex-wrap items-center gap-2">
                            <p class="text-sm font-semibold text-slate-900">{{ $role->displayName() }}</p>
                            <code class="rounded bg-slate-100 px-1.5 py-0.5 text-[11px] text-slate-500">{{ $role->name }}</code>
                            @if ($role->is_system)
                                <x-admin.badge tone="blue">Sistem</x-admin.badge>
                            @endif
                            <x-admin.badge :tone="$role->is_active ? 'green' : 'slate'" dot>{{ $role->is_active ? 'Aktif' : 'Nonaktif' }}</x-admin.badge>
                        </div>
                        <p class="mt-1 text-xs text-slate-500">{{ $role->description }}</p>
                        <p class="mt-1 text-[11px] font-medium text-slate-400">
                            {{ $role->permissions->count() }} izin &middot; {{ $role->users_count }} pengguna
                        </p>
                    </div>

                    <div class="flex flex-wrap items-center gap-2">
                        @can('roles.manage')
                            @unless ($role->name === 'super_admin')
                                <button type="button" wire:click="edit({{ $role->id }})" class="adm-btn-ghost adm-btn-sm">Edit</button>
                            @endunless
                            @unless ($role->is_system)
                                <button type="button" wire:click="openConfirmToggle({{ $role->id }})" class="adm-btn-secondary adm-btn-sm">{{ $role->is_active ? 'Nonaktifkan' : 'Aktifkan' }}</button>
                                <button type="button" wire:click="delete({{ $role->id }})" wire:confirm="Hapus role ini?" class="adm-btn-ghost adm-btn-sm text-red-600">Hapus</button>
                            @endunless
                        @endcan
                    </div>
                </div>
            @endforeach
        </div>
    </x-admin.card>

    @if ($showForm)
        <div class="fixed inset-0 z-50 flex items-end justify-center bg-slate-900/60 p-0 backdrop-blur-sm sm:items-center sm:p-4">
            <div class="max-h-[92vh] w-full max-w-3xl overflow-y-auto rounded-t-2xl bg-white shadow-2xl sm:rounded-2xl">
                <div class="flex items-start justify-between gap-3 border-b border-slate-100 px-5 py-4">
                    <h2 class="text-sm font-bold text-slate-900">{{ $editingId ? 'Edit Role' : 'Tambah Role' }}</h2>
                    <button type="button" wire:click="close" class="adm-btn-icon" aria-label="Tutup"><x-admin.icon name="x" class="h-5 w-5" /></button>
                </div>

                <div class="grid gap-4 px-5 py-4 sm:grid-cols-2">
                    <div>
                        <label class="adm-label" for="role-name">Nama Teknis</label>
                        <input id="role-name" type="text" wire:model="form.name" class="adm-input" @disabled($editingId !== null)>
                        @error('form.name') <span class="adm-error">{{ $message }}</span> @enderror
                    </div>
                    <div>
                        <label class="adm-label" for="role-label">Label</label>
                        <input id="role-label" type="text" wire:model="form.label" class="adm-input">
                        @error('form.label') <span class="adm-error">{{ $message }}</span> @enderror
                    </div>
                    <div class="sm:col-span-2">
                        <label class="adm-label" for="role-description">Deskripsi</label>
                        <textarea id="role-description" wire:model="form.description" class="adm-input" rows="2"></textarea>
                        @error('form.description') <span class="adm-error">{{ $message }}</span> @enderror
                    </div>
                    <label class="flex items-center gap-2 text-sm text-slate-700">
                        <input type="checkbox" wire:model="form.is_active" class="rounded border-slate-300">
                        Role aktif
                    </label>
                </div>

                <div class="space-y-4 border-t border-slate-100 px-5 py-4">
                    <p class="text-xs font-semibold uppercase tracking-wide text-slate-500">Izin</p>
                    @error('form.permissions.*') <span class="adm-error">{{ $message }}</span> @enderror

                    @foreach ($permissionGroups as $module => $group)
                        <div>
                            <p class="mb-2 text-xs font-bold text-slate-700">{{ $module }}</p>
                            <div class="grid gap-2 sm:grid-cols-2">
                                @foreach ($group as $permission)
                                    <label class="flex items-start gap-2 rounded-lg border border-slate-200 px-3 py-2 text-xs text-slate-600">
                                        <input type="checkbox" wire:model="form.permissions" value="{{ $permission->value }}" class="mt-0.5 rounded border-slate-300">
                                        <span>
                                            <span class="block font-semibold text-slate-700">{{ $permission->label() }}</span>
                                            <code class="text-[10px] text-slate-400">{{ $permission->value }}</code>
                                        </span>
                                    </label>
                                @endforeach
                            </div>
                        </div>
                    @endforeach
                </div>

                <div class="flex flex-col-reverse gap-2 border-t border-slate-100 px-5 py-4 sm:flex-row sm:justify-end">
                    <button type="button" wire:click="close" class="adm-btn-secondary">Batal</button>
                    <button type="button" wire:click="save" wire:loading.attr="disabled" class="adm-btn-primary">Simpan Role</button>
                </div>
            </div>
        </div>
    @endif

    <x-admin.confirm-modal
        :show="$confirmingRoleId !== null"
        :title="$confirmCurrentActive ? 'Nonaktifkan Role' : 'Aktifkan Role'"
        :identity="$confirmName"
        :consequence="$confirmCurrentActive
            ? 'Pengguna dengan role ini tidak lagi memperoleh permission dari role ini selama dinonaktifkan. Penugasan dan riwayat penggunaan role tetap tersimpan.'
            : 'Role ini dapat kembali diberikan kepada pengguna dan permission di dalamnya akan berlaku lagi.'"
        :confirm-label="$confirmCurrentActive ? 'Nonaktifkan Role' : 'Aktifkan Role'"
        confirm-action="confirmToggle"
        error-key="action" />
</div>
