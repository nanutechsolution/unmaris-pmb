@php
    $user = auth()->user();
    $canViewApplications = $user->hasPermission(\App\Enums\Permission::ApplicationsViewAny);
    $canViewPayments = $user->hasPermission(\App\Enums\Permission::PaymentsView);
    $canManageReferrals = $user->hasPermission(\App\Enums\Permission::ReferralsManage);
    $canViewDocuments = $user->hasPermission(\App\Enums\Permission::DocumentsView);
    $canManageSelection = $user->hasPermission(\App\Enums\Permission::SelectionManage);
    $canOpenSelection = $canManageSelection
        || $user->hasPermission(\App\Enums\Permission::SelectionView)
        || $user->hasPermission(\App\Enums\Permission::SelectionAssess)
        || $user->hasPermission(\App\Enums\Permission::WawancaraAssess);
    $canManageExam = $user->hasPermission(\App\Enums\Permission::ExamSchedulesManage);
    $canManageAttendance = $user->hasPermission(\App\Enums\Permission::ExamAttendanceManage);
    $canViewLogs = $user->hasPermission(\App\Enums\Permission::ActivityView);
    $canManageMaster = $user->hasPermission(\App\Enums\Permission::MasterManage);
    $canManageCommittees = $user->hasPermission(\App\Enums\Permission::CommitteesManage);
    $canManageSettings = $user->hasPermission(\App\Enums\Permission::SettingsUpdate);
    $canViewUsers = $user->hasPermission(\App\Enums\Permission::UsersView);
    $canManageRoles = $user->hasPermission(\App\Enums\Permission::RolesManage);
    $canManagePermissions = $user->hasPermission(\App\Enums\Permission::PermissionsManage);
    $canViewAssignments = $user->hasPermission(\App\Enums\Permission::AssignmentsView);
    $canViewPmbReports = $canViewApplications || $canViewPayments || $canOpenSelection || $canViewDocuments;
    $hasMasterSection = $canManageMaster || $canManageCommittees;
    $hasSystemSection = $canManageSettings || $canViewUsers || $canManageRoles || $canManagePermissions || $canViewAssignments || $canViewLogs;
    $hasPendaftaranSection = $canViewApplications || $canViewPayments || $canViewDocuments || $canManageReferrals || $canOpenSelection || $canManageExam || $canManageAttendance;
@endphp

<aside x-cloak class="adm-sidebar lg:translate-x-0" :class="sidebarOpen ? 'translate-x-0' : '-translate-x-full'">
    @php($brandHref = $canViewApplications ? route('admin.dashboard') : ($canManageAttendance ? route('admin.exam.attendance') : ($canOpenSelection ? route('admin.selection.index') : route('admin.exam.schedules.index'))))
    <div class="flex h-16 shrink-0 items-center gap-3 border-b border-white/10 px-5">
        <a href="{{ $brandHref }}" class="flex min-w-0 items-center gap-3">
            <span class="flex h-9 w-9 shrink-0 items-center justify-center overflow-hidden rounded-lg bg-white/95 ring-1 ring-white/20">
                <img src="{{ asset('images/logo.png') }}" alt="UNMARIS" class="h-8 w-8 object-contain">
            </span>
            <span class="min-w-0">
                <span class="block truncate text-sm font-bold leading-tight text-white">PMB UNMARIS</span>
                <span class="block text-[10px] font-semibold uppercase tracking-[0.16em] text-slate-400">Panel Petugas</span>
            </span>
        </a>

        <button type="button" @click="sidebarOpen = false"
                class="ml-auto rounded-md p-1.5 text-slate-400 transition hover:bg-white/10 hover:text-white lg:hidden" aria-label="Tutup menu">
            <x-admin.icon name="x" class="h-5 w-5" />
        </button>
    </div>

    <nav class="adm-scrollbar flex-1 space-y-0.5 overflow-y-auto px-3 py-3" aria-label="Navigasi utama">
        @if ($canViewApplications)
            <x-admin.nav-link :href="route('admin.dashboard')" icon="home" :active="request()->routeIs('admin.dashboard')">Dashboard</x-admin.nav-link>
        @endif

        @if ($hasPendaftaranSection)
            <p class="adm-nav-section">Pendaftaran</p>
        @endif
        @if ($canViewApplications)
            <x-admin.nav-link :href="route('admin.applications.index')" icon="users" :active="request()->routeIs('admin.applications.*')">Data Pendaftar</x-admin.nav-link>
        @endif
        @if ($canViewPayments)
            <x-admin.nav-link :href="route('admin.payments.index')" icon="banknotes" :active="request()->routeIs('admin.payments.*')">Verifikasi Pembayaran</x-admin.nav-link>
        @endif
        @if ($canViewDocuments)
            <x-admin.nav-link :href="route('admin.documents.index')" icon="document-check" :active="request()->routeIs('admin.documents.*')">Verifikasi Dokumen</x-admin.nav-link>
        @endif
        @if ($canManageReferrals)
            <x-admin.nav-link :href="route('admin.referrals.index')" icon="banknotes" :active="request()->routeIs('admin.referrals.*')">Referensi & Komisi</x-admin.nav-link>
        @endif
        @if ($canOpenSelection)
            <x-admin.nav-link :href="route('admin.selection.index')" icon="target" :active="request()->routeIs('admin.selection.*')">Seleksi & Kelulusan</x-admin.nav-link>
        @endif
        @if ($canManageExam)
            <x-admin.nav-link :href="route('admin.exam.schedules.index')" icon="calendar" :active="request()->routeIs('admin.exam.schedules.*')">Jadwal Ujian</x-admin.nav-link>
            <x-admin.nav-link :href="route('admin.exam.participants')" icon="identification" :active="request()->routeIs('admin.exam.participants')">Peserta Ujian</x-admin.nav-link>
        @endif
        @if ($canManageAttendance)
            <x-admin.nav-link :href="route('admin.exam.attendance')" icon="clipboard" :active="request()->routeIs('admin.exam.attendance')">Kehadiran Ujian</x-admin.nav-link>
        @endif

        @if ($canViewPmbReports)
            <p class="adm-nav-section">Laporan</p>
            <x-admin.nav-link :href="route('admin.reports.pmb')" icon="chart-bar" :active="request()->routeIs('admin.reports.pmb')">Laporan PMB</x-admin.nav-link>
        @endif

        @if ($hasMasterSection)
            <p class="adm-nav-section">Master PMB</p>
            @if ($canManageMaster)
                <x-admin.nav-link :href="route('admin.master.programs')" icon="building" :active="request()->routeIs('admin.master.programs')">Program Studi</x-admin.nav-link>
                <x-admin.nav-link :href="route('admin.master.facilities')" icon="photo" :active="request()->routeIs('admin.master.facilities')">Fasilitas Kampus</x-admin.nav-link>
                <x-admin.nav-link :href="route('admin.master.periods')" icon="calendar" :active="request()->routeIs('admin.master.periods')">Periode & Gelombang</x-admin.nav-link>
                <x-admin.nav-link :href="route('admin.master.paths')" icon="adjustments" :active="request()->routeIs('admin.master.paths')">Jalur & Biaya</x-admin.nav-link>
                <x-admin.nav-link :href="route('admin.master.requirements')" icon="clipboard" :active="request()->routeIs('admin.master.requirements')">Persyaratan Dokumen</x-admin.nav-link>
                <x-admin.nav-link :href="route('admin.master.payment-methods')" icon="receipt" :active="request()->routeIs('admin.master.payment-methods')">Rekening Pembayaran</x-admin.nav-link>
            @endif
            @if ($canManageCommittees)
                <x-admin.nav-link :href="route('admin.committees.index')" icon="users" :active="request()->routeIs('admin.committees.*')">Kepanitiaan</x-admin.nav-link>
            @endif
        @endif

        @if ($hasSystemSection)
            <p class="adm-nav-section">Sistem</p>
            @if ($canManageSettings)
                <x-admin.nav-link :href="route('admin.settings')" icon="cog" :active="request()->routeIs('admin.settings')">Pengaturan Situs</x-admin.nav-link>
            @endif
            @if ($canViewUsers)
                <x-admin.nav-link :href="route('admin.users')" icon="shield" :active="request()->routeIs('admin.users')">Manajemen Pengguna</x-admin.nav-link>
            @endif
            @if ($canManageRoles)
                <x-admin.nav-link :href="route('admin.roles')" icon="shield" :active="request()->routeIs('admin.roles')">Role & Izin</x-admin.nav-link>
            @endif
            @if ($canManagePermissions)
                <x-admin.nav-link :href="route('admin.permissions')" icon="document" :active="request()->routeIs('admin.permissions')">Katalog Izin</x-admin.nav-link>
            @endif
            @if ($canViewAssignments)
                <x-admin.nav-link :href="route('admin.assignments')" icon="clipboard" :active="request()->routeIs('admin.assignments')">Penugasan Petugas</x-admin.nav-link>
            @endif
            @if ($canViewLogs)
                <x-admin.nav-link :href="route('admin.logs')" icon="document" :active="request()->routeIs('admin.logs')">Log Aktivitas</x-admin.nav-link>
            @endif
        @endif
    </nav>

    <div class="shrink-0 border-t border-white/10 p-3">
        <form method="POST" action="{{ route('logout') }}">
            @csrf
            <button type="submit" class="flex w-full items-center gap-3 rounded-lg px-3 py-2 text-[13px] font-medium text-slate-400 transition hover:bg-red-500/10 hover:text-red-300">
                <x-admin.icon name="logout" class="h-[18px] w-[18px]" /> Keluar
            </button>
        </form>
        <p class="mt-2 px-3 text-[10px] font-medium uppercase tracking-wider text-slate-600">UNMARIS PMB &middot; v1.0</p>
    </div>
</aside>
