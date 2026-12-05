<?php

namespace Database\Seeders;

use App\Enums\UserType;
use App\Models\Role as RoleModel;
use App\Models\User;
use App\Models\UserDataScope;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class AdminUserSeeder extends Seeder
{
    public function run(): void
    {
        $name = config('pmb.admin.name');
        $email = config('pmb.admin.email');
        $password = config('pmb.admin.password');

        if (blank($email) || blank($password)) {
            $this->command?->warn('PMB_ADMIN_EMAIL / PMB_ADMIN_PASSWORD belum diisi. Akun administrator tidak dibuat.');

            return;
        }

        $email = Str::lower(trim($email));

        $user = User::firstOrCreate(
            ['email' => $email],
            [
                'name' => $name,
                'nomor_hp' => null,
                'password' => Hash::make($password),
                'email_verified_at' => now(),
            ],
        );

        // Never silently promote an existing applicant account to admin just
        // because its email is configured as the bootstrap administrator.
        if (! $user->wasRecentlyCreated && $user->user_type === UserType::Camaba) {
            $this->command?->warn("Email {$user->email} sudah dipakai akun calon mahasiswa. Akun administrator tidak diubah.");

            return;
        }

        $user->forceFill([
            'name' => $user->name ?: $name,
            'user_type' => UserType::Internal,
            'is_active' => true,
            'email_verified_at' => $user->email_verified_at ?? now(),
        ])->save();

        $superAdmin = RoleModel::findByName('super_admin');
        if ($superAdmin) {
            $user->syncRoles([$superAdmin->name]);
        }

        $user->dataScopes()->updateOrCreate(
            ['scope_type' => UserDataScope::TYPE_ALL, 'scope_id' => null],
            ['granted_by' => $user->id],
        );

        $this->command?->info("Administrator siap: {$user->email}");
    }
}
