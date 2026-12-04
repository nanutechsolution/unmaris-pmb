<?php

use App\Enums\ApplicationStatus;
use App\Enums\SelectionStatus;
use App\Livewire\Admin\Selection\Index as SelectionIndex;
use App\Models\ActivityLog;
use App\Models\StatusHistory;
use App\Services\ApplicationService;
use App\Services\PaymentService;
use App\Services\SelectionService;
use Livewire\Livewire;

beforeEach(function () {
    $this->withoutVite();
    seedPmb();
});

function verifiedApplicationForSelection(): array
{
    $admin = makeUser('admin');
    $camaba = makeCamaba();
    $application = makeSubmittedApplication($camaba, $admin);

    app(PaymentService::class)->verify($application->payment, $admin);
    $application->refresh();

    expect($application->status)->toBe(ApplicationStatus::Verified);

    return [$admin, $camaba, $application];
}

test('a first selection decision needs no correction reason and is not announced automatically', function () {
    [$admin, $camaba, $application] = verifiedApplicationForSelection();

    $selection = app(SelectionService::class)->decide(
        $application,
        SelectionStatus::Passed,
        80,
        90,
        'Lulus pada pilihan pertama.',
        $admin,
        $application->study_program_choice_1_id,
    );

    expect($selection->status)->toBe(SelectionStatus::Passed)
        ->and($selection->announced_at)->toBeNull()
        ->and($selection->decided_by)->toBe($admin->id)
        ->and($application->fresh()->status)->toBe(ApplicationStatus::Accepted)
        ->and(ActivityLog::where('action', 'selection.decided')->exists())->toBeTrue();
});

test('a first decision is blocked until the application is verified', function () {
    $admin = makeUser('admin');
    $application = makeSubmittedApplication(makeCamaba(), $admin);

    expect($application->status)->toBe(ApplicationStatus::Submitted);

    expect(fn () => app(SelectionService::class)->decide(
        $application,
        SelectionStatus::Passed,
        80,
        90,
        'Mencoba melewati verifikasi.',
        $admin,
    ))->toThrow(RuntimeException::class);
});

test('changing a decided selection without a reason is rejected', function () {
    [$admin, , $application] = verifiedApplicationForSelection();

    app(SelectionService::class)->decide(
        $application,
        SelectionStatus::Passed,
        80,
        90,
        'Lulus awal.',
        $admin,
    );

    expect(fn () => app(SelectionService::class)->decide(
        $application->fresh(),
        SelectionStatus::Failed,
        40,
        40,
        'Keputusan diubah.',
        $admin,
    ))->toThrow(RuntimeException::class);

    expect($application->selection->fresh()->status)->toBe(SelectionStatus::Passed);
});

test('an audited correction stores before and after, actor, reason, and resets the announcement', function () {
    [$admin, $camaba, $application] = verifiedApplicationForSelection();
    $service = app(SelectionService::class);

    $service->decide(
        $application,
        SelectionStatus::Passed,
        80,
        90,
        'Lulus awal.',
        $admin,
        $application->study_program_choice_1_id,
    );
    $service->announce($application->fresh(), $admin);

    expect($application->selection->fresh()->announced_at)->not->toBeNull();

    $this->actingAs($admin);

    $service->decide(
        $application->fresh(),
        SelectionStatus::Failed,
        40,
        40,
        'Koreksi hasil rapat.',
        $admin,
        null,
        'Salah input nilai wawancara.',
    );

    $selection = $application->selection->fresh();
    $log = ActivityLog::where('action', 'selection.corrected')->latest('id')->first();

    expect($selection->status)->toBe(SelectionStatus::Failed)
        ->and($selection->announced_at)->toBeNull()
        ->and($selection->announced_by)->toBeNull()
        ->and($application->fresh()->status)->toBe(ApplicationStatus::Rejected)
        ->and($log)->not->toBeNull()
        ->and($log->user_id)->toBe($admin->id)
        ->and($log->metadata['reason'])->toBe('Salah input nilai wawancara.')
        ->and($log->metadata['before']['status'])->toBe('passed')
        ->and($log->metadata['after']['status'])->toBe('failed')
        ->and($log->metadata['was_announced'])->toBeTrue()
        ->and(StatusHistory::where('application_id', $application->id)
            ->where('notes', 'like', '%Salah input nilai wawancara%')
            ->exists())->toBeTrue();

    $this->actingAs($camaba);
    $this->get(route('camaba.hasil'))
        ->assertOk()
        ->assertSee('Hasil belum diumumkan')
        ->assertDontSee('Belum Lulus');

    // The corrected result only becomes visible after an explicit announcement.
    app(SelectionService::class)->announce($application->fresh(), $admin);

    $this->get(route('camaba.hasil'))
        ->assertOk()
        ->assertSee('Belum Lulus');
});

test('re-saving the same decision does not silently reset an announcement', function () {
    [$admin, , $application] = verifiedApplicationForSelection();
    $service = app(SelectionService::class);

    $service->decide($application, SelectionStatus::Passed, 80, 90, 'Lulus awal.', $admin);
    $service->announce($application->fresh(), $admin);

    $announcedAt = $application->selection->fresh()->announced_at;
    expect($announcedAt)->not->toBeNull();

    $service->decide(
        $application->fresh(),
        SelectionStatus::Passed,
        80,
        90,
        'Lulus awal.',
        $admin,
    );

    expect($application->selection->fresh()->announced_at)->not->toBeNull()
        ->and($application->selection->fresh()->announced_at->equalTo($announcedAt))->toBeTrue();
});

test('a withdrawn application cannot receive or change a selection decision', function () {
    [$admin, , $application] = verifiedApplicationForSelection();

    app(ApplicationService::class)->withdraw($application->fresh());

    expect(fn () => app(SelectionService::class)->decide(
        $application->fresh(),
        SelectionStatus::Passed,
        80,
        90,
        'Tidak boleh.',
        $admin,
    ))->toThrow(RuntimeException::class);
});

test('the admin panel requires a correction reason when changing a decision', function () {
    [$admin, , $application] = verifiedApplicationForSelection();

    app(SelectionService::class)->decide(
        $application,
        SelectionStatus::Passed,
        80,
        90,
        'Lulus awal.',
        $admin,
    );

    $this->actingAs($admin);

    Livewire::test(SelectionIndex::class)
        ->call('openDecision', $application->id)
        ->assertSet('isCorrection', true)
        ->set('decision', SelectionStatus::Failed->value)
        ->set('correction_reason', '')
        ->call('saveDecision')
        ->assertHasErrors('correction_reason');

    expect($application->selection->fresh()->status)->toBe(SelectionStatus::Passed);

    Livewire::test(SelectionIndex::class)
        ->call('openDecision', $application->id)
        ->set('decision', SelectionStatus::Failed->value)
        ->set('written_score', '40')
        ->set('interview_score', '40')
        ->set('correction_reason', 'Koreksi resmi hasil rapat seleksi.')
        ->call('saveDecision')
        ->assertHasNoErrors();

    expect($application->selection->fresh()->status)->toBe(SelectionStatus::Failed)
        ->and($application->fresh()->status)->toBe(ApplicationStatus::Rejected);
});

test('finance staff cannot manage selection decisions', function () {
    [$admin, , $application] = verifiedApplicationForSelection();

    $finance = makeUser('keuangan');

    $this->actingAs($finance);
    $this->get(route('admin.selection.index'))->assertForbidden();

    // Defence in depth: the service also rejects a caller without the
    // selection.manage permission, even if invoked outside the UI.
    expect(fn () => app(SelectionService::class)->decide(
        $application,
        SelectionStatus::Passed,
        80,
        90,
        'Tidak berwenang.',
        $finance,
    ))->toThrow(RuntimeException::class);

    $this->actingAs(makeUser('akademik'));
    $this->get(route('admin.selection.index'))->assertOk();

    $this->actingAs($admin);
    $this->get(route('admin.selection.index'))->assertOk();
});
