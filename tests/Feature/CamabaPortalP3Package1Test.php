<?php

use App\Livewire\Camaba\Documents;
use App\Livewire\Camaba\NotificationBell;
use App\Models\AdmissionPath;
use App\Models\AdmissionWave;
use App\Models\Application;
use App\Models\StudyProgram;
use App\Models\User;
use App\Notifications\ApplicationStatusNotification;
use App\Services\ApplicationService;
use Illuminate\Http\UploadedFile;
use Illuminate\Notifications\DatabaseNotification;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;

/*
 * P3 Paket 1 regression coverage: mobile notification dropdown positioning,
 * dashboard card/hero alignment with nextAction(), Indonesian language
 * consistency, adaptive file-size labels, and the tablet stepper breakpoint.
 */

function p3Notify(User $user, string $title): DatabaseNotification
{
    $existingIds = $user->notifications()->pluck('id');

    $user->notify(new ApplicationStatusNotification($title, 'Isi untuk '.$title, route('camaba.dashboard')));

    return $user->notifications()->whereNotIn('id', $existingIds)->firstOrFail();
}

function p3Choose(Application $application): void
{
    $path = AdmissionPath::active()->firstOrFail();
    $program = StudyProgram::active()->orderBy('sort_order')->firstOrFail();
    $wave = AdmissionWave::query()
        ->where('admission_period_id', $application->admission_period_id)
        ->where('is_active', true)
        ->orderBy('sort_order')
        ->first();

    app(ApplicationService::class)->saveChoices($application->fresh(), [
        'admission_path_id' => $path->id,
        'admission_wave_id' => $wave?->id,
        'study_program_choice_1_id' => $program->id,
        'study_program_choice_2_id' => null,
    ]);
}

function p3SetPayment(Application $application, string $status): void
{
    $payment = app(ApplicationService::class)->ensureInvoice($application->fresh());
    $payment->forceFill([
        'status' => $status,
        'proof_path' => 'pmb/payments/'.$application->id.'/bukti.pdf',
        'paid_at' => now()->toDateString(),
    ])->save();
}

function p3CompleteDraft(User $camaba, int $offset = 0): Application
{
    $application = app(ApplicationService::class)->draftFor($camaba);
    completeApplicantData($application, $offset);
    attachRequiredDocuments($application);

    return $application->fresh();
}

beforeEach(function () {
    $this->withoutVite();
    seedPmb();
});

// 1 + 2. The dropdown is viewport-anchored on small screens and still works.
test('notification dropdown is positioned within the viewport on small screens and still works', function () {
    $camaba = makeCamaba();
    $notification = p3Notify($camaba, 'Panel Aman 320px');

    $this->actingAs($camaba);

    // Small screens: fixed to the viewport with horizontal margins, so the
    // panel can never overflow at 320/360/390/430px (nor be covered by the
    // avatar). Desktop keeps the absolute, bell-anchored panel.
    Livewire::test(NotificationBell::class)
        ->assertSee('fixed inset-x-4')
        ->assertSee('top-[4.5rem]')
        ->assertSee('sm:absolute')
        ->assertSee('sm:right-0')
        ->assertSee('sm:w-96')
        ->assertSee('overflow-y-auto')
        ->assertSee('Panel Aman 320px')
        ->call('markAsRead', $notification->id);

    expect($notification->fresh()->read_at)->not->toBeNull();
});

// 3. The registration card link never contradicts nextAction().
test('registration card link aligns with nextAction', function () {
    // Pending payment + incomplete form: the primary action is the form.
    $camaba = makeCamaba();
    $application = app(ApplicationService::class)->draftFor($camaba);
    p3Choose($application);
    p3SetPayment($application, 'pending');

    expect($application->fresh()->nextAction()['route'])->toBe('camaba.formulir');

    $this->actingAs($camaba);
    $this->get(route('camaba.dashboard'))
        ->assertOk()
        ->assertDontSee('Lanjutkan pembayaran')
        ->assertSee('Lengkapi formulir pendaftaran');

    // Complete form + pending payment: the primary action is waiting for
    // verification — the card must say so instead of asking for payment.
    $other = makeCamaba();
    $otherApplication = p3CompleteDraft($other, 3);
    $otherApplication->payment->forceFill(['status' => 'pending'])->save();

    expect($otherApplication->fresh()->nextAction()['route'])->toBe('camaba.pembayaran');

    $this->actingAs($other);
    $this->get(route('camaba.dashboard'))
        ->assertOk()
        ->assertDontSee('Lanjutkan pembayaran')
        ->assertSee('Menunggu verifikasi pembayaran');
});

// 4. No hero button points back to the dashboard itself.
test('hero button is hidden when the destination is the dashboard itself', function () {
    $camaba = makeCamaba();
    $application = app(ApplicationService::class)->submit(p3CompleteDraft($camaba));

    expect($application->nextAction()['route'])->toBe('camaba.dashboard');

    $this->actingAs($camaba);
    $this->get(route('camaba.dashboard'))
        ->assertOk()
        ->assertSee('Menunggu proses verifikasi panitia')
        ->assertDontSee('Lanjutkan');

    // Drafts with real work ahead still get the hero button.
    $draftUser = makeCamaba();
    app(ApplicationService::class)->draftFor($draftUser);
    $this->actingAs($draftUser);
    $this->get(route('camaba.dashboard'))
        ->assertOk()
        ->assertSee('Lanjutkan');
});

// 5. Repaired labels are Indonesian.
test('repaired labels use Indonesian language', function () {
    $camaba = makeCamaba();
    $application = p3CompleteDraft($camaba);

    // Sidebar registration-number fallback.
    $this->actingAs($camaba);
    $this->get(route('camaba.dashboard'))
        ->assertOk()
        ->assertDontSee('>Draft<');

    // Verified-payment alert wording.
    $this->get(route('camaba.pembayaran'))
        ->assertOk()
        ->assertSee('Pembayaran Anda telah terverifikasi. Pantau status pendaftaran Anda di beranda.')
        ->assertDontSee('Lanjutkan memantau');

    // Pagination accessibility labels.
    for ($i = 1; $i <= 12; $i++) {
        p3Notify($camaba, 'Notifikasi Bahasa '.$i);
    }

    $this->get(route('camaba.notifications'))
        ->assertOk()
        ->assertSee('Halaman berikutnya')
        ->assertSee('Halaman 1 dari 2')
        ->assertDontSee('Go to page')
        ->assertDontSee('pagination.next');

    expect($application->fresh()->status->value)->toBe('draft');
});

// 6. Sub-megabyte limits are displayed in KB.
test('file size limit below one megabyte is displayed in KB', function () {
    $camaba = makeCamaba();
    app(ApplicationService::class)->draftFor($camaba);
    makeDocumentRequirement(['max_size_kb' => 512]);

    $this->actingAs($camaba);
    $this->get(route('camaba.dokumen'))
        ->assertOk()
        ->assertSee('maks. 512 KB');
});

// 7. Megabyte limits keep their correct MB display.
test('file size limit of one megabyte or more is displayed in MB', function () {
    $camaba = makeCamaba();
    app(ApplicationService::class)->draftFor($camaba);
    makeDocumentRequirement(['max_size_kb' => 2048]);

    $this->actingAs($camaba);
    $this->get(route('camaba.dokumen'))
        ->assertOk()
        ->assertSee('maks. 2 MB')
        ->assertSee('maks. 5 MB');
});

// 8. The actual upload validation limit is unchanged.
test('upload validation limit is unchanged', function () {
    Storage::fake('local');
    $camaba = makeCamaba();
    $application = app(ApplicationService::class)->draftFor($camaba);
    $requirement = makeDocumentRequirement(['max_size_kb' => 512]);

    $this->actingAs($camaba);

    Livewire::test(Documents::class)
        ->set('uploads.'.$requirement->id, UploadedFile::fake()->create('terlalu-besar.pdf', 600, 'application/pdf'))
        ->assertHasErrors('uploads.'.$requirement->id);

    expect($application->fresh()->documents()->where('document_requirement_id', $requirement->id)->exists())->toBeFalse();
});

// 9. The compact stepper is used until the screen is wide enough for six stages.
test('stepper uses the compact summary until the large breakpoint', function () {
    $camaba = makeCamaba();
    app(ApplicationService::class)->draftFor($camaba);

    $this->actingAs($camaba);
    $this->get(route('camaba.dashboard'))
        ->assertOk()
        ->assertSee('hidden lg:block')
        ->assertSee('lg:hidden')
        ->assertSee('Tahap 1 dari 6');
});
