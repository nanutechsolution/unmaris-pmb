<div class="adm-page">
    <x-admin.page-header title="Log Aktivitas" eyebrow="Sistem" subtitle="Jejak audit tindakan petugas dan perubahan status pendaftaran.">
        <x-slot:actions>
            <button type="button" wire:click="clearFilters" class="adm-btn-secondary">
                <x-admin.icon name="refresh" class="h-4 w-4" /> Reset Filter
            </button>
        </x-slot:actions>
    </x-admin.page-header>

    <x-admin.card :padding="false">
        <div class="adm-toolbar">
            <div class="adm-filter sm:min-w-[220px] sm:flex-1">
                <div class="relative">
                    <span class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-3 text-slate-400"><x-admin.icon name="search" class="h-4 w-4" /></span>
                    <input type="search" wire:model.live.debounce.400ms="search" placeholder="Cari aksi atau keterangan..." class="adm-input pl-9">
                </div>
            </div>
            <div class="adm-filter sm:w-52">
                <select wire:model.live="action" class="adm-select">
                    <option value="">Semua aksi</option>
                    @foreach ($actions as $item)
                        <option value="{{ $item }}">{{ $item }}</option>
                    @endforeach
                </select>
            </div>
            <div class="adm-filter sm:w-52">
                <select wire:model.live="userId" class="adm-select">
                    <option value="">Semua pengguna</option>
                    @foreach ($users as $user)
                        <option value="{{ $user->id }}">{{ $user->name }}</option>
                    @endforeach
                </select>
            </div>
            <div class="adm-filter sm:w-40">
                <input type="date" wire:model.live="dateFrom" class="adm-input" title="Dari tanggal">
            </div>
            <div class="adm-filter sm:w-40">
                <input type="date" wire:model.live="dateTo" class="adm-input" title="Sampai tanggal">
            </div>
        </div>

        @if ($logs->isEmpty())
            <x-admin.empty-state icon="clipboard" title="Belum ada log" description="Aktivitas akan tercatat otomatis saat petugas melakukan tindakan." />
        @else
            <div class="hidden overflow-x-auto md:block">
                <table class="adm-table">
                    <thead class="adm-thead">
                        <tr>
                            <th class="adm-th">Waktu</th>
                            <th class="adm-th">Pengguna</th>
                            <th class="adm-th">Aksi</th>
                            <th class="adm-th">Keterangan</th>
                            <th class="adm-th">Pendaftaran</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @foreach ($logs as $log)
                            <tr class="adm-tr" wire:key="log-{{ $log->id }}">
                                <td class="adm-td whitespace-nowrap text-xs text-slate-500">{{ $log->created_at?->translatedFormat('d M Y H:i') }}</td>
                                <td class="adm-td text-sm text-slate-700">{{ $log->user?->name ?? 'Sistem' }}</td>
                                <td class="adm-td"><x-admin.badge tone="slate">{{ $log->action }}</x-admin.badge></td>
                                <td class="adm-td max-w-md text-sm text-slate-600">{{ $log->description ?: '—' }}</td>
                                <td class="adm-td text-xs text-slate-500">
                                    @if ($log->application)
                                        <a href="{{ route('admin.applications.show', $log->application) }}" class="font-semibold text-unmaris-blue hover:underline">{{ $log->application->registration_number ?? '#'.$log->application->id }}</a>
                                    @else
                                        —
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            <div class="divide-y divide-slate-100 md:hidden">
                @foreach ($logs as $log)
                    <div class="px-4 py-3" wire:key="log-mobile-{{ $log->id }}">
                        <div class="flex items-center justify-between gap-2">
                            <x-admin.badge tone="slate">{{ $log->action }}</x-admin.badge>
                            <span class="text-[11px] text-slate-400">{{ $log->created_at?->translatedFormat('d M Y H:i') }}</span>
                        </div>
                        <p class="mt-1 text-sm text-slate-700">{{ $log->description ?: '—' }}</p>
                        <p class="mt-0.5 text-xs text-slate-500">{{ $log->user?->name ?? 'Sistem' }}</p>
                    </div>
                @endforeach
            </div>

            <div class="flex flex-wrap items-center justify-between gap-3 border-t border-slate-100 px-4 py-3">@include('livewire.admin.partials.per-page-select'){{ $logs->links() }}</div>
        @endif
    </x-admin.card>
</div>
