<?php

namespace App\Livewire\Admin\Permissions;

use App\Models\Permission as PermissionModel;
use App\Models\Role as RoleModel;
use App\Support\AccessCatalog;
use Illuminate\Support\Facades\Gate;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('layouts.admin', ['title' => 'Katalog Izin', 'section' => 'Sistem'])]
class Index extends Component
{
    public function mount(): void
    {
        Gate::authorize('permissions.manage');
    }

    public function render()
    {
        return view('livewire.admin.permissions.index', [
            'groups' => AccessCatalog::groups(),
            'permissions' => PermissionModel::query()->orderBy('sort_order')->get(),
            'roles' => RoleModel::query()->with('permissions')->orderBy('sort_order')->get(),
        ]);
    }
}
