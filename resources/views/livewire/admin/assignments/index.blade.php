<div class="adm-page">
    <x-admin.page-header title="Penugasan Petugas" eyebrow="Sistem" subtitle="Tetapkan petugas per pendaftaran untuk verifikasi, wawancara, ujian, dan seleksi.">
        <x-slot:actions>
            @can('assignments.manage')
                <button type="button" wire:click="create" class="adm-btn-primary">
                    <x-admin.icon name="user-plus" class="h-4 w-4" /> Tambah Penugasan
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
                    <input type="search" wire:model.live.debounce.400ms="search" placeholder="Cari petugas atau nomor pendaftaran..." class="adm-input pl-9">
                </div>
            </div>
            <div class="adm-filter sm:w-52">
                <select wire:model.live="task" class="adm-select">
                    <option value="">Semua tugas</option>
                    @foreach ($taskOptions as $value => $label)
                        <option value="{{ $value }}">{{ $label }}</option>
                    @endforeach
                </select>
            </div>
            <div class="adm-filter sm:w-44">
                <select wire:model.live="status" class="adm-select">
                    <option value="">Semua status</option>
                    @foreach ($statusOptions as $value => $label)
                        <option value="{{ $value }}">{{ $label }}</option>
                    @endforeach
                </select>
            </div>
        </div>

        @if ($assignments->isEmpty())
            <x-admin.empty-state icon="users" title="Belum ada penugasan" description="Tambahkan penugasan agar akses verifikasi dan penilaian lebih terarah." />
        @else
            <div class="divide-y divide-slate-100">
                @foreach ($assignments as $assignment)
                    <div class="flex flex-col gap-3 px-5 py-4 lg:flex-row lg:items-center" wire:key="assignment-{{ $assignment->id }}">
                        <div class="min-w-0 flex-1">
                            <div class="flex flex-wrap items-center gap-2">
                                <p class="text-sm font-semibold text-slate-900">{{ $assignment->user?->name ?? 'Petugas' }}</p>
                                <x-admin.badge tone="blue">{{ $assignment->task_type->label() }}</x-admin.badge>
                                <x-admin.badge :tone="$assignment->status->isOpen() ? 'green' : 'slate'" dot>{{ $assignment->status->label() }}</x-admin.badge>
                            </div>
                            <p class="mt-1 text-xs text-slate-500">
                                {{ $assignment->application?->registration_number ?? 'Pendaftaran #'.$assignment->application_id }}
                                &middot; {{ $assignment->application?->user?->name }}
                            </p>
                            @if ($assignment->due_at)
                                <p class="mt-0.5 text-[11px] font-medium text-slate-400">Tenggat {{ $assignment->due_at->format('d/m/Y') }}</p>
                            @endif
                            @if ($assignment->notes)
                                <p class="mt-1 text-xs text-slate-500">{{ $assignment->notes }}</p>
                            @endif
                        </div>

                        <div class="flex flex-wrap items-center gap-2">
                            @can('assignments.manage')
                                <select wire:model="statusDrafts.{{ $assignment->id }}" wire:change="openStatusConfirm({{ $assignment->id }})"
                                        class="adm-select adm-select-sm w-40 text-xs" aria-label="Ubah status penugasan">
                                    @foreach ($statusOptions as $value => $label)
                                        <option value="{{ $value }}">{{ $label }}</option>
                                    @endforeach
                                </select>
                                <button type="button" wire:click="edit({{ $assignment->id }})" class="adm-btn-ghost adm-btn-sm">Edit</button>
                            @endcan
                        </div>
                    </div>
                @endforeach
            </div>
            <div class="flex flex-wrap items-center justify-between gap-3 border-t border-slate-100 px-4 py-3">@include('livewire.admin.partials.per-page-select'){{ $assignments->links() }}</div>
        @endif
    </x-admin.card>

    @if ($showForm)
        <div class="fixed inset-0 z-50 flex items-end justify-center bg-slate-900/60 p-0 backdrop-blur-sm sm:items-center sm:p-4">
            <div class="max-h-[92vh] w-full max-w-lg overflow-y-auto rounded-t-2xl bg-white shadow-2xl sm:rounded-2xl">
                <div class="flex items-start justify-between gap-3 border-b border-slate-100 px-5 py-4">
                    <h2 class="text-sm font-bold text-slate-900">{{ $editingId ? 'Edit Penugasan' : 'Tambah Penugasan' }}</h2>
                    <button type="button" wire:click="close" class="adm-btn-icon" aria-label="Tutup"><x-admin.icon name="x" class="h-5 w-5" /></button>
                </div>
                <div class="grid gap-4 px-5 py-4 sm:grid-cols-2">
                    <div class="sm:col-span-2">
                        <label class="adm-label" for="a-user">Petugas</label>
                        <select id="a-user" wire:model="form.user_id" class="adm-select">
                            <option value="">Pilih petugas</option>
                            @foreach ($staff as $user)
                                <option value="{{ $user->id }}">{{ $user->name }} ({{ $user->email }})</option>
                            @endforeach
                        </select>
                        @error('form.user_id') <span class="adm-error">{{ $message }}</span> @enderror
                    </div>
                    <div class="sm:col-span-2">
                        <label class="adm-label" for="a-application-search">Cari Pendaftaran</label>
                        <input id="a-application-search" type="text" wire:model.live.debounce.300ms="applicationSearch" class="adm-input" placeholder="Cari nama, email, atau nomor pendaftaran…">
                        <p class="mt-1 text-[11px] text-slate-400">Menampilkan hingga 20 hasil terbaru yang cocok dalam cakupan Anda.</p>
                    </div>
                    <div class="sm:col-span-2">
                        <label class="adm-label" for="a-application">Pendaftaran</label>
                        <select id="a-application" wire:model="form.application_id" class="adm-select">
                            <option value="">Pilih pendaftaran</option>
                            @foreach ($applications as $application)
                                <option value="{{ $application->id }}">{{ $application->registration_number ?: '#'.$application->id }} — {{ $application->user?->name }}</option>
                            @endforeach
                        </select>
                        @error('form.application_id') <span class="adm-error">{{ $message }}</span> @enderror
                    </div>
                    <div>
                        <label class="adm-label" for="a-task">Jenis Tugas</label>
                        <select id="a-task" wire:model="form.task_type" class="adm-select">
                            @foreach ($taskOptions as $value => $label)
                                <option value="{{ $value }}">{{ $label }}</option>
                            @endforeach
                        </select>
                        @error('form.task_type') <span class="adm-error">{{ $message }}</span> @enderror
                    </div>
                    <div>
                        <label class="adm-label" for="a-due">Tenggat</label>
                        <input id="a-due" type="date" wire:model="form.due_at" class="adm-input">
                        @error('form.due_at') <span class="adm-error">{{ $message }}</span> @enderror
                    </div>
                    <div class="sm:col-span-2">
                        <label class="adm-label" for="a-notes">Catatan</label>
                        <textarea id="a-notes" wire:model="form.notes" class="adm-input" rows="2"></textarea>
                        @error('form.notes') <span class="adm-error">{{ $message }}</span> @enderror
                    </div>
                </div>
                <div class="flex flex-col-reverse gap-2 border-t border-slate-100 px-5 py-4 sm:flex-row sm:justify-end">
                    <button type="button" wire:click="close" class="adm-btn-secondary">Batal</button>
                    <button type="button" wire:click="save" wire:loading.attr="disabled" class="adm-btn-primary">Simpan Penugasan</button>
                </div>
            </div>
        </div>
    @endif

    <x-admin.confirm-modal
        :show="$confirmingAssignmentId !== null"
        title="Ubah Status Penugasan"
        :identity="$confirmingOfficerName.' · '.$confirmingTaskLabel.' · '.$confirmingApplicantLabel"
        :consequence="'Status penugasan akan berubah dari '.$confirmingFromLabel.' menjadi '.$pendingStatusLabel.' dan tercatat pada audit log.'"
        confirm-label="Simpan Perubahan Status"
        confirm-action="confirmStatusChange"
        error-key="action" />
</div>
