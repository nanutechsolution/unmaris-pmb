<div class="adm-page">
    <x-admin.page-header title="Kepanitiaan" eyebrow="Master PMB" subtitle="Susun kepanitiaan untuk setiap tahun akademik. Jabatan kepanitiaan tidak mengubah peran atau hak akses akun.">
        <x-slot:actions>
            <button type="button" wire:click="openHistory" class="adm-btn-secondary">
                <x-admin.icon name="clock" class="h-4 w-4" /> Riwayat Pengguna
            </button>
            <button type="button" wire:click="create" class="adm-btn-primary">
                <x-admin.icon name="plus" class="h-4 w-4" /> Tambah Kepanitiaan
            </button>
        </x-slot:actions>
    </x-admin.page-header>

    @if (session('status'))
        <x-admin.alert type="success">{{ session('status') }}</x-admin.alert>
    @endif
    @error('action') <x-admin.alert type="warning">{{ $message }}</x-admin.alert> @enderror
    @error('duplicateForm.name') <x-admin.alert type="warning">{{ $message }}</x-admin.alert> @enderror
    @error('duplicateForm.academic_year_id') <x-admin.alert type="warning">{{ $message }}</x-admin.alert> @enderror

    <x-admin.card :padding="false">
        <div class="adm-toolbar">
            <div class="adm-filter sm:w-64">
                <label for="committee-year" class="sr-only">Tahun Akademik</label>
                <select id="committee-year" wire:model.live="academic_year" class="adm-select">
                    @foreach ($academicYears as $year)
                        <option value="{{ $year->id }}">{{ $year->name }}</option>
                    @endforeach
                </select>
            </div>
            <p class="text-xs text-slate-500 sm:ml-auto">
                Riwayat tahun sebelumnya tetap tersimpan. Pilih tahun akademik lain untuk melihat susunan lama.
            </p>
        </div>
    </x-admin.card>

    <div class="grid gap-6 xl:grid-cols-[0.95fr_1.05fr]">
        <x-admin.card title="Daftar Kepanitiaan" :padding="false">
            @if ($committees->isEmpty())
                <x-admin.empty-state icon="users" title="Belum ada kepanitiaan" description="Buat susunan kepanitiaan untuk tahun akademik yang dipilih." />
            @else
                <div class="divide-y divide-slate-100">
                    @foreach ($committees as $committee)
                        <div class="px-5 py-4" wire:key="committee-{{ $committee->id }}">
                            <div class="flex flex-wrap items-start justify-between gap-3">
                                <div class="min-w-0">
                                    <div class="flex flex-wrap items-center gap-2">
                                        <p class="text-sm font-semibold text-slate-900">{{ $committee->name }}</p>
                                        @if ($committee->isArchived())
                                            <x-admin.badge tone="yellow" dot>Arsip</x-admin.badge>
                                        @else
                                            <x-admin.badge :tone="$committee->is_active ? 'green' : 'slate'" dot>{{ $committee->is_active ? 'Aktif' : 'Draft' }}</x-admin.badge>
                                        @endif
                                        <x-admin.badge tone="blue">{{ $committee->academicYear?->name ?? '-' }}</x-admin.badge>
                                    </div>
                                    <p class="mt-0.5 text-xs text-slate-500">
                                        {{ $committee->active_members_count }} anggota aktif
                                        @if ($committee->members_count !== $committee->active_members_count)
                                            &middot; {{ $committee->members_count }} total penugasan
                                        @endif
                                    </p>
                                    @if ($committee->decree_number || $committee->decree_date)
                                        <p class="text-xs text-slate-500">
                                            SK: {{ $committee->decree_number ?: '-' }}
                                            @if ($committee->decree_date) &middot; {{ $committee->decree_date->translatedFormat('d M Y') }} @endif
                                        </p>
                                    @endif
                                    @if ($committee->isArchived())
                                        <p class="text-xs text-amber-700">
                                            Diarsipkan {{ $committee->archived_at?->translatedFormat('d M Y H:i') }}. Riwayat dan SK tetap tersimpan.
                                        </p>
                                    @endif
                                    @if ($committee->description)
                                        <p class="mt-1 line-clamp-2 text-xs text-slate-500">{{ $committee->description }}</p>
                                    @endif
                                </div>
                                <div class="flex shrink-0 flex-wrap justify-end gap-2">
                                    <button type="button" wire:click="selectCommittee({{ $committee->id }})" class="adm-btn-ghost adm-btn-sm">Kelola</button>
                                    @if (! $committee->isArchived())
                                        <button type="button" wire:click="edit({{ $committee->id }})" class="adm-btn-secondary adm-btn-sm">Edit</button>
                                        <button type="button" wire:click="openConfirmToggle({{ $committee->id }})" class="adm-btn-ghost adm-btn-sm">{{ $committee->is_active ? 'Nonaktifkan' : 'Aktifkan' }}</button>
                                        <button type="button" wire:click="archive({{ $committee->id }})" wire:confirm="Arsipkan kepanitiaan ini? Data dan riwayat tetap tersimpan." class="adm-btn-secondary adm-btn-sm">Arsipkan</button>
                                    @else
                                        <button type="button" wire:click="unarchive({{ $committee->id }})" wire:confirm="Batalkan arsip kepanitiaan ini? Status akan kembali menjadi draft." class="adm-btn-secondary adm-btn-sm">Buka Arsip</button>
                                    @endif
                                    @if ($committee->members_count === 0 && $committee->decrees_count === 0 && ! $committee->is_active && ! $committee->isArchived())
                                        <button type="button" wire:click="delete({{ $committee->id }})" wire:confirm="Hapus draft kepanitiaan ini?" class="adm-btn-danger-soft adm-btn-sm">Hapus</button>
                                    @endif
                                </div>
                            </div>
                        </div>
                    @endforeach
                </div>
            @endif
        </x-admin.card>

        <div class="space-y-6">
            @if ($selectedCommittee)
                <x-admin.card :title="$selectedCommittee->name" :subtitle="($selectedCommittee->academicYear?->name ?? '-').' · Susunan anggota dan jabatan.'" :padding="false">
                    <x-slot:actions>
                        @if (! $selectedCommittee->isArchived())
                            <button type="button" wire:click="openDecree" class="adm-btn-secondary adm-btn-sm">
                                <x-admin.icon name="printer" class="h-4 w-4" /> Terbitkan SK
                            </button>
                            <button type="button" wire:click="edit({{ $selectedCommittee->id }})" class="adm-btn-secondary adm-btn-sm">Edit</button>
                            <button type="button" wire:click="openDuplicate" class="adm-btn-ghost adm-btn-sm">Duplikasi</button>
                            <button type="button" wire:click="archive({{ $selectedCommittee->id }})" wire:confirm="Arsipkan kepanitiaan ini? Data dan riwayat tetap tersimpan." class="adm-btn-ghost adm-btn-sm">Arsipkan</button>
                        @else
                            <button type="button" wire:click="unarchive({{ $selectedCommittee->id }})" wire:confirm="Batalkan arsip kepanitiaan ini? Status akan kembali menjadi draft." class="adm-btn-secondary adm-btn-sm">Buka Arsip</button>
                        @endif
                    </x-slot:actions>

                    <div class="flex flex-wrap items-center gap-2 border-b border-slate-100 px-5 py-3">
                        @if ($selectedCommittee->isArchived())
                            <x-admin.badge tone="yellow" dot>Arsip</x-admin.badge>
                        @else
                            <x-admin.badge :tone="$selectedCommittee->is_active ? 'green' : 'slate'" dot>{{ $selectedCommittee->is_active ? 'Aktif' : 'Draft' }}</x-admin.badge>
                        @endif
                        <span class="text-xs text-slate-500">{{ $selectedCommittee->activeMembers->count() }} anggota aktif</span>
                        @if ($selectedCommittee->decree_number)
                            <span class="text-xs text-slate-500">· SK {{ $selectedCommittee->decree_number }}</span>
                        @endif
                        @if ($selectedCommittee->isArchived())
                            <span class="text-xs text-amber-700">Read-only. Batalkan arsip untuk mengubah susunan.</span>
                        @endif
                    </div>

                    @if ($selectedCommittee->members->isEmpty())
                        <x-admin.empty-state icon="users" title="Belum ada anggota" description="Tambahkan akun pengguna yang sudah tersedia sebagai anggota kepanitiaan." />
                    @else
                        <div class="divide-y divide-slate-100">
                            @foreach ($selectedCommittee->members as $member)
                                <div class="px-5 py-4" wire:key="member-{{ $member->id }}">
                                    <div class="flex flex-wrap items-start justify-between gap-3">
                                        <div class="flex min-w-0 items-center gap-3">
                                            <x-admin.avatar :name="$member->user?->name ?? '?'" size="sm" />
                                            <div class="min-w-0">
                                                <div class="flex flex-wrap items-center gap-2">
                                                    <p class="text-sm font-semibold text-slate-900">{{ $member->user?->name ?? 'Akun dihapus' }}</p>
                                                    <x-admin.badge :tone="$member->position->tone()">{{ $member->position->label() }}</x-admin.badge>
                                                    <x-admin.badge :tone="$member->status->tone()" dot>{{ $member->status->label() }}</x-admin.badge>
                                                </div>
                                                <p class="truncate text-xs text-slate-500">
                                                    {{ $member->user?->email ?? '-' }}
                                                    @if ($member->user) &middot; {{ $member->user->displayRole() }} @endif
                                                </p>
                                                <p class="text-xs text-slate-500">
                                                    HP: {{ $member->user?->nomor_hp ?: 'belum diisi' }}
                                                    @if ($member->is_public_contact) &middot; tampil di kontak publik @endif
                                                </p>
                                                <p class="text-xs text-slate-500">
                                                    Mulai {{ $member->joined_at?->translatedFormat('d M Y') ?? '-' }}
                                                    @if ($member->ended_at) &middot; Berakhir {{ $member->ended_at->translatedFormat('d M Y') }} @endif
                                                </p>
                                            </div>
                                        </div>

                                        <div class="flex flex-wrap items-center gap-2">
                                            <select wire:change="updateMemberPosition({{ $member->id }}, $event.target.value)"
                                                    class="adm-select adm-select-sm w-40 text-xs"
                                                    @disabled(! $member->isActive() || $selectedCommittee->isArchived())>
                                                @foreach ($positions as $value => $label)
                                                    <option value="{{ $value }}" @selected($member->position->value === $value)>{{ $label }}</option>
                                                @endforeach
                                            </select>
                                            @if ($member->isActive() && ! $selectedCommittee->isArchived())
                                                <button type="button"
                                                        wire:click="openConfirmPublicContact({{ $member->id }})"
                                                        class="{{ $member->is_public_contact ? 'adm-btn-primary' : 'adm-btn-secondary' }} adm-btn-sm"
                                                        title="{{ $member->is_public_contact ? 'Sembunyikan dari halaman kontak publik' : 'Tampilkan di halaman kontak publik' }}">
                                                    {{ $member->is_public_contact ? 'Kontak Publik' : 'Jadikan Kontak Publik' }}
                                                </button>
                                                <button type="button" wire:click="endMember({{ $member->id }})" wire:confirm="Akhiri penugasan anggota ini? Riwayat tetap tersimpan." class="adm-btn-danger-soft adm-btn-sm">Akhiri</button>
                                            @elseif ($member->is_public_contact)
                                                <x-admin.badge tone="green">Kontak Publik</x-admin.badge>
                                            @endif
                                        </div>
                                    </div>
                                    @if ($member->notes)
                                        <p class="mt-2 text-xs text-slate-500">{{ $member->notes }}</p>
                                    @endif
                                </div>
                            @endforeach
                        </div>
                    @endif

                    @if ($selectedCommittee->decrees->isNotEmpty())
                        <div class="border-t border-slate-100 p-5">
                            <p class="text-xs font-bold uppercase tracking-wide text-slate-500">Riwayat SK</p>
                            <div class="mt-2 space-y-2">
                                @foreach ($selectedCommittee->decrees as $decree)
                                    <div class="flex flex-wrap items-center justify-between gap-2 rounded-lg border border-slate-200 px-3 py-2" wire:key="decree-{{ $decree->id }}">
                                        <div>
                                            <div class="flex flex-wrap items-center gap-2">
                                                <x-admin.badge :tone="$decree->type->tone()">{{ $decree->type->label() }}</x-admin.badge>
                                                <span class="text-xs font-semibold text-slate-800">{{ $decree->number }}</span>
                                                <span class="text-xs text-slate-500">{{ $decree->decree_date?->translatedFormat('d M Y') }}</span>
                                            </div>
                                            <p class="mt-0.5 text-xs text-slate-500">
                                                {{ count(data_get($decree->snapshot, 'members', [])) }} anggota aktif saat terbit
                                                @if ($decree->issued_at) &middot; diterbitkan {{ $decree->issued_at->translatedFormat('d M Y H:i') }} @endif
                                            </p>
                                            @if ($decree->notes)
                                                <p class="mt-0.5 text-xs text-slate-500">{{ $decree->notes }}</p>
                                            @endif
                                        </div>
                                        <a href="{{ route('admin.committees.decree', $decree) }}" target="_blank" class="adm-btn-secondary adm-btn-sm">
                                            <x-admin.icon name="printer" class="h-4 w-4" /> Unduh
                                        </a>
                                    </div>
                                @endforeach
                            </div>
                        </div>
                    @endif

                    @if ($selectedCommittee->isArchived())
                        <div class="border-t border-slate-100 p-5">
                            <p class="rounded-lg bg-amber-50 px-3 py-2 text-xs text-amber-800 ring-1 ring-inset ring-amber-600/20">
                                Kepanitiaan ini diarsipkan. Susunan anggota, jabatan, dan SK bersifat read-only agar riwayat tidak berubah.
                            </p>
                        </div>
                    @else
                        <div class="border-t border-slate-100 p-5">
                            <div class="space-y-3 rounded-lg border border-dashed border-slate-300 p-3">
                            <p class="text-xs font-bold uppercase tracking-wide text-slate-500">Tambah Anggota</p>

                            @error('memberForm.user_id') <x-admin.alert type="warning">{{ $message }}</x-admin.alert> @enderror
                            @error('memberForm.position') <x-admin.alert type="warning">{{ $message }}</x-admin.alert> @enderror

                            <div class="grid gap-3 sm:grid-cols-2">
                                <div class="sm:col-span-2">
                                    <label class="adm-label" for="member-user">Akun Pengguna</label>
                                    <select id="member-user" wire:model="memberForm.user_id" class="adm-select">
                                        <option value="">Pilih akun yang sudah tersedia...</option>
                                        @foreach ($availableUsers as $user)
                                            <option value="{{ $user->id }}">{{ $user->name }} — {{ $user->displayRole() }} ({{ $user->email }})</option>
                                        @endforeach
                                    </select>
                                </div>
                                <div>
                                    <label class="adm-label" for="member-position">Jabatan</label>
                                    <select id="member-position" wire:model="memberForm.position" class="adm-select">
                                        @foreach ($positions as $value => $label)
                                            <option value="{{ $value }}">{{ $label }}</option>
                                        @endforeach
                                    </select>
                                </div>
                                <div>
                                    <label class="adm-label" for="member-joined">Tanggal Mulai</label>
                                    <input id="member-joined" type="date" wire:model="memberForm.joined_at" class="adm-input">
                                    @error('memberForm.joined_at') <span class="adm-error">{{ $message }}</span> @enderror
                                </div>
                                <div class="sm:col-span-2">
                                    <label class="adm-label" for="member-notes">Catatan</label>
                                    <textarea id="member-notes" rows="2" wire:model="memberForm.notes" class="adm-textarea" placeholder="Opsional"></textarea>
                                    @error('memberForm.notes') <span class="adm-error">{{ $message }}</span> @enderror
                                </div>
                            </div>
                            <button type="button" wire:click="addMember" wire:loading.attr="disabled" class="adm-btn-primary adm-btn-sm">Tambahkan Anggota</button>
                            </div>
                        </div>
                    @endif
                </x-admin.card>
            @else
                <x-admin.card title="Susunan Anggota">
                    <x-admin.empty-state icon="users" title="Pilih kepanitiaan" description="Pilih salah satu kepanitiaan untuk mengelola anggota, jabatan, dan status penugasan." />
                </x-admin.card>
            @endif
        </div>
    </div>

    @if ($showForm)
        <div class="fixed inset-0 z-50 flex items-end justify-center bg-slate-900/60 p-0 backdrop-blur-sm sm:items-center sm:p-4">
            <div class="max-h-[92vh] w-full max-w-lg overflow-y-auto rounded-t-2xl bg-white shadow-2xl sm:rounded-2xl">
                <div class="flex items-start justify-between gap-3 border-b border-slate-100 px-5 py-4">
                    <div>
                        <h2 class="text-sm font-bold text-slate-900">{{ $editingId ? 'Edit Kepanitiaan' : 'Tambah Kepanitiaan' }}</h2>
                        <p class="text-xs text-slate-500">Tahun Akademik {{ $academicYears->firstWhere('id', (int) $academic_year)?->name ?? '-' }}</p>
                    </div>
                    <button type="button" wire:click="closeCommitteeForm" class="adm-btn-icon" aria-label="Tutup"><x-admin.icon name="x" class="h-5 w-5" /></button>
                </div>
                <div class="grid gap-4 px-5 py-4 sm:grid-cols-2">
                    <div class="sm:col-span-2">
                        <label class="adm-label" for="committee-name">Nama Kepanitiaan</label>
                        <input id="committee-name" type="text" wire:model="form.name" class="adm-input" placeholder="contoh: Panitia Penerimaan Mahasiswa Baru">
                        @error('form.name') <span class="adm-error">{{ $message }}</span> @enderror
                    </div>
                    <div>
                        <label class="adm-label" for="committee-decree">Nomor SK</label>
                        <input id="committee-decree" type="text" wire:model="form.decree_number" class="adm-input" placeholder="Opsional">
                        @error('form.decree_number') <span class="adm-error">{{ $message }}</span> @enderror
                    </div>
                    <div>
                        <label class="adm-label" for="committee-decree-date">Tanggal SK</label>
                        <input id="committee-decree-date" type="date" wire:model="form.decree_date" class="adm-input">
                        @error('form.decree_date') <span class="adm-error">{{ $message }}</span> @enderror
                    </div>
                    <div class="sm:col-span-2">
                        <label class="adm-label" for="committee-description">Deskripsi</label>
                        <textarea id="committee-description" rows="3" wire:model="form.description" class="adm-textarea" placeholder="Opsional"></textarea>
                        @error('form.description') <span class="adm-error">{{ $message }}</span> @enderror
                    </div>
                    <label class="flex items-center gap-2 text-sm text-slate-700 sm:col-span-2">
                        <input type="checkbox" wire:model="form.is_active" class="adm-checkbox">
                        Tandai sebagai kepanitiaan aktif
                    </label>
                </div>
                <div class="flex flex-col-reverse gap-2 border-t border-slate-100 px-5 py-4 sm:flex-row sm:justify-end">
                    <button type="button" wire:click="closeCommitteeForm" class="adm-btn-secondary">Batal</button>
                    <button type="button" wire:click="save" wire:loading.attr="disabled" class="adm-btn-primary">Simpan</button>
                </div>
            </div>
        </div>
    @endif

    @if ($showDuplicate)
        <div class="fixed inset-0 z-50 flex items-end justify-center bg-slate-900/60 p-0 backdrop-blur-sm sm:items-center sm:p-4">
            <div class="max-h-[92vh] w-full max-w-lg overflow-y-auto rounded-t-2xl bg-white shadow-2xl sm:rounded-2xl">
                <div class="flex items-start justify-between gap-3 border-b border-slate-100 px-5 py-4">
                    <div>
                        <h2 class="text-sm font-bold text-slate-900">Duplikasi Kepanitiaan</h2>
                        <p class="text-xs text-slate-500">Hanya anggota aktif yang disalin. Kepanitiaan asal tidak berubah.</p>
                    </div>
                    <button type="button" wire:click="closeDuplicate" class="adm-btn-icon" aria-label="Tutup"><x-admin.icon name="x" class="h-5 w-5" /></button>
                </div>
                <div class="grid gap-4 px-5 py-4">
                    <div>
                        <label class="adm-label" for="duplicate-year">Tahun Akademik Tujuan</label>
                        <select id="duplicate-year" wire:model="duplicateForm.academic_year_id" class="adm-select">
                            <option value="">Pilih tahun akademik...</option>
                            @foreach ($academicYears as $year)
                                <option value="{{ $year->id }}">{{ $year->name }}</option>
                            @endforeach
                        </select>
                        @error('duplicateForm.academic_year_id') <span class="adm-error">{{ $message }}</span> @enderror
                    </div>
                    <div>
                        <label class="adm-label" for="duplicate-name">Nama Kepanitiaan Baru</label>
                        <input id="duplicate-name" type="text" wire:model="duplicateForm.name" class="adm-input">
                        @error('duplicateForm.name') <span class="adm-error">{{ $message }}</span> @enderror
                    </div>
                    <p class="rounded-lg bg-blue-50 px-3 py-2 text-xs text-blue-700 ring-1 ring-inset ring-blue-600/10">
                        Hasil duplikasi dibuat sebagai draft. Aktifkan setelah susunan anggota dan SK diperbarui.
                    </p>
                </div>
                <div class="flex flex-col-reverse gap-2 border-t border-slate-100 px-5 py-4 sm:flex-row sm:justify-end">
                    <button type="button" wire:click="closeDuplicate" class="adm-btn-secondary">Batal</button>
                    <button type="button" wire:click="duplicate" wire:loading.attr="disabled" class="adm-btn-primary">Duplikasi sebagai Draft</button>
                </div>
            </div>
        </div>
    @endif

    @if ($showHistory)
        <div class="fixed inset-0 z-50 flex items-end justify-center bg-slate-900/60 p-0 backdrop-blur-sm sm:items-center sm:p-4">
            <div class="max-h-[92vh] w-full max-w-2xl overflow-y-auto rounded-t-2xl bg-white shadow-2xl sm:rounded-2xl">
                <div class="flex items-start justify-between gap-3 border-b border-slate-100 px-5 py-4">
                    <div>
                        <h2 class="text-sm font-bold text-slate-900">Riwayat Kepanitiaan Pengguna</h2>
                        <p class="text-xs text-slate-500">Seluruh penugasan lintas tahun akademik, termasuk yang sudah berakhir.</p>
                    </div>
                    <button type="button" wire:click="closeHistory" class="adm-btn-icon" aria-label="Tutup"><x-admin.icon name="x" class="h-5 w-5" /></button>
                </div>
                <div class="space-y-4 px-5 py-4">
                    <div>
                        <label class="adm-label" for="history-user">Pilih Pengguna</label>
                        <select id="history-user" wire:model.live="historyUserId" class="adm-select">
                            <option value="">Pilih akun pengguna...</option>
                            @foreach ($availableUsers as $user)
                                <option value="{{ $user->id }}">{{ $user->name }} — {{ $user->displayRole() }} ({{ $user->email }})</option>
                            @endforeach
                        </select>
                    </div>

                    @if ($historyUserId === '')
                        <p class="rounded-lg border border-dashed border-slate-300 px-4 py-6 text-center text-sm text-slate-500">
                            Pilih pengguna untuk melihat riwayat kepanitiaannya.
                        </p>
                    @elseif ($historyMemberships->isEmpty())
                        <p class="rounded-lg border border-dashed border-slate-300 px-4 py-6 text-center text-sm text-slate-500">
                            Pengguna ini belum pernah memiliki penugasan kepanitiaan.
                        </p>
                    @else
                        <div class="space-y-2">
                            @foreach ($historyMemberships as $membership)
                                <div class="rounded-lg border border-slate-200 px-4 py-3" wire:key="history-{{ $membership->id }}">
                                    <div class="flex flex-wrap items-center gap-2">
                                        <p class="text-sm font-semibold text-slate-900">{{ $membership->committee?->name ?? '-' }}</p>
                                        <x-admin.badge tone="blue">{{ $membership->committee?->academicYear?->name ?? '-' }}</x-admin.badge>
                                        <x-admin.badge :tone="$membership->position->tone()">{{ $membership->position->label() }}</x-admin.badge>
                                        <x-admin.badge :tone="$membership->status->tone()" dot>{{ $membership->status->label() }}</x-admin.badge>
                                    </div>
                                    <p class="mt-1 text-xs text-slate-500">
                                        Mulai {{ $membership->joined_at?->translatedFormat('d M Y') ?? '-' }}
                                        @if ($membership->ended_at) &middot; Berakhir {{ $membership->ended_at->translatedFormat('d M Y') }} @endif
                                    </p>
                                    @if ($membership->notes)
                                        <p class="mt-1 text-xs text-slate-500">{{ $membership->notes }}</p>
                                    @endif
                                </div>
                            @endforeach
                        </div>
                    @endif
                </div>
                <div class="flex justify-end border-t border-slate-100 px-5 py-4">
                    <button type="button" wire:click="closeHistory" class="adm-btn-secondary">Tutup</button>
                </div>
            </div>
        </div>
    @endif

    @if ($showDecree)
        <div class="fixed inset-0 z-50 flex items-end justify-center bg-slate-900/60 p-0 backdrop-blur-sm sm:items-center sm:p-4">
            <div class="max-h-[92vh] w-full max-w-lg overflow-y-auto rounded-t-2xl bg-white shadow-2xl sm:rounded-2xl">
                <div class="flex items-start justify-between gap-3 border-b border-slate-100 px-5 py-4">
                    <div>
                        <h2 class="text-sm font-bold text-slate-900">Tetapkan SK Kepanitiaan</h2>
                        <p class="text-xs text-slate-500">Snapshot anggota aktif saat ini disimpan permanen dan tidak berubah oleh penyuntingan berikutnya.</p>
                    </div>
                    <button type="button" wire:click="closeDecree" class="adm-btn-icon" aria-label="Tutup"><x-admin.icon name="x" class="h-5 w-5" /></button>
                </div>
                <div class="grid gap-4 px-5 py-4 sm:grid-cols-2">
                    <div>
                        <label class="adm-label" for="decree-type">Jenis SK</label>
                        <select id="decree-type" wire:model="decreeForm.type" class="adm-select">
                            @foreach ($decreeTypes as $value => $label)
                                <option value="{{ $value }}">{{ $label }}</option>
                            @endforeach
                        </select>
                        @error('decreeForm.type') <span class="adm-error">{{ $message }}</span> @enderror
                    </div>
                    <div>
                        <label class="adm-label" for="decree-number">Nomor SK</label>
                        <input id="decree-number" type="text" wire:model="decreeForm.number" class="adm-input" placeholder="contoh: 001/SK/UNMARIS/2027">
                        @error('decreeForm.number') <span class="adm-error">{{ $message }}</span> @enderror
                    </div>
                    <div>
                        <label class="adm-label" for="decree-date">Tanggal SK</label>
                        <input id="decree-date" type="date" wire:model="decreeForm.decree_date" class="adm-input">
                        @error('decreeForm.decree_date') <span class="adm-error">{{ $message }}</span> @enderror
                    </div>
                    <div class="sm:col-span-2">
                        <label class="adm-label" for="decree-notes">Catatan</label>
                        <textarea id="decree-notes" rows="2" wire:model="decreeForm.notes" class="adm-textarea" placeholder="Opsional, misalnya dasar perubahan"></textarea>
                        @error('decreeForm.notes') <span class="adm-error">{{ $message }}</span> @enderror
                    </div>
                    <p class="rounded-lg bg-blue-50 px-3 py-2 text-xs text-blue-700 ring-1 ring-inset ring-blue-600/10 sm:col-span-2">
                        Hanya anggota berstatus aktif yang masuk ke dokumen. Anggota yang berhenti setelah SK terbit tidak mengubah dokumen lama.
                    </p>
                </div>
                <div class="flex flex-col-reverse gap-2 border-t border-slate-100 px-5 py-4 sm:flex-row sm:justify-end">
                    <button type="button" wire:click="closeDecree" class="adm-btn-secondary">Batal</button>
                    <button type="button" wire:click="issueDecree" wire:loading.attr="disabled" class="adm-btn-primary">Terbitkan SK</button>
                </div>
            </div>
        </div>
    @endif

    <x-admin.confirm-modal
        :show="$confirmingId !== null"
        :title="$confirmKind === 'public'
            ? ($confirmCurrentState ? 'Sembunyikan dari Kontak Publik' : 'Tampilkan sebagai Kontak Publik')
            : ($confirmCurrentState ? 'Nonaktifkan Kepanitiaan' : 'Aktifkan Kepanitiaan')"
        :identity="$confirmKind === 'public'
            ? $confirmName.' — kepanitiaan terpilih'
            : $confirmName"
        :consequence="$confirmKind === 'public'
            ? ($confirmCurrentState
                ? 'Informasi kontak anggota ini tidak lagi tampil pada halaman kontak publik.'
                : 'Nama dan informasi kontak anggota ini akan tampil pada halaman kontak publik.')
            : ($confirmCurrentState
                ? 'Kepanitiaan ini akan dinonaktifkan. Riwayat anggota tetap tersimpan.'
                : 'Kepanitiaan ini akan kembali aktif dan dapat dipilih untuk penugasan.')"
        :confirm-label="$confirmKind === 'public'
            ? ($confirmCurrentState ? 'Sembunyikan dari Kontak Publik' : 'Tampilkan sebagai Kontak Publik')
            : ($confirmCurrentState ? 'Nonaktifkan Kepanitiaan' : 'Aktifkan Kepanitiaan')"
        confirm-action="confirmAction"
        error-key="action" />
</div>
