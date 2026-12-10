<?php

use App\Enums\Permission;
use App\Http\Controllers\ActiveRoleController;
use App\Http\Controllers\CommitteeDecreeController;
use App\Http\Controllers\ExamCardController;
use App\Http\Controllers\PaymentReceiptController;
use App\Http\Controllers\PrivateFileController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\PublicController;
use App\Livewire\Admin\Applications\Index as AdminApplicationsIndex;
use App\Livewire\Admin\Applications\Show as AdminApplicationsShow;
use App\Livewire\Admin\Assignments\Index as AssignmentsIndex;
use App\Livewire\Admin\Committees\Index as CommitteeIndex;
use App\Livewire\Admin\Dashboard as AdminDashboard;
use App\Livewire\Admin\Documents\VerificationQueue;
use App\Livewire\Admin\Exam\Attendance as ExamAttendance;
use App\Livewire\Admin\Exam\Participants as ExamParticipants;
use App\Livewire\Admin\Exam\Schedules as ExamSchedules;
use App\Livewire\Admin\Exam\Settings as ExamSettings;
use App\Livewire\Admin\Logs\Index as AdminLogs;
use App\Livewire\Admin\Master\FacilityManager;
use App\Livewire\Admin\Master\PathManager;
use App\Livewire\Admin\Master\PaymentMethodManager;
use App\Livewire\Admin\Master\PeriodManager;
use App\Livewire\Admin\Master\ProgramManager;
use App\Livewire\Admin\Master\RequirementManager;
use App\Livewire\Admin\Payments\VerificationQueue as PaymentQueue;
use App\Livewire\Admin\Permissions\Index as PermissionsIndex;
use App\Livewire\Admin\Referrals\CommissionShow;
use App\Livewire\Admin\Referrals\Index as ReferralsIndex;
use App\Livewire\Admin\Referrals\LegacyMapping;
use App\Livewire\Admin\Referrals\PayoutCreate;
use App\Livewire\Admin\Referrals\Payouts;
use App\Livewire\Admin\Referrals\PayoutShow;
use App\Livewire\Admin\Referrals\Reconciliation;
use App\Livewire\Admin\Referrals\Reports;
use App\Livewire\Admin\Referrals\Settings as ReferralSettings;
use App\Livewire\Admin\Reports\PmbReport;
use App\Livewire\Admin\Roles\Index as RolesIndex;
use App\Livewire\Admin\Selection\Index as SelectionIndex;
use App\Livewire\Admin\Settings\Index as SettingsIndex;
use App\Livewire\Admin\Users\Index as UsersIndex;
use App\Livewire\Camaba\Dashboard as CamabaDashboard;
use App\Livewire\Camaba\Documents as CamabaDocuments;
use App\Livewire\Camaba\ExamSchedule as CamabaExamSchedule;
use App\Livewire\Camaba\Notifications as CamabaNotifications;
use App\Livewire\Camaba\Payment as CamabaPayment;
use App\Livewire\Camaba\Result as CamabaResult;
use App\Livewire\Camaba\Start as CamabaStart;
use App\Livewire\Camaba\Wizard as CamabaWizard;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Halaman publik (data-driven dari database)
|--------------------------------------------------------------------------
*/
Route::get('/', [PublicController::class, 'home'])->name('home');
Route::get('/program-studi', [PublicController::class, 'programs'])->name('public.programs');
Route::get('/persyaratan', [PublicController::class, 'requirements'])->name('public.requirements');
Route::get('/biaya', [PublicController::class, 'fees'])->name('public.fees');
Route::get('/jadwal', [PublicController::class, 'schedule'])->name('public.schedule');
Route::get('/panduan', [PublicController::class, 'guide'])->name('public.guide');
Route::get('/pengumuman', [PublicController::class, 'announcements'])->name('public.announcements');
Route::get('/pengumuman/{slug}', [PublicController::class, 'announcement'])->name('public.announcement');
Route::get('/faq', [PublicController::class, 'faq'])->name('public.faq');
Route::get('/kontak', [PublicController::class, 'contact'])->name('public.contact');

/*
|--------------------------------------------------------------------------
| Berkas privat (dokumen & bukti pembayaran)
|--------------------------------------------------------------------------
*/
Route::middleware(['auth', 'verified', 'active'])->group(function () {
    Route::get('/berkas/dokumen/{document}', [PrivateFileController::class, 'document'])->name('files.document');
    Route::get('/berkas/dokumen-versi/{version}', [PrivateFileController::class, 'documentVersion'])->name('files.document.version');
    Route::get('/berkas/pembayaran/{payment}', [PrivateFileController::class, 'payment'])->name('files.payment');
    Route::get('/berkas/pembayaran-versi/{submission}', [PrivateFileController::class, 'paymentSubmission'])->name('files.payment.submission');
});

/*
|--------------------------------------------------------------------------
| Portal calon mahasiswa
|--------------------------------------------------------------------------
*/
Route::middleware(['auth', 'verified', 'active', 'applicant'])
    ->prefix('portal')
    ->name('camaba.')
    ->group(function () {
        Route::get('/dashboard', CamabaDashboard::class)->name('dashboard');
        Route::get('/mulai', CamabaStart::class)->name('mulai');
        Route::get('/formulir', CamabaWizard::class)->name('formulir');
        Route::get('/dokumen', CamabaDocuments::class)->name('dokumen');
        Route::get('/pembayaran', CamabaPayment::class)->name('pembayaran');
        Route::get('/pembayaran/{payment}/kuitansi', PaymentReceiptController::class)->name('pembayaran.receipt');
        Route::get('/jadwal-ujian', CamabaExamSchedule::class)->name('exam-schedule');
        Route::get('/jadwal-ujian/{participant}/kartu', ExamCardController::class)->name('exam-card');
        Route::get('/hasil', CamabaResult::class)->name('hasil');
        Route::get('/notifikasi', CamabaNotifications::class)->name('notifications');
    });

/*
|--------------------------------------------------------------------------
| Panel petugas PMB
|--------------------------------------------------------------------------
*/
Route::middleware(['auth', 'verified', 'active', 'staff'])
    ->prefix('admin')
    ->name('admin.')
    ->group(function () {
        Route::post('/switch-role', [ActiveRoleController::class, 'update'])->name('switch-role');

        Route::get('/dashboard', AdminDashboard::class)
            ->middleware('permission:applications.viewAny')->name('dashboard');
        Route::get('/pendaftar', AdminApplicationsIndex::class)
            ->middleware('permission:applications.viewAny')->name('applications.index');
        Route::get('/pendaftar/{application}', AdminApplicationsShow::class)
            ->middleware('permission:applications.view')->name('applications.show');
        Route::get('/verifikasi-pembayaran', PaymentQueue::class)
            ->middleware('permission:payments.view')->name('payments.index');
        Route::get('/referensi-komisi', ReferralsIndex::class)
            ->middleware('permission:referrals.manage')->name('referrals.index');
        Route::get('/referensi-komisi/pengaturan', ReferralSettings::class)
            ->middleware('permission:referrals.manage')->name('referrals.settings');
        Route::get('/referensi-komisi/pemetaan-referer', LegacyMapping::class)
            ->middleware('permission:referrals.manage')->name('referrals.mapping');
        Route::get('/referensi-komisi/laporan', Reports::class)
            ->middleware('permission:referrals.manage')->name('referrals.reports');
        Route::get('/referensi-komisi/laporan/ekspor', \App\Http\Controllers\CommissionReportExportController::class)
            ->middleware('permission:referrals.manage')->name('referrals.reports.export');
        Route::get('/referensi-komisi/rekonsiliasi', Reconciliation::class)
            ->middleware('permission:referrals.manage')->name('referrals.reconciliation');
        Route::get('/laporan-pmb', PmbReport::class)
            ->middleware('permission:applications.viewAny,payments.view,selection.view,documents.view')->name('reports.pmb');
        Route::get('/laporan-pmb/ekspor', \App\Http\Controllers\PmbReportExportController::class)
            ->middleware('permission:applications.viewAny,payments.view,selection.view,documents.view')->name('reports.pmb.export');
        Route::get('/referensi-komisi/pembayaran/{payout}/bukti', [PrivateFileController::class, 'payoutProof'])
            ->middleware('permission:referrals.manage')->name('referrals.payouts.proof');
        Route::get('/referensi-komisi/pembayaran', Payouts::class)
            ->middleware('permission:referrals.manage')->name('referrals.payouts');
        Route::get('/referensi-komisi/pembayaran/buat', PayoutCreate::class)
            ->middleware('permission:referrals.manage')->name('referrals.payouts.create');
        Route::get('/referensi-komisi/pembayaran/{payout}', PayoutShow::class)
            ->middleware('permission:referrals.manage')->name('referrals.payouts.show');
        // Registered after every static single-segment sibling so the
        // wildcard can never shadow pengaturan/pemetaan/laporan/etc.
        Route::get('/referensi-komisi/{commission}', CommissionShow::class)
            ->middleware('permission:referrals.manage')->name('referrals.commissions.show');
        Route::get('/pembayaran/{payment}/kuitansi', PaymentReceiptController::class)
            ->middleware('permission:payments.view')->name('payments.receipt');
        Route::get('/verifikasi-dokumen', VerificationQueue::class)
            ->middleware('permission:documents.view')->name('documents.index');

        Route::get('/seleksi', SelectionIndex::class)
            ->middleware('permission:selection.view,selection.manage,selection.assess,wawancara.assess')->name('selection.index');
        Route::get('/log-aktivitas', AdminLogs::class)
            ->middleware('permission:activity.view')->name('logs');

        Route::get('/ujian/pengaturan', ExamSettings::class)
            ->middleware('permission:exam.schedules.manage')->name('exam.settings');
        Route::get('/ujian/jadwal', ExamSchedules::class)
            ->middleware('permission:exam.schedules.manage')->name('exam.schedules.index');
        Route::get('/ujian/peserta', ExamParticipants::class)
            ->middleware('permission:exam.schedules.manage')->name('exam.participants');
        Route::get('/ujian/kehadiran', ExamAttendance::class)
            ->middleware('permission:exam.attendance.manage')->name('exam.attendance');

        Route::get('/master/program-studi', ProgramManager::class)
            ->middleware('permission:master.manage')->name('master.programs');
        Route::get('/master/fasilitas', FacilityManager::class)
            ->middleware('permission:master.manage')->name('master.facilities');
        Route::get('/master/periode', PeriodManager::class)
            ->middleware('permission:master.manage')->name('master.periods');
        Route::get('/kepanitiaan', CommitteeIndex::class)
            ->middleware('permission:committees.manage')->name('committees.index');
        Route::get('/kepanitiaan/sk/{decree}', CommitteeDecreeController::class)
            ->middleware('permission:committees.manage')->name('committees.decree');
        Route::get('/master/jalur', PathManager::class)
            ->middleware('permission:master.manage')->name('master.paths');
        Route::get('/master/persyaratan', RequirementManager::class)
            ->middleware('permission:master.manage')->name('master.requirements');
        Route::get('/master/pembayaran', PaymentMethodManager::class)
            ->middleware('permission:master.manage')->name('master.payment-methods');
        Route::get('/pengaturan', SettingsIndex::class)
            ->middleware('permission:settings.view,settings.update')->name('settings');

        Route::get('/pengguna', UsersIndex::class)
            ->middleware('permission:users.view')->name('users');
        Route::get('/role', RolesIndex::class)
            ->middleware('permission:roles.manage')->name('roles');
        Route::get('/permission', PermissionsIndex::class)
            ->middleware('permission:permissions.manage')->name('permissions');
        Route::get('/penugasan', AssignmentsIndex::class)
            ->middleware('permission:assignments.view')->name('assignments');
    });

/*
|--------------------------------------------------------------------------
| Autentikasi & redirect
|--------------------------------------------------------------------------
*/
Route::get('/dashboard', function () {
    $user = auth()->user();

    if (! $user?->isStaff()) {
        return redirect()->route('camaba.dashboard');
    }

    // Staff land on a workspace they can actually open: the general
    // dashboard requires applications.viewAny, which task-only roles
    // (exam proctors, interviewers) intentionally do not hold.
    if ($user->hasPermission(Permission::ApplicationsViewAny)) {
        return redirect()->route('admin.dashboard');
    }

    if ($user->hasPermission(Permission::ExamAttendanceManage)) {
        return redirect()->route('admin.exam.attendance');
    }

    if ($user->hasPermission(Permission::SelectionView)
        || $user->hasPermission(Permission::WawancaraAssess)
        || $user->hasPermission(Permission::SelectionAssess)) {
        return redirect()->route('admin.selection.index');
    }

    if ($user->hasPermission(Permission::ExamSchedulesManage)) {
        return redirect()->route('admin.exam.schedules.index');
    }

    return redirect()->route('admin.dashboard');
})->middleware(['auth', 'verified', 'active'])->name('dashboard');

Route::middleware(['auth', 'active'])->group(function () {
    Route::get('profile', [ProfileController::class, 'edit'])->name('profile');
    Route::patch('profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::put('profile/password', [ProfileController::class, 'updatePassword'])->name('profile.password');
});

Route::post('/logout', function () {
    Auth::guard('web')->logout();
    request()->session()->invalidate();
    request()->session()->regenerateToken();

    return redirect()->route('home');
})->name('logout');

require __DIR__.'/auth.php';
