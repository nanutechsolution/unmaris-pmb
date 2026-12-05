<?php

namespace Database\Seeders;

use App\Enums\Role as LegacyRole;
use App\Models\Permission as PermissionModel;
use App\Models\Role as RoleModel;
use App\Models\User;
use App\Support\AccessCatalog;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class AccessSeeder extends Seeder
{
    public function run(): void
    {
        $this->seedPermissions();
        $this->seedRoles();
        $this->migrateLegacyUsers();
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

    private function migrateLegacyUsers(): void
    {
        $map = [
            LegacyRole::Admin->value => ['super_admin'],
            LegacyRole::Akademik->value => ['verifikator_berkas', 'panitia_seleksi', 'penguji_ujian_tulis'],
            LegacyRole::Keuangan->value => ['verifikator_keuangan'],
        ];

        foreach ($map as $legacy => $roles) {
            User::query()
                ->where('role', $legacy)
                ->whereDoesntHave('roles')
                ->orderBy('id')
                ->chunkById(200, function ($users) use ($roles) {
                    foreach ($users as $user) {
                        $user->syncRoles($roles);
                    }
                });
        }

        // Existing staff keep their historic global access until narrowed by
        // an administrator. External staff is never widened automatically.
        DB::table('users')
            ->whereIn('role', [
                LegacyRole::Admin->value,
                LegacyRole::Akademik->value,
                LegacyRole::Keuangan->value,
            ])
            ->where('user_type', 'camaba')
            ->update(['user_type' => 'internal']);

        DB::table('users')
            ->whereIn('role', [
                LegacyRole::Admin->value,
                LegacyRole::Akademik->value,
                LegacyRole::Keuangan->value,
            ])
            ->where('scope_mode', 'scoped')
            ->whereNotExists(function ($query) {
                $query->select(DB::raw(1))
                    ->from('user_data_scopes')
                    ->whereColumn('user_data_scopes.user_id', 'users.id');
            })
            ->update(['scope_mode' => 'all']);
    }
}
