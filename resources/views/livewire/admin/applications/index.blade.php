<div class="adm-page">
    <x-admin.page-header title="Data Pendaftar" eyebrow="Penerimaan Mahasiswa Baru" subtitle="Kelola dan pantau seluruh pendaftaran pada periode penerimaan.">
        <x-slot:actions>
            <a href="{{ route('admin.dashboard') }}" class="adm-btn-secondary">
                <x-admin.icon name="home" class="h-4 w-4" /> Dashboard
            </a>
        </x-slot:actions>
    </x-admin.page-header>

    @if (session('status'))
        <x-admin.alert type="success">{{ session('status') }}</x-admin.alert>
    @endif

    <x-admin.card :padding="false">
        <div class="adm-toolbar">
            <div class="adm-filter sm:min-w-[240px] sm:flex-1">
                <label for="search" class="sr-only">Cari pendaftar</label>
                <div class="relative">
                    <span class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-3 text-slate-400">
                        <x-admin.icon name="search" class="h-4 w-4" />
                    </span>
                    <input id="search" type="search" wire:model.live.debounce.400ms="search" placeholder="Cari nama, email, atau nomor pendaftaran..."
                           class="adm-input pl-9">
                </div>
            </div>

            <div class="adm-filter sm:w-52">
                <label for="period" class="sr-only">Periode</label>
                <select id="period" wire:model.live="period" class="adm-select">
                    <option value="">Semua periode</option>
                    @foreach ($periods as $item)
                        <option value="{{ $item->id }}">{{ $item->name }}</option>
                    @endforeach
                </select>
            </div>

            <div class="adm-filter sm:w-52">
                <label for="status" class="sr-only">Status</label>
                <select id="status" wire:model.live="status" class="adm-select">
                    <option value="">Semua status</option>
                    @foreach ($statuses as $value => $label)
                        <option value="{{ $value }}">{{ $label }}</option>
                    @endforeach
                </select>
            </div>

            <div class="adm-filter sm:w-44">
                <label for="path" class="sr-only">Jalur masuk</label>
                <select id="path" wire:model.live="path" class="adm-select">
                    <option value="">Semua jalur</option>
                    @foreach ($paths as $item)
                        <option value="{{ $item->id }}">{{ $item->name }}</option>
                    @endforeach
                </select>
            </div>

            <div class="adm-filter sm:w-52">
                <label for="program" class="sr-only">Program studi</label>
                <select id="program" wire:model.live="program" class="adm-select">
                    <option value="">Semua program studi</option>
                    @foreach ($programs as $item)
                        <option value="{{ $item->id }}">{{ $item->name }}</option>
                    @endforeach
                </select>
            </div>

            <button type="button" wire:click="clearFilters" class="adm-btn-secondary">
                <x-admin.icon name="refresh" class="h-4 w-4" /> Reset
            </button>
        </div>

        @if ($applications->isEmpty())
            <x-admin.empty-state icon="users" title="Tidak ada pendaftar" description="Belum ada data yang cocok dengan filter. Ubah filter atau tunggu pendaftaran masuk." />
        @else
            <div class="hidden overflow-x-auto md:block">
                <table class="adm-table">
                    <thead class="adm-thead">
                        <tr>
                            <th class="adm-th">Pendaftar</th>
                            <th class="adm-th">No. Pendaftaran</th>
                            <th class="adm-th">Pilihan Program Studi</th>
                            <th class="adm-th">Jalur / Gelombang</th>
                            <th class="adm-th">Status</th>
                            <th class="adm-th text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 bg-white">
                        @foreach ($applications as $application)
                            <tr class="adm-tr" wire:key="application-{{ $application->id }}">
                                <td class="adm-td">
                                    <div class="flex items-center gap-3">
                                        <x-admin.avatar :name="$application->user?->name ?? '?'" size="sm" />
                                        <div class="min-w-0">
                                            <p class="truncate font-semibold text-slate-900">{{ $application->user?->name ?? '-' }}</p>
                                            <p class="truncate text-xs text-slate-500">{{ $application->user?->email }}</p>
                                        </div>
                                    </div>
                                </td>
                                <td class="adm-td">
                                    <span class="font-mono text-xs font-semibold">{{ $application->registration_number ?? '—' }}</span>
                                    <p class="mt-0.5 text-[11px] text-slate-400">{{ $application->created_at?->translatedFormat('d M Y') }}</p>
                                </td>
                                <td class="adm-td">
                                    <p class="font-medium text-slate-800">{{ $application->firstChoice?->name ?? '-' }}</p>
                                    @if ($application->secondChoice)
                                        <p class="text-xs text-slate-500">Cadangan: {{ $application->secondChoice->name }}</p>
                                    @endif
                                </td>
                                <td class="adm-td">
                                    <p class="text-sm text-slate-700">{{ $application->admissionPath?->name ?? '-' }}</p>
                                    <p class="text-xs text-slate-500">{{ $application->admissionWave?->name ?? 'Tanpa gelombang' }}</p>
                                </td>
                                <td class="adm-td">
                                    <div class="flex flex-col items-start gap-1">
                                        <x-admin.badge :tone="$application->status->tone()" dot>{{ $application->status->label() }}</x-admin.badge>
                                        @if ($application->payment)
                                            <span class="text-[11px] text-slate-400">Bayar: {{ $application->payment->status->label() }}</span>
                                        @endif
                                    </div>
                                </td>
                                <td class="adm-td text-right">
                                    <a href="{{ route('admin.applications.show', $application) }}" class="adm-btn-secondary adm-btn-sm">
                                        <x-admin.icon name="eye" class="h-3.5 w-3.5" /> Detail
                                    </a>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            <div class="divide-y divide-slate-100 md:hidden">
                @foreach ($applications as $application)
                    <a href="{{ route('admin.applications.show', $application) }}" class="block px-4 py-4" wire:key="application-mobile-{{ $application->id }}">
                        <div class="flex items-start justify-between gap-3">
                            <div class="min-w-0">
                                <p class="truncate text-sm font-semibold text-slate-900">{{ $application->user?->name ?? '-' }}</p>
                                <p class="truncate text-xs text-slate-500">{{ $application->registration_number ?? 'Belum diajukan' }}</p>
                            </div>
                            <x-admin.badge :tone="$application->status->tone()" dot>{{ $application->status->label() }}</x-admin.badge>
                        </div>
                        <p class="mt-2 text-xs text-slate-600">{{ $application->firstChoice?->name ?? '-' }} · {{ $application->admissionPath?->name ?? '-' }}</p>
                    </a>
                @endforeach
            </div>

            <div class="flex flex-wrap items-center justify-between gap-3 border-t border-slate-100 px-4 py-3">
                @include('livewire.admin.partials.per-page-select')
                {{ $applications->links() }}
            </div>
        @endif
    </x-admin.card>
</div>
