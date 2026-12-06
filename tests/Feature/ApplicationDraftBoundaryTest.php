<?php

use App\Enums\ApplicationStatus;
use App\Livewire\Camaba\Wizard;
use App\Models\AdmissionPath;
use App\Models\AdmissionWave;
use App\Models\Application;
use App\Models\StudyProgram;
use App\Services\ApplicationService;
use Livewire\Livewire;

beforeEach(function () {
    $this->withoutVite();
    seedPmb();
});

test('new account dashboard shows account-created state and creates no application', function () {
    $camaba = makeCamaba();
    $defaultProgram = StudyProgram::active()->orderBy('sort_order')->firstOrFail();
    $wave = AdmissionWave::query()->where('is_active', true)->firstOrFail();

    $this->actingAs($camaba)
        ->get(route('camaba.dashboard'))
        ->assertOk()
        ->assertSee('Akun Anda berhasil dibuat')
        ->assertSee('belum memulai pendaftaran')
        ->assertDontSee('Ringkasan Pilihan')
        ->assertDontSee($defaultProgram->name)
        ->assertDontSee($wave->name);

    expect(Application::query()->where('user_id', $camaba->id)->count())->toBe(0);

    // Reading any other portal page must not create an application either.
    foreach (['camaba.dokumen', 'camaba.pembayaran', 'camaba.hasil', 'camaba.exam-schedule'] as $route) {
        $this->get(route($route))->assertOk();
    }

    expect(Application::query()->where('user_id', $camaba->id)->count())->toBe(0);
});

test('starting the form creates a draft without default path wave or program', function () {
    $camaba = makeCamaba();
    $this->actingAs($camaba);

    $this->get(route('camaba.formulir'))->assertOk();

    $application = Application::query()->where('user_id', $camaba->id)->firstOrFail();

    expect($application->status)->toBe(ApplicationStatus::Draft)
        ->and($application->submitted_at)->toBeNull()
        ->and($application->registration_number)->toBeNull()
        ->and($application->admission_path_id)->toBeNull()
        ->and($application->admission_wave_id)->toBeNull()
        ->and($application->study_program_choice_1_id)->toBeNull()
        ->and($application->study_program_choice_2_id)->toBeNull();

    $defaultProgram = StudyProgram::active()->orderBy('sort_order')->firstOrFail();

    $this->get(route('camaba.dashboard'))
        ->assertOk()
        ->assertSee('belum memilih jalur masuk serta program studi')
        ->assertDontSee($defaultProgram->name);
});

test('choosing one program on a draft is saved but not treated as submitted', function () {
    $camaba = makeCamaba();
    $service = app(ApplicationService::class);

    $chosen = StudyProgram::active()->orderBy('sort_order')->skip(1)->firstOrFail();
    $path = AdmissionPath::active()->firstOrFail();
    $wave = AdmissionWave::query()->where('is_active', true)->firstOrFail();

    $application = $service->startDraftFor($camaba);
    $service->saveChoices($application, [
        'admission_path_id' => $path->id,
        'admission_wave_id' => $wave->id,
        'study_program_choice_1_id' => $chosen->id,
        'study_program_choice_2_id' => null,
    ]);

    $application->refresh();

    expect($application->status)->toBe(ApplicationStatus::Draft)
        ->and($application->submitted_at)->toBeNull()
        ->and($application->registration_number)->toBeNull()
        ->and($application->study_program_choice_1_id)->toBe($chosen->id)
        ->and($application->study_program_choice_2_id)->toBeNull();

    $this->actingAs($camaba)
        ->get(route('camaba.dashboard'))
        ->assertOk()
        ->assertSee($chosen->name)
        ->assertSee($wave->name)
        ->assertSee('Draf — belum diajukan')
        ->assertSee('belum dikirim');
});

test('submitting requires an explicitly chosen path and first program', function () {
    $camaba = makeCamaba();
    $service = app(ApplicationService::class);

    $application = $service->startDraftFor($camaba);
    completeApplicantData($application);
    attachRequiredDocuments($application);

    // Simulate a draft whose choices were never saved.
    $application->forceFill([
        'admission_path_id' => null,
        'study_program_choice_1_id' => null,
        'study_program_choice_2_id' => null,
    ])->save();

    expect(fn () => $service->submit($application->fresh()))
        ->toThrow(RuntimeException::class, 'Pilihan program studi pertama belum dipilih');

    expect($application->fresh()->status)->toBe(ApplicationStatus::Draft)
        ->and($application->fresh()->submitted_at)->toBeNull();
});

test('submitted choices stay consistent after logging in again', function () {
    $camaba = makeCamaba();
    $service = app(ApplicationService::class);
    $this->actingAs($camaba);

    $application = $service->startDraftFor($camaba);
    completeApplicantData($application);
    attachRequiredDocuments($application);

    $chosen = StudyProgram::active()->orderBy('sort_order')->skip(2)->firstOrFail();
    $path = AdmissionPath::active()->firstOrFail();
    $service->saveChoices($application->fresh(), [
        'admission_path_id' => $path->id,
        'admission_wave_id' => $application->fresh()->admission_wave_id,
        'study_program_choice_1_id' => $chosen->id,
        'study_program_choice_2_id' => null,
    ]);

    $application = $service->submit($application->fresh());

    expect($application->status)->toBe(ApplicationStatus::Submitted)
        ->and($application->study_program_choice_1_id)->toBe($chosen->id)
        ->and($application->submitted_at)->not->toBeNull();

    $this->get(route('camaba.dashboard'))
        ->assertOk()
        ->assertSee($chosen->name)
        ->assertDontSee('Draf — belum diajukan');

    auth()->logout();
    $this->actingAs($camaba->fresh());

    $this->get(route('camaba.dashboard'))
        ->assertOk()
        ->assertSee($chosen->name);

    expect(Application::query()->where('user_id', $camaba->id)->count())->toBe(1);
});

test('wizard starts a choice-free draft for a freshly registered account', function () {
    $camaba = makeCamaba();
    $this->actingAs($camaba);

    Livewire::test(Wizard::class)
        ->assertSet('study_program_choice_1_id', null)
        ->assertSet('study_program_choice_2_id', null)
        ->assertSet('admission_path_id', null)
        ->assertSet('admission_wave_id', null);

    $application = Application::query()->where('user_id', $camaba->id)->firstOrFail();

    expect($application->status)->toBe(ApplicationStatus::Draft)
        ->and($application->study_program_choice_1_id)->toBeNull();
});
