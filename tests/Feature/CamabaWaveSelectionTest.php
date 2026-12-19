<?php

use App\Livewire\Admin\Master\PeriodManager;
use App\Livewire\Camaba\Start;
use App\Models\AdmissionPath;
use App\Models\AdmissionPeriod;
use App\Models\AdmissionWave;
use App\Models\Application;
use App\Models\StudyProgram;
use App\Services\ApplicationService;
use Livewire\Livewire;

beforeEach(function () {
    $this->withoutVite();
    seedPmb();
});

test('mulai page only lists active waves that are inside their registration window', function () {
    $period = AdmissionPeriod::current();
    AdmissionWave::query()->update(['is_active' => false]);

    $open = AdmissionWave::create([
        'admission_period_id' => $period->id,
        'name' => 'Gelombang Aktif Uji',
        'registration_start' => now()->subDay()->toDateString(),
        'registration_end' => now()->addDays(10)->toDateString(),
        'is_active' => true,
        'sort_order' => 1,
    ]);
    $future = AdmissionWave::create([
        'admission_period_id' => $period->id,
        'name' => 'Gelombang Belum Dibuka Uji',
        'registration_start' => now()->addDays(20)->toDateString(),
        'registration_end' => now()->addDays(30)->toDateString(),
        'is_active' => true,
        'sort_order' => 2,
    ]);
    $inactive = AdmissionWave::create([
        'admission_period_id' => $period->id,
        'name' => 'Gelombang Nonaktif Uji',
        'registration_start' => now()->subDay()->toDateString(),
        'registration_end' => now()->addDays(10)->toDateString(),
        'is_active' => false,
        'sort_order' => 3,
    ]);

    $this->actingAs(makeCamaba());

    $this->get(route('camaba.mulai'))
        ->assertOk()
        ->assertSee($open->name)
        ->assertDontSee($future->name)
        ->assertDontSee($inactive->name);
});

test('applicant cannot confirm or save a wave that is inactive or not yet open', function () {
    $period = AdmissionPeriod::current();
    $wave = AdmissionWave::create([
        'admission_period_id' => $period->id,
        'name' => 'Gelombang Mendatang Uji',
        'registration_start' => now()->addDays(5)->toDateString(),
        'registration_end' => now()->addDays(20)->toDateString(),
        'is_active' => true,
        'sort_order' => 99,
    ]);
    $path = AdmissionPath::active()->firstOrFail();
    $program = StudyProgram::active()->orderBy('sort_order')->firstOrFail();

    $camaba = makeCamaba();
    $this->actingAs($camaba);

    Livewire::test(Start::class)
        ->set('admission_path_id', $path->id)
        ->set('admission_wave_id', $wave->id)
        ->set('study_program_choice_1_id', $program->id)
        ->set('registration_source', 'instagram')
        ->call('confirm')
        ->assertHasErrors('admission_wave_id');

    expect(Application::query()->where('user_id', $camaba->id)->first()?->payment)->toBeNull();

    $application = app(ApplicationService::class)->startDraftFor($camaba);
    expect(fn () => app(ApplicationService::class)->startApplication($camaba, [
        'admission_path_id' => $path->id,
        'admission_wave_id' => $wave->id,
        'study_program_choice_1_id' => $program->id,
        'study_program_choice_2_id' => null,
        'registration_source' => 'instagram',
        'registration_source_notes' => null,
    ]))->toThrow(RuntimeException::class, 'tidak aktif atau sudah di luar jadwal');

    expect(fn () => app(ApplicationService::class)->saveChoices($application, [
        'admission_path_id' => $path->id,
        'admission_wave_id' => $wave->id,
        'study_program_choice_1_id' => $program->id,
        'study_program_choice_2_id' => null,
    ]))->toThrow(RuntimeException::class, 'tidak aktif atau sudah di luar jadwal');
});

test('stored wave that is no longer open is not preselected on the mulai page', function () {
    $period = AdmissionPeriod::current();
    $closed = AdmissionWave::create([
        'admission_period_id' => $period->id,
        'name' => 'Gelombang Sudah Tutup Uji',
        'registration_start' => now()->subDays(20)->toDateString(),
        'registration_end' => now()->subDay()->toDateString(),
        'is_active' => true,
        'sort_order' => 98,
    ]);

    $camaba = makeCamaba();
    $application = app(ApplicationService::class)->startDraftFor($camaba);
    $application->forceFill(['admission_wave_id' => $closed->id])->save();

    $this->actingAs($camaba);

    Livewire::test(Start::class)
        ->assertSet('admission_wave_id', null)
        ->assertDontSee($closed->name);
});

test('admin wave form can deactivate a wave and shows its status', function () {
    $period = AdmissionPeriod::current();
    $wave = AdmissionWave::create([
        'admission_period_id' => $period->id,
        'name' => 'Gelombang Uji Admin',
        'registration_start' => now()->subDay()->toDateString(),
        'registration_end' => now()->addDays(10)->toDateString(),
        'is_active' => true,
        'sort_order' => 97,
    ]);

    $this->actingAs(makeUser('admin'));

    Livewire::test(PeriodManager::class)
        ->assertSee('Gelombang Uji Admin')
        ->call('editWave', $wave->id)
        ->set('waveForm.is_active', false)
        ->call('saveWave')
        ->assertHasNoErrors()
        ->assertSee('Nonaktif');

    expect($wave->fresh()->is_active)->toBeFalse();
});
