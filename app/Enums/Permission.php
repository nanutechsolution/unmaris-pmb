<?php

namespace App\Enums;

enum Permission: string
{
    // Pendaftaran
    case ApplicationsViewAny = 'applications.viewAny';
    case ApplicationsView = 'applications.view';
    case ApplicationsViewSensitive = 'applications.view_sensitive';
    case ApplicationsVerify = 'applications.verify';

    // Berkas
    case DocumentsView = 'documents.view';
    case DocumentsViewSensitive = 'documents.view_sensitive';
    case DocumentsDownload = 'documents.download';
    case DocumentsVerify = 'documents.verify';
    case DocumentsReject = 'documents.reject';

    // Pembayaran
    case PaymentsView = 'payments.view';
    case PaymentsVerify = 'payments.verify';
    case PaymentsReject = 'payments.reject';

    // Seleksi
    case SelectionView = 'selection.view';
    case SelectionManage = 'selection.manage';
    case SelectionAssess = 'selection.assess';
    case SelectionPublish = 'selection.publish';
    case WawancaraAssess = 'wawancara.assess';

    // Ujian
    case ExamSchedulesManage = 'exam.schedules.manage';
    case ExamAttendanceManage = 'exam.attendance.manage';

    // Master & kepanitiaan
    case MasterManage = 'master.manage';
    case CommitteesManage = 'committees.manage';

    // Pengguna
    case UsersView = 'users.view';
    case UsersCreate = 'users.create';
    case UsersUpdate = 'users.update';
    case UsersDeactivate = 'users.deactivate';
    case UsersAssignRoles = 'users.assign_roles';
    case UsersManage = 'users.manage';

    // Peran, izin, dan data scope
    case RolesManage = 'roles.manage';
    case PermissionsManage = 'permissions.manage';
    case ScopesManage = 'scopes.manage';

    // Penugasan
    case AssignmentsView = 'assignments.view';
    case AssignmentsManage = 'assignments.manage';

    // Pengaturan & audit
    case SettingsView = 'settings.view';
    case SettingsUpdate = 'settings.update';
    case SettingsManage = 'settings.manage';
    case ActivityView = 'activity.view';

    public function label(): string
    {
        return match ($this) {
            self::ApplicationsViewAny => 'Melihat daftar pendaftar',
            self::ApplicationsView => 'Melihat detail pendaftaran',
            self::ApplicationsViewSensitive => 'Melihat data sensitif pendaftar',
            self::ApplicationsVerify => 'Memverifikasi data pendaftaran',
            self::DocumentsView => 'Melihat dokumen pendaftar',
            self::DocumentsViewSensitive => 'Melihat dokumen identitas sensitif',
            self::DocumentsDownload => 'Mengunduh dokumen pendaftar',
            self::DocumentsVerify => 'Menyetujui dokumen',
            self::DocumentsReject => 'Menolak dokumen',
            self::PaymentsView => 'Melihat data pembayaran',
            self::PaymentsVerify => 'Memverifikasi pembayaran',
            self::PaymentsReject => 'Menolak pembayaran',
            self::SelectionView => 'Melihat data seleksi',
            self::SelectionManage => 'Menetapkan keputusan seleksi',
            self::SelectionAssess => 'Menilai komponen seleksi',
            self::SelectionPublish => 'Mengumumkan hasil seleksi',
            self::WawancaraAssess => 'Menilai wawancara',
            self::ExamSchedulesManage => 'Mengelola jadwal ujian',
            self::ExamAttendanceManage => 'Mengelola kehadiran ujian',
            self::MasterManage => 'Mengelola master data PMB',
            self::CommitteesManage => 'Mengelola kepanitiaan PMB',
            self::UsersView => 'Melihat daftar pengguna',
            self::UsersCreate => 'Menambah pengguna',
            self::UsersUpdate => 'Mengubah pengguna',
            self::UsersDeactivate => 'Mengaktifkan/menonaktifkan pengguna',
            self::UsersAssignRoles => 'Menetapkan role pengguna',
            self::UsersManage => 'Mengelola pengguna (lama)',
            self::RolesManage => 'Mengelola role',
            self::PermissionsManage => 'Mengelola permission',
            self::ScopesManage => 'Mengelola data scope pengguna',
            self::AssignmentsView => 'Melihat penugasan petugas',
            self::AssignmentsManage => 'Mengelola penugasan petugas',
            self::SettingsView => 'Melihat pengaturan',
            self::SettingsUpdate => 'Mengubah pengaturan',
            self::SettingsManage => 'Mengelola pengaturan (lama)',
            self::ActivityView => 'Melihat log aktivitas',
        };
    }

    /**
     * Permissions that change data. External accounts are read-only and are
     * rejected for these permissions even when a role template grants them.
     */
    public function isWrite(): bool
    {
        return in_array($this, [
            self::ApplicationsVerify,
            self::DocumentsVerify,
            self::DocumentsReject,
            self::PaymentsVerify,
            self::PaymentsReject,
            self::SelectionManage,
            self::SelectionAssess,
            self::SelectionPublish,
            self::WawancaraAssess,
            self::ExamSchedulesManage,
            self::ExamAttendanceManage,
            self::MasterManage,
            self::CommitteesManage,
            self::UsersCreate,
            self::UsersUpdate,
            self::UsersDeactivate,
            self::UsersAssignRoles,
            self::UsersManage,
            self::RolesManage,
            self::PermissionsManage,
            self::ScopesManage,
            self::AssignmentsManage,
            self::SettingsUpdate,
            self::SettingsManage,
        ], true);
    }
}
