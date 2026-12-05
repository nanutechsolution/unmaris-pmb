<?php

namespace App\Enums;

enum Role: string
{
    case Admin = 'admin';
    case Akademik = 'akademik';
    case Keuangan = 'keuangan';
    case External = 'external';
    case Camaba = 'camaba';

    public function label(): string
    {
        return match ($this) {
            self::Admin => 'Administrator',
            self::Akademik => 'Staf Akademik',
            self::Keuangan => 'Staf Keuangan',
            self::External => 'Pengguna Eksternal',
            self::Camaba => 'Calon Mahasiswa',
        };
    }

    /** @return array<int, Permission> */
    public function permissions(): array
    {
        return match ($this) {
            self::Admin => Permission::cases(),
            self::Akademik => [
                Permission::ApplicationsViewAny,
                Permission::ApplicationsView,
                Permission::ApplicationsVerify,
                Permission::DocumentsVerify,
                Permission::SelectionManage,
                Permission::ExamSchedulesManage,
                Permission::ExamAttendanceManage,
                Permission::ActivityView,
            ],
            self::Keuangan => [
                Permission::ApplicationsViewAny,
                Permission::ApplicationsView,
                Permission::PaymentsVerify,
            ],
            self::External => [],
            self::Camaba => [],
        };
    }

    public function has(Permission $permission): bool
    {
        if ($this === self::Admin) {
            return true;
        }

        return in_array($permission, $this->permissions(), true);
    }

    public function isStaff(): bool
    {
        return $this !== self::Camaba;
    }

    public function isExternal(): bool
    {
        return $this === self::External;
    }

    /** @return array<string, string> */
    public static function options(): array
    {
        return collect(self::cases())->mapWithKeys(fn (self $role) => [$role->value => $role->label()])->all();
    }
}
