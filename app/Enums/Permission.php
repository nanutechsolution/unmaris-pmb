<?php

namespace App\Enums;

enum Permission: string
{
    case ApplicationsViewAny = 'applications.viewAny';
    case ApplicationsView = 'applications.view';
    case ApplicationsVerify = 'applications.verify';
    case DocumentsVerify = 'documents.verify';
    case PaymentsVerify = 'payments.verify';
    case SelectionManage = 'selection.manage';
    case ExamSchedulesManage = 'exam.schedules.manage';
    case ExamAttendanceManage = 'exam.attendance.manage';
    case MasterManage = 'master.manage';
    case CommitteesManage = 'committees.manage';
    case UsersManage = 'users.manage';
    case SettingsManage = 'settings.manage';
    case ActivityView = 'activity.view';

    public function label(): string
    {
        return match ($this) {
            self::ApplicationsViewAny => 'Melihat daftar pendaftar',
            self::ApplicationsView => 'Melihat detail pendaftaran',
            self::ApplicationsVerify => 'Memverifikasi data pendaftaran',
            self::DocumentsVerify => 'Memverifikasi dokumen',
            self::PaymentsVerify => 'Memverifikasi pembayaran',
            self::SelectionManage => 'Mengelola seleksi & kelulusan',
            self::ExamSchedulesManage => 'Mengelola jadwal ujian',
            self::ExamAttendanceManage => 'Mengelola kehadiran ujian',
            self::MasterManage => 'Mengelola master data PMB',
            self::CommitteesManage => 'Mengelola kepanitiaan PMB',
            self::UsersManage => 'Mengelola pengguna',
            self::SettingsManage => 'Mengelola pengaturan & konten',
            self::ActivityView => 'Melihat log aktivitas',
        };
    }
}
