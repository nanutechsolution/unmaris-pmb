<?php

use App\Http\Controllers\CommitteeDecreeController;
use App\Http\Controllers\ExamCardController;
use App\Http\Controllers\PrivateFileController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\PublicController;
use App\Livewire\Admin\Applications\Index as AdminApplicationsIndex;
use App\Livewire\Admin\Applications\Show as AdminApplicationsShow;
use App\Livewire\Admin\Committees\Index as CommitteeIndex;
use App\Livewire\Admin\Dashboard as AdminDashboard;
use App\Livewire\Admin\Documents\VerificationQueue;
use App\Livewire\Admin\Exam\Attendance as ExamAttendance;
use App\Livewire\Admin\Exam\Participants as ExamParticipants;
use App\Livewire\Admin\Exam\Schedules as ExamSchedules;
use App\Livewire\Admin\Exam\Settings as ExamSettings;
use App\Livewire\Admin\Logs\Index as AdminLogs;
use App\Livewire\Admin\Master\PathManager;
use App\Livewire\Admin\Master\PaymentMethodManager;
use App\Livewire\Admin\Master\PeriodManager;
use App\Livewire\Admin\Master\ProgramManager;
use App\Livewire\Admin\Master\RequirementManager;
use App\Livewire\Admin\Payments\VerificationQueue as PaymentQueue;
use App\Livewire\Admin\Selection\Index as SelectionIndex;
use App\Livewire\Admin\Settings\Index as SettingsIndex;
use App\Livewire\Admin\Users\Index as UsersIndex;
use App\Livewire\Camaba\Dashboard as CamabaDashboard;
use App\Livewire\Camaba\Documents as CamabaDocuments;
use App\Livewire\Camaba\ExamSchedule as CamabaExamSchedule;
use App\Livewire\Camaba\Payment as CamabaPayment;
use App\Livewire\Camaba\Result as CamabaResult;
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
Route::middleware(['auth', 'verified', 'active', 'role:camaba'])
    ->prefix('portal')
    ->name('camaba.')
    ->group(function () {
        Route::get('/dashboard', CamabaDashboard::class)->name('dashboard');
        Route::get('/formulir', CamabaWizard::class)->name('formulir');
        Route::get('/dokumen', CamabaDocuments::class)->name('dokumen');
        Route::get('/pembayaran', CamabaPayment::class)->name('pembayaran');
        Route::get('/jadwal-ujian', CamabaExamSchedule::class)->name('exam-schedule');
        Route::get('/jadwal-ujian/{participant}/kartu', ExamCardController::class)->name('exam-card');
        Route::get('/hasil', CamabaResult::class)->name('hasil');
    });

/*
|--------------------------------------------------------------------------
| Panel petugas PMB
|--------------------------------------------------------------------------
*/
Route::middleware(['auth', 'verified', 'active', 'role:admin,akademik,keuangan'])
    ->prefix('admin')
    ->name('admin.')
    ->group(function () {
        Route::get('/dashboard', AdminDashboard::class)->name('dashboard');
        Route::get('/pendaftar', AdminApplicationsIndex::class)->name('applications.index');
        Route::get('/pendaftar/{application}', AdminApplicationsShow::class)->name('applications.show');
        Route::get('/verifikasi-pembayaran', PaymentQueue::class)->name('payments.index');
        Route::get('/verifikasi-dokumen', VerificationQueue::class)->name('documents.index');

        Route::middleware('role:admin,akademik')->group(function () {
            Route::get('/seleksi', SelectionIndex::class)->name('selection.index');
            Route::get('/log-aktivitas', AdminLogs::class)->name('logs');

            Route::get('/ujian/pengaturan', ExamSettings::class)->name('exam.settings');
            Route::get('/ujian/jadwal', ExamSchedules::class)->name('exam.schedules.index');
            Route::get('/ujian/peserta', ExamParticipants::class)->name('exam.participants');
            Route::get('/ujian/kehadiran', ExamAttendance::class)->name('exam.attendance');
        });

        Route::middleware('role:admin')->group(function () {
            Route::get('/master/program-studi', ProgramManager::class)->name('master.programs');
            Route::get('/master/periode', PeriodManager::class)->name('master.periods');
            Route::get('/kepanitiaan', CommitteeIndex::class)->name('committees.index');
            Route::get('/kepanitiaan/sk/{decree}', CommitteeDecreeController::class)->name('committees.decree');
            Route::get('/master/jalur', PathManager::class)->name('master.paths');
            Route::get('/master/persyaratan', RequirementManager::class)->name('master.requirements');
            Route::get('/master/pembayaran', PaymentMethodManager::class)->name('master.payment-methods');
            Route::get('/pengaturan', SettingsIndex::class)->name('settings');
            Route::get('/pengguna', UsersIndex::class)->name('users');
        });
    });

/*
|--------------------------------------------------------------------------
| Autentikasi & redirect
|--------------------------------------------------------------------------
*/
Route::get('/dashboard', function () {
    return auth()->user()?->isStaff()
        ? redirect()->route('admin.dashboard')
        : redirect()->route('camaba.dashboard');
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
