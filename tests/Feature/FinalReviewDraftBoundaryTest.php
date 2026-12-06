<?php

use App\Enums\ApplicationStatus;
use App\Models\AcademicYear;
use App\Models\AdmissionPath;
use App\Models\AdmissionPeriod;
use App\Models\Application;
use App\Models\StudyProgram;
use App\Services\ApplicationService;
use Livewire\Livewire;

beforeEach(function () {
    $this->withoutVite();
    seedPmb();
});

test('admin surfaces render legacy submitted data and null-choice drafts without errors', function () {
    $admin = makeUser('admin');
    $service = app(ApplicationService::class);

    // Legacy-style submitted application with fully stored choices.
    $legacyCamaba = makeCamaba();
    $legacy = makeSubmittedApplication($legacyCamaba, $admin);
    $legacyFields = $legacy->only([
        'status', 'registration_number', 'submitted_at',
        'admission_period_id', 'admission_wave_id', 'admission_path_id',
        'study_program_choice_1_id', 'study_program_choice_2_id',
    ]);

    // Brand-new draft that has not chosen path/program/wave yet.
    $draftCamaba = makeCamaba();
    $draft = $service->startDraftFor($draftCamaba);

    expect($draft->study_program_choice_1_id)->toBeNull()
        ->and($draft->admission_path_id)->toBeNull();

    $this->actingAs($admin);

    $this->get(route('admin.dashboard'))->assertOk();
    $this->get(route('admin.applications.index'))->assertOk();
    $this->get(route('admin.applications.show', $legacy))->assertOk();
    $this->get(route('admin.applications.show', $legacy).'?tab=formulir')
        ->assertOk()
        ->assertSee($legacy->registration_number)
        ->assertSee($legacy->firstChoice->name);
    $this->get(route('admin.applications.show', $draft))->assertOk();
    $this->get(route('admin.selection.index'))->assertOk();

    $legacyAfter = $legacy->fresh()->only(array_keys($legacyFields));

    expect($legacyAfter['status'])->toBe($legacyFields['status'])
        ->and($legacyAfter['registration_number'])->toBe($legacyFields['registration_number'])
        ->and((string) $legacyAfter['submitted_at'])->toBe((string) $legacyFields['submitted_at'])
        ->and($legacyAfter['admission_period_id'])->toBe($legacyFields['admission_period_id'])
        ->and($legacyAfter['admission_wave_id'])->toBe($legacyFields['admission_wave_id'])
        ->and($legacyAfter['admission_path_id'])->toBe($legacyFields['admission_path_id'])
        ->and($legacyAfter['study_program_choice_1_id'])->toBe($legacyFields['study_program_choice_1_id'])
        ->and($legacyAfter['study_program_choice_2_id'])->toBe($legacyFields['study_program_choice_2_id']);
});

test('camaba cannot see or modify another camaba draft via dashboard or livewire tampering', function () {
    $service = app(ApplicationService::class);

    $owner = makeCamaba();
    $other = makeCamaba();

    $chosen = StudyProgram::active()->orderBy('sort_order')->skip(2)->firstOrFail();
    $path = AdmissionPath::active()->firstOrFail();

    $ownerApp = $service->startDraftFor($owner);
    $service->saveChoices($ownerApp, [
        'admission_path_id' => $path->id,
        'admission_wave_id' => null,
        'study_program_choice_1_id' => $chosen->id,
        'study_program_choice_2_id' => null,
    ]);

    $this->actingAs($other)
        ->get(route('camaba.dashboard'))
        ->assertOk()
        ->assertDontSee($chosen->name);

    expect(Application::query()->where('user_id', $other->id)->count())->toBe(0);

    // Tamper attempt: point the stage-2 component at the owner's application
    // and try to confirm choices onto it. The owner's record must not change
    // because confirmation always operates on the authenticated applicant.
    $tamperProgram = StudyProgram::active()->orderBy('sort_order')->skip(3)->firstOrFail();

    Livewire::test(\App\Livewire\Camaba\Start::class)
        ->assertSet('study_program_choice_1_id', null)
        ->set('application', $ownerApp->fresh())
        ->set('admission_path_id', $path->id)
        ->set('study_program_choice_1_id', $tamperProgram->id)
        ->call('confirm');

    $ownerAfter = $ownerApp->fresh();

    expect($ownerAfter->study_program_choice_1_id)->toBe($chosen->id)
        ->and($ownerAfter->status)->toBe(ApplicationStatus::Draft)
        ->and($ownerAfter->submitted_at)->toBeNull();
});

test('period rollover keeps previous submitted application untouched and creates nothing on read', function () {
    $admin = makeUser('admin');
    $camaba = makeCamaba();
    $service = app(ApplicationService::class);

    $legacy = makeSubmittedApplication($camaba, $admin);
    $legacyFields = $legacy->only([
        'status', 'registration_number', 'submitted_at',
        'admission_period_id', 'admission_wave_id', 'admission_path_id',
        'study_program_choice_1_id', 'study_program_choice_2_id',
    ]);

    // Close the seeded period and open a newer one.
    AdmissionPeriod::query()->update(['is_active' => false]);
    $newer = AdmissionPeriod::create([
        'academic_year_id' => AcademicYear::firstOrFail()->id,
        'name' => 'PMB Periode Berikutnya (Review)',
        'slug' => 'pmb-berikutnya-review',
        'registration_start' => now()->subDay(),
        'registration_end' => now()->addDays(30),
        'is_active' => true,
    ]);

    $this->actingAs($camaba);

    // Read-only dashboard in the new period: not started yet, and the old
    // registration must not leak into the new-period portal (incl. sidebar).
    $this->get(route('camaba.dashboard'))
        ->assertOk()
        ->assertSee('belum memulai pendaftaran')
        ->assertDontSee($legacy->registration_number);

    expect(Application::query()->where('user_id', $camaba->id)->count())->toBe(1)
        ->and($service->currentFor($camaba->fresh()))->toBeNull();

    // Starting the form creates the new period's draft only.
    $this->get(route('camaba.formulir'))->assertOk();

    $newDraft = Application::query()->where('user_id', $camaba->id)->latest('id')->firstOrFail();

    expect(Application::query()->where('user_id', $camaba->id)->count())->toBe(2)
        ->and($newDraft->id)->not->toBe($legacy->id)
        ->and($newDraft->admission_period_id)->toBe($newer->id)
        ->and($newDraft->status)->toBe(ApplicationStatus::Draft)
        ->and($newDraft->study_program_choice_1_id)->toBeNull()
        ->and($service->currentFor($camaba->fresh())->id)->toBe($newDraft->id);

    // Previous period record is byte-for-byte the same applicant-visible data.
    $legacyAfter = $legacy->fresh()->only(array_keys($legacyFields));

    expect($legacyAfter['status'])->toBe($legacyFields['status'])
        ->and($legacyAfter['registration_number'])->toBe($legacyFields['registration_number'])
        ->and((string) $legacyAfter['submitted_at'])->toBe((string) $legacyFields['submitted_at'])
        ->and($legacyAfter['admission_period_id'])->toBe($legacyFields['admission_period_id'])
        ->and($legacyAfter['admission_wave_id'])->toBe($legacyFields['admission_wave_id'])
        ->and($legacyAfter['admission_path_id'])->toBe($legacyFields['admission_path_id'])
        ->and($legacyAfter['study_program_choice_1_id'])->toBe($legacyFields['study_program_choice_1_id'])
        ->and($legacyAfter['study_program_choice_2_id'])->toBe($legacyFields['study_program_choice_2_id']);

    // History remains readable when no period is open.
    AdmissionPeriod::query()->update(['is_active' => false]);

    expect($service->currentFor($camaba->fresh())?->id)->toBe($newDraft->id)
        ->and(Application::query()->where('user_id', $camaba->id)->count())->toBe(2);
});
