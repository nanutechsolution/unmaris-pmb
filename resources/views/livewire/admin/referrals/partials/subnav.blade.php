@php
    $commissionNav = [
        ['label' => 'Daftar Komisi', 'route' => 'admin.referrals.index', 'active' => request()->routeIs('admin.referrals.index')],
        ['label' => 'Batch Pembayaran', 'route' => 'admin.referrals.payouts', 'active' => request()->routeIs('admin.referrals.payouts', 'admin.referrals.payouts.show')],
        ['label' => 'Buat Draft', 'route' => 'admin.referrals.payouts.create', 'active' => request()->routeIs('admin.referrals.payouts.create')],
        ['label' => 'Laporan', 'route' => 'admin.referrals.reports', 'active' => request()->routeIs('admin.referrals.reports', 'admin.referrals.reports.export')],
        ['label' => 'Rekonsiliasi', 'route' => 'admin.referrals.reconciliation', 'active' => request()->routeIs('admin.referrals.reconciliation')],
        ['label' => 'Pengaturan Komisi', 'route' => 'admin.referrals.settings', 'active' => request()->routeIs('admin.referrals.settings')],
        ['label' => 'Pemetaan Referer Lama', 'route' => 'admin.referrals.mapping', 'active' => request()->routeIs('admin.referrals.mapping')],
    ];
@endphp

<nav class="flex flex-wrap gap-2" aria-label="Navigasi modul komisi">
    @foreach ($commissionNav as $item)
        <a href="{{ route($item['route']) }}"
            class="{{ $item['active'] ? 'adm-btn-primary' : 'adm-btn-secondary' }} adm-btn-sm"
            @if ($item['active']) aria-current="page" @endif>{{ $item['label'] }}</a>
    @endforeach
</nav>
