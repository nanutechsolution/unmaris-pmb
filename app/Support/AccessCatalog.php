<?php

namespace App\Support;

use App\Enums\Permission;
use App\Enums\Role as LegacyRole;

/**
 * Single source of truth for the permission catalogue and role templates.
 *
 * Keep this list aligned with the features that actually exist. Permissions
 * without an implementation must not be seeded.
 */
final class AccessCatalog
{
    /**
     * Permission groups used by the admin UI.
     *
     * @return array<string, array<int, Permission>>
     */
    public static function groups(): array
    {
        return [
            'Pendaftaran' => [
                Permission::ApplicationsViewAny,
                Permission::ApplicationsView,
                Permission::ApplicationsViewSensitive,
                Permission::ApplicationsVerify,
            ],
            'Berkas' => [
                Permission::DocumentsView,
                Permission::DocumentsViewSensitive,
                Permission::DocumentsDownload,
                Permission::DocumentsVerify,
                Permission::DocumentsReject,
            ],
            'Pembayaran' => [
                Permission::PaymentsView,
                Permission::PaymentsVerify,
                Permission::PaymentsReject,
            ],
            'Seleksi' => [
                Permission::SelectionView,
                Permission::SelectionAssess,
                Permission::SelectionManage,
                Permission::SelectionPublish,
                Permission::WawancaraAssess,
            ],
            'Ujian' => [
                Permission::ExamSchedulesManage,
                Permission::ExamAttendanceManage,
            ],
            'Master Data' => [
                Permission::MasterManage,
                Permission::CommitteesManage,
            ],
            'Pengguna' => [
                Permission::UsersView,
                Permission::UsersCreate,
                Permission::UsersUpdate,
                Permission::UsersDeactivate,
                Permission::UsersAssignRoles,
            ],
            'Role & Permission' => [
                Permission::RolesManage,
                Permission::PermissionsManage,
                Permission::ScopesManage,
            ],
            'Penugasan' => [
                Permission::AssignmentsView,
                Permission::AssignmentsManage,
            ],
            'Pengaturan & Audit' => [
                Permission::SettingsView,
                Permission::SettingsUpdate,
                Permission::ActivityView,
            ],
        ];
    }

    /**
     * @return array<string, array{name: string, label: string, module: string, dangerous: bool}>
     */
    public static function permissions(): array
    {
        $dangerous = self::dangerousPermissions();
        $catalogue = [];

        foreach (self::groups() as $module => $permissions) {
            foreach ($permissions as $permission) {
                $catalogue[$permission->value] = [
                    'name' => $permission->value,
                    'label' => $permission->label(),
                    'module' => $module,
                    'dangerous' => in_array($permission->value, $dangerous, true),
                ];
            }
        }

        return $catalogue;
    }

    /** @return array<int, string> */
    public static function permissionNames(): array
    {
        return array_keys(self::permissions());
    }

    /** @return array<int, string> */
    public static function dangerousPermissions(): array
    {
        return [
            Permission::ApplicationsViewSensitive->value,
            Permission::DocumentsViewSensitive->value,
            Permission::DocumentsDownload->value,
            Permission::DocumentsReject->value,
            Permission::PaymentsReject->value,
            Permission::SelectionManage->value,
            Permission::SelectionPublish->value,
            Permission::MasterManage->value,
            Permission::CommitteesManage->value,
            Permission::UsersAssignRoles->value,
            Permission::RolesManage->value,
            Permission::PermissionsManage->value,
            Permission::ScopesManage->value,
            Permission::SettingsUpdate->value,
        ];
    }

    /**
     * Role templates. Permissions may be '*' for every permission.
     *
     * @return array<string, array{label: string, description: string, permissions: array<int, string>|string, system: bool}>
     */
    public static function roles(): array
    {
        $p = fn (Permission ...$permissions): array => array_map(fn (Permission $permission) => $permission->value, $permissions);

        return [
            'super_admin' => [
                'label' => 'Super Admin',
                'description' => 'Pengelola sistem dengan akses penuh. Role ini tidak dapat dihapus.',
                'permissions' => '*',
                'system' => true,
            ],
            'admin_sistem' => [
                'label' => 'Admin Sistem',
                'description' => 'Mengelola pengguna, role, permission, data scope, dan konfigurasi sistem.',
                'permissions' => $p(
                    Permission::ApplicationsViewAny,
                    Permission::ApplicationsView,
                    Permission::UsersView,
                    Permission::UsersCreate,
                    Permission::UsersUpdate,
                    Permission::UsersDeactivate,
                    Permission::UsersAssignRoles,
                    Permission::RolesManage,
                    Permission::PermissionsManage,
                    Permission::ScopesManage,
                    Permission::SettingsView,
                    Permission::SettingsUpdate,
                    Permission::MasterManage,
                    Permission::CommitteesManage,
                    Permission::ActivityView,
                    Permission::AssignmentsView,
                    Permission::AssignmentsManage,
                ),
                'system' => false,
            ],
            'admin_pmb' => [
                'label' => 'Admin PMB',
                'description' => 'Mengelola operasional PMB, verifikasi, seleksi, ujian, dan penugasan petugas.',
                'permissions' => $p(
                    Permission::ApplicationsViewAny,
                    Permission::ApplicationsView,
                    Permission::ApplicationsViewSensitive,
                    Permission::ApplicationsVerify,
                    Permission::DocumentsView,
                    Permission::DocumentsViewSensitive,
                    Permission::DocumentsDownload,
                    Permission::DocumentsVerify,
                    Permission::DocumentsReject,
                    Permission::PaymentsView,
                    Permission::PaymentsVerify,
                    Permission::PaymentsReject,
                    Permission::SelectionView,
                    Permission::SelectionAssess,
                    Permission::SelectionManage,
                    Permission::SelectionPublish,
                    Permission::WawancaraAssess,
                    Permission::ExamSchedulesManage,
                    Permission::ExamAttendanceManage,
                    Permission::MasterManage,
                    Permission::CommitteesManage,
                    Permission::AssignmentsView,
                    Permission::AssignmentsManage,
                    Permission::ActivityView,
                ),
                'system' => false,
            ],
            'operator_pmb' => [
                'label' => 'Operator PMB',
                'description' => 'Membantu verifikasi berkas, pembayaran, dan administrasi peserta PMB.',
                'permissions' => $p(
                    Permission::ApplicationsViewAny,
                    Permission::ApplicationsView,
                    Permission::DocumentsView,
                    Permission::DocumentsVerify,
                    Permission::DocumentsReject,
                    Permission::PaymentsView,
                    Permission::PaymentsVerify,
                    Permission::PaymentsReject,
                    Permission::SelectionView,
                    Permission::ExamSchedulesManage,
                    Permission::ExamAttendanceManage,
                    Permission::AssignmentsView,
                ),
                'system' => false,
            ],
            'verifikator_berkas' => [
                'label' => 'Verifikator Berkas',
                'description' => 'Memeriksa dan memutuskan verifikasi dokumen peserta yang ditugaskan.',
                'permissions' => $p(
                    Permission::ApplicationsViewAny,
                    Permission::ApplicationsView,
                    Permission::DocumentsView,
                    Permission::DocumentsViewSensitive,
                    Permission::DocumentsDownload,
                    Permission::DocumentsVerify,
                    Permission::DocumentsReject,
                    Permission::AssignmentsView,
                ),
                'system' => false,
            ],
            'verifikator_keuangan' => [
                'label' => 'Verifikator Keuangan',
                'description' => 'Memeriksa dan memutuskan verifikasi pembayaran peserta yang ditugaskan.',
                'permissions' => $p(
                    Permission::ApplicationsViewAny,
                    Permission::ApplicationsView,
                    Permission::PaymentsView,
                    Permission::PaymentsVerify,
                    Permission::PaymentsReject,
                    Permission::AssignmentsView,
                ),
                'system' => false,
            ],
            'panitia_seleksi' => [
                'label' => 'Panitia Seleksi',
                'description' => 'Menilai, menetapkan, dan mengumumkan hasil seleksi.',
                'permissions' => $p(
                    Permission::ApplicationsViewAny,
                    Permission::ApplicationsView,
                    Permission::ApplicationsViewSensitive,
                    Permission::DocumentsView,
                    Permission::DocumentsViewSensitive,
                    Permission::SelectionView,
                    Permission::SelectionAssess,
                    Permission::SelectionManage,
                    Permission::SelectionPublish,
                    Permission::WawancaraAssess,
                    Permission::ExamSchedulesManage,
                    Permission::ExamAttendanceManage,
                    Permission::AssignmentsView,
                    Permission::ActivityView,
                ),
                'system' => false,
            ],
            'penguji_ujian_tulis' => [
                'label' => 'Penguji Ujian Tulis',
                'description' => 'Mengelola pelaksanaan dan penilaian ujian tulis.',
                'permissions' => $p(
                    Permission::ApplicationsView,
                    Permission::SelectionView,
                    Permission::SelectionAssess,
                    Permission::ExamSchedulesManage,
                    Permission::ExamAttendanceManage,
                    Permission::AssignmentsView,
                ),
                'system' => false,
            ],
            'pewawancara' => [
                'label' => 'Pewawancara',
                'description' => 'Melakukan dan menilai wawancara peserta.',
                'permissions' => $p(
                    Permission::ApplicationsView,
                    Permission::SelectionView,
                    Permission::WawancaraAssess,
                    Permission::AssignmentsView,
                ),
                'system' => false,
            ],
            'rektor' => [
                'label' => 'Rektor',
                'description' => 'Memantau data PMB dan hasil seleksi secara read-only.',
                'permissions' => $p(
                    Permission::ApplicationsViewAny,
                    Permission::ApplicationsView,
                    Permission::ApplicationsViewSensitive,
                    Permission::DocumentsView,
                    Permission::DocumentsViewSensitive,
                    Permission::PaymentsView,
                    Permission::SelectionView,
                    Permission::ActivityView,
                ),
                'system' => false,
            ],
            'wakil_rektor' => [
                'label' => 'Wakil Rektor',
                'description' => 'Memantau data PMB dan hasil seleksi secara read-only.',
                'permissions' => $p(
                    Permission::ApplicationsViewAny,
                    Permission::ApplicationsView,
                    Permission::ApplicationsViewSensitive,
                    Permission::DocumentsView,
                    Permission::DocumentsViewSensitive,
                    Permission::PaymentsView,
                    Permission::SelectionView,
                    Permission::ActivityView,
                ),
                'system' => false,
            ],
            'ketua_prodi' => [
                'label' => 'Ketua Program Studi',
                'description' => 'Memantau pendaftar pada program studi yang menjadi lingkupnya.',
                'permissions' => $p(
                    Permission::ApplicationsViewAny,
                    Permission::ApplicationsView,
                    Permission::ApplicationsViewSensitive,
                    Permission::DocumentsView,
                    Permission::DocumentsViewSensitive,
                    Permission::SelectionView,
                    Permission::ActivityView,
                ),
                'system' => false,
            ],
            'operator_pddikti' => [
                'label' => 'Operator PDDikti',
                'description' => 'Pengguna eksternal read-only untuk kebutuhan pelaporan PDDikti.',
                'permissions' => $p(
                    Permission::ApplicationsViewAny,
                    Permission::ApplicationsView,
                    Permission::DocumentsView,
                    Permission::DocumentsDownload,
                    Permission::AssignmentsView,
                ),
                'system' => false,
            ],
            'operator_akademik' => [
                'label' => 'Operator Akademik',
                'description' => 'Membantu verifikasi berkas dan administrasi akademik PMB.',
                'permissions' => $p(
                    Permission::ApplicationsViewAny,
                    Permission::ApplicationsView,
                    Permission::DocumentsView,
                    Permission::DocumentsDownload,
                    Permission::DocumentsVerify,
                    Permission::DocumentsReject,
                    Permission::ExamSchedulesManage,
                    Permission::ExamAttendanceManage,
                    Permission::AssignmentsView,
                ),
                'system' => false,
            ],
            'auditor' => [
                'label' => 'Auditor',
                'description' => 'Auditor eksternal dengan akses baca dan unduh untuk pemeriksaan.',
                'permissions' => $p(
                    Permission::ApplicationsViewAny,
                    Permission::ApplicationsView,
                    Permission::DocumentsView,
                    Permission::DocumentsViewSensitive,
                    Permission::DocumentsDownload,
                    Permission::PaymentsView,
                    Permission::SelectionView,
                    Permission::ActivityView,
                ),
                'system' => false,
            ],
            'pengawas' => [
                'label' => 'Pengawas',
                'description' => 'Pengawas eksternal dengan akses baca untuk pengawasan PMB.',
                'permissions' => $p(
                    Permission::ApplicationsViewAny,
                    Permission::ApplicationsView,
                    Permission::DocumentsView,
                    Permission::DocumentsViewSensitive,
                    Permission::DocumentsDownload,
                    Permission::PaymentsView,
                    Permission::SelectionView,
                    Permission::ActivityView,
                ),
                'system' => false,
            ],
        ];
    }

    /**
     * Role names that require an expiry date for external accounts.
     *
     * @return array<int, string>
     */
    public static function externalRoles(): array
    {
        return ['auditor', 'pengawas', 'operator_pddikti'];
    }

    /**
     * Backward-compatible mapping from the legacy single-role column.
     *
     * @return array<int, string>
     */
    public static function rolesForLegacyRole(LegacyRole $role): array
    {
        return match ($role) {
            LegacyRole::Admin => ['super_admin'],
            LegacyRole::Akademik => ['verifikator_berkas', 'panitia_seleksi', 'penguji_ujian_tulis'],
            LegacyRole::Keuangan => ['verifikator_keuangan'],
            LegacyRole::Camaba => [],
        };
    }
}
