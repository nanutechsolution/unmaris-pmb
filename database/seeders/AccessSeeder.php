<?php

namespace Database\Seeders;

use App\Models\Permission as PermissionModel;
use App\Models\Role as RoleModel;
use App\Support\AccessCatalog;
use Illuminate\Database\Seeder;

class AccessSeeder extends Seeder
{
    public function run(): void
    {
        $this->seedPermissions();
        $this->seedRoles();
    }

    private function seedPermissions(): void
    {
        $guard = 'web';
        $order = 0;

        foreach (AccessCatalog::permissions() as $name => $meta) {
            PermissionModel::updateOrCreate(
                ['name' => $name, 'guard_name' => $guard],
                [
                    'module' => $meta['module'],
                    'label' => $meta['label'],
                    'is_dangerous' => $meta['dangerous'],
                    'sort_order' => $order++,
                ],
            );
        }
    }

    private function seedRoles(): void
    {
        $guard = 'web';
        $all = AccessCatalog::permissionNames();
        $order = 0;

        foreach (AccessCatalog::roles() as $name => $template) {
            $role = RoleModel::updateOrCreate(
                ['name' => $name, 'guard_name' => $guard],
                [
                    'label' => $template['label'],
                    'description' => $template['description'],
                    'is_system' => $template['system'],
                    'is_active' => true,
                    'sort_order' => $order++,
                ],
            );

            $permissions = $template['permissions'] === '*'
                ? $all
                : $template['permissions'];

            $role->syncPermissions($permissions);
        }
    }
}
