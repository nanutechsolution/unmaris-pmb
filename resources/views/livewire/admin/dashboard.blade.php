<div class="adm-page">
    <x-admin.page-header title="Dashboard PMB" :eyebrow="$period?->academicYear?->name ?? 'Penerimaan Mahasiswa Baru'" :subtitle="$period ? $period->name.' · pendaftaran '.$period->registration_start->translatedFormat('d M Y').' – '.$period->registration_end->translatedFormat('d M Y') : 'Belum ada periode penerimaan aktif.'">
        <x-slot:actions>
            <a href="{{ route('admin.applications.index') }}" class="adm-btn-secondary">
                <x-admin.icon name="users" class="h-4 w-4" /> Data Pendaftar
            </a>
            @if ($canSelect)
                <a href="{{ route('admin.selection.index') }}" class="adm-btn-primary">
                    <x-admin.icon name="target" class="h-4 w-4" /> Kelola Seleksi
                </a>
            @endif
        </x-slot:actions>
    </x-admin.page-header>

    @if (session('status'))
        <x-admin.alert type="success">{{ session('status') }}</x-admin.alert>
    @endif

    @if (! $period)
        <x-admin.alert type="warning" title="Periode belum aktif">
            Buat periode penerimaan terlebih dahulu agar calon mahasiswa dapat mendaftar.
            @if (auth()->user()->hasPermission(\App\Enums\Permission::MasterManage))
                <a href="{{ route('admin.master.periods') }}" class="font-semibold underline">Buka pengaturan periode</a>.
            @endif
        </x-admin.alert>
    @endif

    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-3">
        @foreach ($stats as $stat)
            <x-admin.stat :label="$stat['label']" :value="$stat['value']" :hint="$stat['hint']" :icon="$stat['icon']" :tone="$stat['tone']" :href="$stat['href']" />
        @endforeach
    </div>

    @if ($canManageReferrals && $commissionMetrics)
        @php
            $ops = $commissionMetrics['operational'];
            $ledger = $commissionMetrics['ledger'];
            $fmt = function ($value) {
                $string = (string) $value;
                $negative = str_starts_with($string, '-');
                $digits = ltrim(str_replace('-', '', $string), '0');

                if ($digits === '') {
                    $digits = '0';
                    $negative = false;
                }

                return ($negative ? '−' : '').'Rp '.strrev(implode('.', str_split(strrev($digits), 3)));
            };
        @endphp

        <div>
            <h2 class="mb-3 text-base font-bold text-slate-900">Operasional Komisi — Periode Berjalan{{ $period ? ' ('.$period->name.')' : '' }}</h2>
            <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-5">
                <x-admin.stat label="Menunggu Persetujuan" :value="$ops['awaiting_approval']['count']" :hint="$fmt($ops['awaiting_approval']['total'])" icon="banknotes" tone="yellow" :href="route('admin.referrals.index', ['status' => \App\Enums\ReferralCommissionStatus::PendingApproval->value])" />
                <x-admin.stat label="Disetujui & Belum Dibayar" :value="$ops['approved_unpaid']['count']" :hint="$fmt($ops['approved_unpaid']['total'])" icon="banknotes" tone="blue" :href="route('admin.referrals.index')" />
                <x-admin.stat label="Siap Dibayarkan (Eligible)" :value="$ops['eligible']['count']" :hint="$fmt($ops['eligible']['total']).' belum masuk batch'" icon="banknotes" tone="blue" :href="route('admin.referrals.payouts.create')" />
                <x-admin.stat label="Dicadangkan dalam Draft" :value="$ops['reserved']['count']" :hint="$fmt($ops['reserved_items']['total']).' dari '.$ops['reserved_items']['count'].' item draft'" icon="banknotes" tone="amber" :href="route('admin.referrals.payouts')" />
                <x-admin.stat label="Sedang Direversal" :value="$ops['reversing']['count']" hint="Pembayaran asal tetap efektif" icon="banknotes" tone="amber" :href="route('admin.referrals.payouts')" />
            </div>
            @if ($commissionMetrics['stored_anomaly_count'] > 0)
                <x-admin.alert type="warning" class="mt-4">
                    {{ $commissionMetrics['stored_anomaly_count'] }} komisi ditandai anomali pada allocation tersimpan.
                    <a href="{{ route('admin.referrals.reconciliation') }}" class="font-bold underline">Periksa di Rekonsiliasi</a>
                </x-admin.alert>
            @endif
        </div>

        <div>
            <h2 class="mb-3 text-base font-bold text-slate-900">Transaksi Pembayaran — Sepanjang waktu · berdasarkan tanggal pembayaran</h2>
            <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-4">
                <x-admin.stat label="Gross Normal" :value="$fmt($ledger['gross_normal'])" hint="Item lunas payout pembayaran non-legacy" icon="banknotes" tone="green" :href="route('admin.referrals.payouts')" />
                <x-admin.stat label="Gross Legacy Tersintesis" :value="$fmt($ledger['gross_legacy'])" hint="Pembayaran manual lama yang sudah masuk ledger" icon="banknotes" tone="green" :href="route('admin.referrals.payouts')" />
                <x-admin.stat label="Reversal Ledger" :value="$fmt($ledger['reversal_signed'])" hint="Transaksi kompensasi yang sudah lunas" icon="banknotes" tone="red" :href="route('admin.referrals.payouts')" />
                <x-admin.stat label="Net Ledger" :value="$fmt($ledger['net'])" hint="Gross + reversal, belum termasuk legacy manual belum terledger" icon="banknotes" tone="green" :href="route('admin.referrals.reports')" />
            </div>
        </div>
    @endif

    <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
        @foreach ($breakdowns as $title => $rows)
            <x-admin.card :title="$title" :padding="false">
                @if ($rows->isEmpty())
                    <p class="px-5 py-4 text-xs text-slate-500">Belum ada data.</p>
                @else
                    <ul class="divide-y divide-slate-100">
                        @foreach ($rows as $row)
                            <li class="flex items-center justify-between gap-3 px-5 py-2.5 text-xs">
                                <span class="min-w-0 truncate text-slate-700">{{ $row['label'] }}</span>
                                <span class="shrink-0 font-bold text-slate-900">{{ number_format($row['total'], 0, ',', '.') }}</span>
                            </li>
                        @endforeach
                    </ul>
                @endif
            </x-admin.card>
        @endforeach
    </div>

    <div class="grid gap-6 xl:grid-cols-[1.4fr_0.6fr]">
        <x-admin.card title="Pendaftar Terbaru" subtitle="Aktivitas pendaftaran terakhir pada periode ini." :padding="false">
            <x-slot:actions>
                <a href="{{ route('admin.applications.index') }}" class="adm-btn-ghost adm-btn-sm">Lihat semua</a>
            </x-slot:actions>

            @if ($recentApplications->isEmpty())
                <x-admin.empty-state icon="users" title="Belum ada pendaftar" description="Data pendaftar akan tampil di sini setelah calon mahasiswa melengkapi formulir." />
            @else
                <div class="divide-y divide-slate-100">
                    @foreach ($recentApplications as $application)
                        <a href="{{ route('admin.applications.show', $application) }}" class="flex items-center gap-3 px-5 py-3.5 transition hover:bg-slate-50">
                            <x-admin.avatar :name="$application->user?->name ?? '?'" size="sm" />
                            <div class="min-w-0 flex-1">
                                <p class="truncate text-sm font-semibold text-slate-900">{{ $application->user?->name ?? '-' }}</p>
                                <p class="truncate text-xs text-slate-500">
                                    {{ $application->registration_number ?? 'Belum diajukan' }} · {{ $application->firstChoice?->name ?? '-' }}
                                </p>
                            </div>
                            <x-admin.badge :tone="$application->status->tone()" dot>{{ $application->status->label() }}</x-admin.badge>
                            <x-admin.icon name="chevron-right" class="h-4 w-4 shrink-0 text-slate-300" />
                        </a>
                    @endforeach
                </div>
            @endif
        </x-admin.card>

        <div class="space-y-6">
            <x-admin.card title="Tindakan Diperlukan">
                <div class="space-y-3">
                    @if ($canVerifyPayments)
                        <a href="{{ route('admin.payments.index') }}" class="flex items-center justify-between gap-3 rounded-lg border border-slate-200 px-4 py-3 transition hover:border-unmaris-blue/40 hover:bg-blue-50/50">
                            <div class="flex items-center gap-3">
                                <span class="inline-flex h-9 w-9 items-center justify-center rounded-lg bg-amber-50 text-amber-700"><x-admin.icon name="banknotes" class="h-4 w-4" /></span>
                                <span class="text-sm font-semibold text-slate-700">Verifikasi pembayaran</span>
                            </div>
                            <x-admin.icon name="chevron-right" class="h-4 w-4 text-slate-300" />
                        </a>
                    @endif
                    @if ($canManageReferrals)
                        <a href="{{ route('admin.referrals.index') }}" class="flex items-center justify-between gap-3 rounded-lg border border-slate-200 px-4 py-3 transition hover:border-unmaris-blue/40 hover:bg-blue-50/50">
                            <div class="flex items-center gap-3">
                                <span class="inline-flex h-9 w-9 items-center justify-center rounded-lg bg-emerald-50 text-emerald-700"><x-admin.icon name="banknotes" class="h-4 w-4" /></span>
                                <span class="text-sm font-semibold text-slate-700">Referensi & Komisi</span>
                            </div>
                            <x-admin.icon name="chevron-right" class="h-4 w-4 text-slate-300" />
                        </a>
                    @endif
                    @if ($canVerifyDocuments)
                        <a href="{{ route('admin.documents.index') }}" class="flex items-center justify-between gap-3 rounded-lg border border-slate-200 px-4 py-3 transition hover:border-unmaris-blue/40 hover:bg-blue-50/50">
                            <div class="flex items-center gap-3">
                                <span class="inline-flex h-9 w-9 items-center justify-center rounded-lg bg-violet-50 text-violet-700"><x-admin.icon name="document-check" class="h-4 w-4" /></span>
                                <span class="text-sm font-semibold text-slate-700">Verifikasi dokumen</span>
                            </div>
                            <x-admin.icon name="chevron-right" class="h-4 w-4 text-slate-300" />
                        </a>
                    @endif
                    @if ($canSelect)
                        <a href="{{ route('admin.selection.index', ['filter' => 'unannounced']) }}" class="flex items-center justify-between gap-3 rounded-lg border border-slate-200 px-4 py-3 transition hover:border-unmaris-blue/40 hover:bg-blue-50/50">
                            <div class="flex items-center gap-3">
                                <span class="inline-flex h-9 w-9 items-center justify-center rounded-lg bg-emerald-50 text-emerald-700"><x-admin.icon name="megaphone" class="h-4 w-4" /></span>
                                <span class="text-sm font-semibold text-slate-700">Umumkan hasil seleksi</span>
                            </div>
                            <div class="flex items-center gap-2">
                                @if ($decidedNotAnnounced > 0)
                                    <span class="rounded-full bg-amber-100 px-2 py-0.5 text-[11px] font-bold text-amber-800">{{ $decidedNotAnnounced }}</span>
                                @endif
                                <x-admin.icon name="chevron-right" class="h-4 w-4 text-slate-300" />
                            </div>
                        </a>
                    @endif
                </div>
            </x-admin.card>

            @if ($canViewLogs)
                <x-admin.card title="Log Terbaru" :padding="false">
                    @if ($recentLogs->isEmpty())
                        <p class="px-5 py-6 text-center text-xs text-slate-500">Belum ada aktivitas.</p>
                    @else
                        <ul class="divide-y divide-slate-100">
                            @foreach ($recentLogs as $log)
                                <li class="px-5 py-3">
                                    <p class="text-xs font-semibold text-slate-700">{{ $log->description ?: $log->action }}</p>
                                    <p class="mt-0.5 text-[11px] text-slate-400">
                                        {{ $log->user?->name ?? 'Sistem' }} &middot; {{ $log->created_at?->translatedFormat('d M Y H:i') }}
                                    </p>
                                </li>
                            @endforeach
                        </ul>
                    @endif
                    <div class="border-t border-slate-100 px-5 py-3">
                        <a href="{{ route('admin.logs') }}" class="text-xs font-semibold text-unmaris-blue hover:underline">Lihat semua log &rarr;</a>
                    </div>
                </x-admin.card>
            @endif
        </div>
    </div>
</div>
