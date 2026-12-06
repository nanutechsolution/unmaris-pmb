<?php

namespace App\Livewire\Admin\Roles;

use App\Models\Permission as PermissionModel;
use App\Models\Role as RoleModel;
use App\Support\AccessCatalog;
use App\Support\Audit;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('layouts.admin', ['title' => 'Role & Izin', 'section' => 'Sistem'])]
class Index extends Component
{
    public bool $showForm = false;

    public ?int $editingId = null;

    /** @var array<string, mixed> */
    public array $form = [];

    public ?int $confirmingRoleId = null;

    public string $confirmName = '';

    public bool $confirmCurrentActive = false;

    public function mount(): void
    {
        Gate::authorize('roles.manage');
        $this->resetForm();
    }

    public function create(): void
    {
        Gate::authorize('roles.manage');
        $this->resetForm();
        $this->showForm = true;
    }

    public function edit(int $id): void
    {
        Gate::authorize('roles.manage');

        $role = RoleModel::with('permissions')->findOrFail($id);

        $this->editingId = $role->id;
        $this->form = [
            'name' => $role->name,
            'label' => $role->label,
            'description' => $role->description,
            'is_active' => $role->is_active,
            'permissions' => $role->permissions->pluck('name')->all(),
        ];
        $this->resetErrorBag();
        $this->showForm = true;
    }

    public function save(): void
    {
        Gate::authorize('roles.manage');

        $role = $this->editingId ? RoleModel::findOrFail($this->editingId) : null;

        // The Super Admin template must stay authoritative.
        if ($role?->name === 'super_admin' && $this->editingId) {
            $this->addError('action', 'Role Super Admin tidak dapat diubah dari halaman ini.');

            return;
        }

        $validated = $this->validate([
            'form.name' => [
                'required',
                'string',
                'max:80',
                'regex:/^[a-z0-9_]+$/',
                Rule::unique('roles', 'name')->ignore($this->editingId)->where('guard_name', 'web'),
            ],
            'form.label' => ['required', 'string', 'max:120'],
            'form.description' => ['nullable', 'string', 'max:500'],
            'form.is_active' => ['boolean'],
            'form.permissions' => ['array'],
            'form.permissions.*' => ['string', Rule::exists('permissions', 'name')->where('guard_name', 'web')],
        ], [
            'form.name.regex' => 'Nama role hanya boleh berisi huruf kecil, angka, dan garis bawah.',
            'form.name.unique' => 'Nama role sudah digunakan.',
        ]);

        $before = $role?->only(['name', 'label', 'description', 'is_active']);
        $beforePermissions = $role?->permissions->pluck('name')->all() ?? [];

        if (! $role) {
            $role = new RoleModel([
                'name' => $validated['form']['name'],
                'guard_name' => 'web',
            ]);
        }

        $role->forceFill([
            'label' => $validated['form']['label'],
            'description' => $validated['form']['description'] ?: null,
            'is_active' => (bool) $validated['form']['is_active'],
            'is_system' => $role->is_system ?? false,
        ])->save();

        $role->syncPermissions($validated['form']['permissions'] ?? []);

        Audit::log(
            $before ? 'access.role_updated' : 'access.role_created',
            ($before ? 'Memperbarui' : 'Membuat').' role '.$role->name.'.',
            ['permissions' => $validated['form']['permissions'] ?? []],
            subjectType: RoleModel::class,
            subjectId: $role->id,
            before: $before ? $before + ['permissions' => $beforePermissions] : null,
            after: $role->only(['name', 'label', 'description', 'is_active']) + ['permissions' => $validated['form']['permissions'] ?? []],
        );

        session()->flash('status', 'Role '.$role->label.' berhasil disimpan.');
        $this->showForm = false;
        $this->resetForm();
    }

    public function close(): void
    {
        $this->showForm = false;
        $this->resetForm();
    }

    public function openConfirmToggle(int $id): void
    {
        $role = RoleModel::query()->findOrFail($id);

        $this->confirmingRoleId = $role->id;
        $this->confirmName = $role->label ?: $role->name;
        $this->confirmCurrentActive = (bool) $role->is_active;
        $this->resetErrorBag('action');
    }

    public function closeConfirm(): void
    {
        $this->confirmingRoleId = null;
        $this->resetErrorBag('action');
    }

    public function confirmToggle(): void
    {
        if (! $this->confirmingRoleId) {
            return;
        }

        try {
            $this->toggleActive($this->confirmingRoleId);
        } catch (AuthorizationException) {
            $this->addError('action', 'Anda tidak memiliki kewenangan untuk mengubah role ini. Tindakan tidak dijalankan.');

            return;
        }

        if (! $this->getErrorBag()->has('action')) {
            $this->closeConfirm();
        }
    }

    public function toggleActive(int $id): void
    {
        Gate::authorize('roles.manage');

        $role = RoleModel::findOrFail($id);

        if ($role->is_system) {
            $this->addError('action', 'Role sistem tidak dapat dinonaktifkan.');

            return;
        }

        $before = $role->is_active;
        $role->forceFill(['is_active' => ! $role->is_active])->save();

        Audit::log(
            'access.role_status_changed',
            'Mengubah status role '.$role->name.'.',
            ['is_active' => $role->is_active],
            subjectType: RoleModel::class,
            subjectId: $role->id,
            before: ['is_active' => $before],
            after: ['is_active' => $role->is_active],
        );

        session()->flash('status', 'Status role '.$role->label.' diperbarui.');
    }

    public function delete(int $id): void
    {
        Gate::authorize('roles.manage');

        $role = RoleModel::findOrFail($id);

        if ($role->is_system) {
            $this->addError('action', 'Role sistem tidak dapat dihapus.');

            return;
        }

        if ($role->users()->exists()) {
            $this->addError('action', 'Role masih dipakai pengguna. Lepaskan role terlebih dahulu.');

            return;
        }

        Audit::log(
            'access.role_deleted',
            'Menghapus role '.$role->name.'.',
            subjectType: RoleModel::class,
            subjectId: $role->id,
            before: $role->only(['name', 'label']),
        );

        $role->delete();

        session()->flash('status', 'Role berhasil dihapus.');
    }

    public function render()
    {
        $roles = RoleModel::query()
            ->with('permissions')
            ->withCount('users')
            ->orderBy('sort_order')
            ->orderBy('name')
            ->get();

        return view('livewire.admin.roles.index', [
            'roles' => $roles,
            'permissionGroups' => AccessCatalog::groups(),
            'permissions' => PermissionModel::query()
                ->orderBy('sort_order')
                ->get()
                ->groupBy('module'),
        ]);
    }

    private function resetForm(): void
    {
        $this->editingId = null;
        $this->form = [
            'name' => '',
            'label' => '',
            'description' => '',
            'is_active' => true,
            'permissions' => [],
        ];
        $this->resetErrorBag();
    }
}
