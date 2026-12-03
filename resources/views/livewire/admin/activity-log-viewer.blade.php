<div class="adm-page">
    <x-admin.page-header eyebrow="Sistem" title="Log Aktivitas"
        subtitle="Rekaman jejak digital aktivitas admin dan sistem." />

    <section class="adm-card">
        <div class="adm-toolbar">
            <div class="relative w-full sm:max-w-sm">
                <span class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-3 text-slate-400">
                    <x-admin.icon name="search" class="h-4 w-4" />
                </span>
                <input wire:model.live.debounce.300ms="search" type="search"
                    placeholder="Cari user, aksi, atau informasi..." class="adm-input pl-9"
                    aria-label="Cari log aktivitas">
            </div>
        </div>

        <div class="overflow-x-auto">
            <table class="adm-table">
                <thead class="adm-thead">
                    <tr>
                        <th class="adm-th">Waktu</th>
                        <th class="adm-th">Pelaku</th>
                        <th class="adm-th">Aksi</th>
                        <th class="adm-th">Detail</th>
                        <th class="adm-th text-right">IP Address</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 bg-white">
                    @forelse($logs as $log)
                        <tr class="adm-tr">
                            <td class="adm-td whitespace-nowrap text-slate-500">
                                {{ $log->created_at->format('d M Y H:i:s') }}
                            </td>
                            <td class="adm-td">
                                <span class="font-semibold text-slate-900">{{ $log->user->name ?? '-' }}</span>
                                <span class="mt-0.5 block text-[10px] font-semibold uppercase tracking-wide text-slate-400">
                                    {{ $log->user->role ?? '-' }}
                                </span>
                            </td>
                            <td class="adm-td">
                                @php
                                    $badgeColor = match ($log->action) {
                                        'LOGIN' => 'bg-emerald-50 text-emerald-700 ring-emerald-200',
                                        'UPDATE' => 'bg-blue-50 text-blue-700 ring-blue-200',
                                        'DELETE' => 'bg-red-50 text-red-700 ring-red-200',
                                        'CREATE' => 'bg-amber-50 text-amber-700 ring-amber-200',
                                        'SYNC' => 'bg-violet-50 text-violet-700 ring-violet-200',
                                        default => 'bg-slate-100 text-slate-600 ring-slate-200',
                                    };
                                @endphp
                                <span class="inline-flex items-center rounded-full px-2 py-0.5 text-[10px] font-semibold uppercase tracking-wide ring-1 ring-inset {{ $badgeColor }}">
                                    {{ $log->action }}
                                </span>
                            </td>
                            <td class="adm-td">
                                <span class="font-medium text-slate-800">{{ $log->subject }}</span>
                                <p class="mt-0.5 text-xs text-slate-500">{{ $log->description }}</p>
                            </td>
                            <td class="adm-td text-right font-mono text-xs text-slate-500">
                                {{ $log->ip_address }}
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5">
                                <x-admin.empty-state icon="document" title="Belum ada aktivitas"
                                    description="Aktivitas admin dan sistem akan tercatat di sini." />
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if ($logs->hasPages())
            <div class="border-t border-slate-100 px-4 py-3 sm:px-5">{{ $logs->links() }}</div>
        @endif
    </section>
</div>
