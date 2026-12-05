<div class="adm-page">
    <x-admin.page-header title="Katalog Izin" eyebrow="Sistem" subtitle="Daftar izin yang benar-benar dipakai aplikasi. Izin diberikan melalui role." />

    <x-admin.alert type="info">
        Izin berasal dari kode aplikasi dan tidak dibuat bebas dari UI agar tidak ada izin tanpa implementasi.
        Ubah penetapan izin pada halaman Role &amp; Izin.
    </x-admin.alert>

    <div class="grid gap-4 lg:grid-cols-2">
        @foreach ($groups as $module => $group)
            <x-admin.card>
                <div class="mb-3 flex items-center justify-between">
                    <h2 class="text-sm font-bold text-slate-900">{{ $module }}</h2>
                    <x-admin.badge tone="slate">{{ count($group) }} izin</x-admin.badge>
                </div>
                <div class="space-y-2">
                    @foreach ($group as $permission)
                        <div class="flex items-start justify-between gap-3 rounded-lg border border-slate-100 px-3 py-2">
                            <div class="min-w-0">
                                <p class="text-xs font-semibold text-slate-700">{{ $permission->label() }}</p>
                                <code class="text-[10px] text-slate-400">{{ $permission->value }}</code>
                            </div>
                            <div class="flex shrink-0 items-center gap-1.5">
                                @if (in_array($permission->value, \App\Support\AccessCatalog::dangerousPermissions(), true))
                                    <x-admin.badge tone="red">Sensitif</x-admin.badge>
                                @endif
                                <x-admin.badge tone="slate">{{ $roles->filter(fn ($role) => $role->permissions->contains('name', $permission->value))->count() }} role</x-admin.badge>
                            </div>
                        </div>
                    @endforeach
                </div>
            </x-admin.card>
        @endforeach
    </div>
</div>
