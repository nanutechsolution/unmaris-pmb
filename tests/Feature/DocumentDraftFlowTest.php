<?php

use App\Enums\ApplicationStatus;
use App\Enums\DocumentStatus;
use App\Livewire\Admin\Documents\VerificationQueue as DocumentQueue;
use App\Livewire\Camaba\Documents;
use App\Models\Application;
use App\Models\ApplicationDocument;
use App\Models\ApplicationDocumentVersion;
use App\Services\ApplicationService;
use App\Services\DocumentService;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;

beforeEach(function () {
    $this->withoutVite();
    seedPmb();
});

/**
 * Upload a fake file for every required document while the application is a
 * draft. Returns the fresh application.
 */
function uploadRequiredDocumentsAsDraft(Application $application): Application
{
    foreach ($application->requiredDocumentRequirements() as $requirement) {
        $extension = $requirement->extensions()[0] ?? 'pdf';
        $mime = $extension === 'pdf' ? 'application/pdf' : 'image/jpeg';

        app(DocumentService::class)->upload(
            $application->fresh(),
            $requirement,
            UploadedFile::fake()->create($requirement->code.'.'.$extension, 100, $mime),
        );
    }

    return $application->fresh();
}

function makeCompleteDraftApplication($camaba): Application
{
    $application = app(ApplicationService::class)->draftFor($camaba);
    completeApplicantData($application);

    return uploadRequiredDocumentsAsDraft($application);
}

test('first upload is a draft with no version and stays out of the admin queue', function () {
    Storage::fake('local');

    $camaba = makeCamaba();
    $this->actingAs($camaba);

    $application = app(ApplicationService::class)->draftFor($camaba);
    $requirement = $application->allDocumentRequirements()->firstWhere('code', 'kartu_identitas');

    Livewire::test(Documents::class)
        ->set('uploads.'.$requirement->id, UploadedFile::fake()->create('ktp.pdf', 100, 'application/pdf'))
        ->assertHasNoErrors()
        ->assertSee('Belum Dikirim');

    $document = ApplicationDocument::query()
        ->where('application_id', $application->id)
        ->where('document_requirement_id', $requirement->id)
        ->firstOrFail();

    expect($document->status)->toBe(DocumentStatus::Draft)
        ->and($document->versionHistory()->count())->toBe(0)
        ->and(ApplicationDocumentVersion::query()->where('application_id', $application->id)->count())->toBe(0);

    Storage::disk('local')->assertExists($document->file_path);

    $this->actingAs(makeUser('admin'));

    Livewire::test(DocumentQueue::class)
        ->assertDontSee('ktp.pdf');
});

test('replacing a draft file keeps only the latest file and never creates a version', function () {
    Storage::fake('local');

    $camaba = makeCamaba();
    $this->actingAs($camaba);

    $application = app(ApplicationService::class)->draftFor($camaba);
    $requirement = $application->allDocumentRequirements()->firstWhere('code', 'kartu_identitas');

    $service = app(DocumentService::class);

    $first = $service->upload(
        $application->fresh(),
        $requirement,
        UploadedFile::fake()->create('pertama.pdf', 100, 'application/pdf'),
    );
    $firstPath = $first->file_path;

    $second = $service->upload(
        $application->fresh(),
        $requirement,
        UploadedFile::fake()->create('kedua.pdf', 100, 'application/pdf'),
    );

    expect($second->status)->toBe(DocumentStatus::Draft)
        ->and($second->file_path)->not->toBe($firstPath)
        ->and($second->versionHistory()->count())->toBe(0)
        ->and(ApplicationDocument::query()
            ->where('application_id', $application->id)
            ->where('document_requirement_id', $requirement->id)
            ->count())->toBe(1);

    Storage::disk('local')->assertMissing($firstPath);
    Storage::disk('local')->assertExists($second->file_path);
});

test('draft documents survive a page refresh', function () {
    Storage::fake('local');

    $camaba = makeCamaba();
    $this->actingAs($camaba);

    $application = app(ApplicationService::class)->draftFor($camaba);
    $requirement = $application->allDocumentRequirements()->firstWhere('code', 'kartu_identitas');

    Livewire::test(Documents::class)
        ->set('uploads.'.$requirement->id, UploadedFile::fake()->create('ktp-draft.pdf', 100, 'application/pdf'))
        ->assertHasNoErrors();

    // A fresh component mount simulates reloading the page.
    Livewire::test(Documents::class)
        ->assertSee('ktp-draft.pdf')
        ->assertSee('Belum Dikirim');
});

test('submitting the application snapshots drafts into pending versions and queues them', function () {
    Storage::fake('local');

    $camaba = makeCamaba();
    $this->actingAs($camaba);

    $application = makeCompleteDraftApplication($camaba);
    $requiredCount = $application->requiredDocumentRequirements()->count();

    expect(ApplicationDocumentVersion::query()->where('application_id', $application->id)->count())->toBe(0);

    $submitted = app(ApplicationService::class)->submit($application);

    expect($submitted->status)->toBe(ApplicationStatus::Submitted)
        ->and($submitted->documents()->where('status', DocumentStatus::Pending->value)->count())->toBe($requiredCount)
        ->and(ApplicationDocumentVersion::query()->where('application_id', $application->id)->count())->toBe($requiredCount)
        ->and(ApplicationDocumentVersion::query()
            ->where('application_id', $application->id)
            ->whereNull('submitted_at')
            ->count())->toBe(0);

    $this->actingAs(makeUser('admin'));

    $fileName = $submitted->documents()->firstOrFail()->original_name;

    Livewire::test(DocumentQueue::class)
        ->assertSee($fileName);
});

test('admin rejection stores the status, reason, and moves the application to revision', function () {
    Storage::fake('local');

    $admin = makeUser('admin');
    $camaba = makeCamaba();
    $application = makeCompleteDraftApplication($camaba);
    $application = app(ApplicationService::class)->submit($application);

    $document = $application->documents()->firstOrFail();

    app(DocumentService::class)->reject($document, $admin, 'Bagian identitas tidak terbaca.');

    $document->refresh();

    expect($document->status)->toBe(DocumentStatus::Rejected)
        ->and($document->notes)->toBe('Bagian identitas tidak terbaca.')
        ->and($document->activeVersion->status)->toBe(DocumentStatus::Rejected)
        ->and($document->activeVersion->rejection_reason)->toBe('Bagian identitas tidak terbaca.')
        ->and($document->activeVersion->verified_by)->toBe($admin->id)
        ->and($application->fresh()->status)->toBe(ApplicationStatus::NeedsRevision);
});

test('a revision stays a draft until resubmitted and then keeps the previous version', function () {
    Storage::fake('local');

    $admin = makeUser('admin');
    $camaba = makeCamaba();
    $application = makeCompleteDraftApplication($camaba);
    $application = app(ApplicationService::class)->submit($application);

    $document = $application->documents()
        ->whereHas('requirement', fn ($query) => $query->where('code', 'kartu_identitas'))
        ->firstOrFail();
    $requirement = $document->requirement;
    $firstVersionPath = $document->file_path;

    app(DocumentService::class)->reject($document, $admin, 'Perlu dipindai ulang.');
    $application->refresh();

    $this->actingAs($camaba);

    $revision = app(DocumentService::class)->upload(
        $application->fresh(),
        $requirement,
        UploadedFile::fake()->create('revisi.pdf', 100, 'application/pdf'),
    );

    expect($revision->status)->toBe(DocumentStatus::Draft)
        ->and($revision->versionHistory()->count())->toBe(2)
        ->and($revision->versionHistory()->firstWhere('version_number', 1)->status)->toBe(DocumentStatus::Rejected)
        ->and($revision->versionHistory()->firstWhere('version_number', 2)->status)->toBe(DocumentStatus::Draft)
        ->and($revision->versionHistory()->firstWhere('version_number', 2)->submitted_at)->toBeNull()
        ->and($application->fresh()->status)->toBe(ApplicationStatus::NeedsRevision);

    // The rejected file must still exist while the revision is only a draft.
    Storage::disk('local')->assertExists($firstVersionPath);

    $resubmitted = app(ApplicationService::class)->submit($application->fresh());
    $document = $resubmitted->documents()->where('id', $document->id)->firstOrFail();
    $versions = $document->versionHistory()->get();

    expect($document->status)->toBe(DocumentStatus::Pending)
        ->and($versions->firstWhere('version_number', 2)->status)->toBe(DocumentStatus::Pending)
        ->and($versions->firstWhere('version_number', 2)->submitted_at)->not->toBeNull()
        ->and($resubmitted->status)->toBe(ApplicationStatus::Submitted);

    Storage::disk('local')->assertExists($firstVersionPath);
    Storage::disk('local')->assertExists($document->file_path);
});

test('repeated submit clicks do not duplicate versions', function () {
    Storage::fake('local');

    $camaba = makeCamaba();
    $this->actingAs($camaba);

    $application = makeCompleteDraftApplication($camaba);
    $service = app(ApplicationService::class);

    $submitted = $service->submit($application);
    $versionCount = ApplicationDocumentVersion::query()->where('application_id', $application->id)->count();

    expect($versionCount)->toBeGreaterThan(0);

    expect(fn () => $service->submit($submitted->fresh()))
        ->toThrow(RuntimeException::class);

    expect(ApplicationDocumentVersion::query()->where('application_id', $application->id)->count())->toBe($versionCount);
});

test('submitting with a rejected required document is blocked until it is replaced', function () {
    Storage::fake('local');

    $admin = makeUser('admin');
    $camaba = makeCamaba();
    $application = makeCompleteDraftApplication($camaba);
    $application = app(ApplicationService::class)->submit($application);

    $document = $application->documents()->firstOrFail();
    app(DocumentService::class)->reject($document, $admin, 'Perlu diperbaiki.');
    $application->refresh();

    expect(fn () => app(ApplicationService::class)->submit($application->fresh()))
        ->toThrow(RuntimeException::class, 'masih perlu diperbaiki');
});

test('a failed replacement upload keeps the previous draft file intact', function () {
    Storage::fake('local');

    $camaba = makeCamaba();
    $this->actingAs($camaba);

    $application = app(ApplicationService::class)->draftFor($camaba);
    $requirement = $application->allDocumentRequirements()->firstWhere('code', 'pas_foto');

    $service = app(DocumentService::class);

    $document = $service->upload(
        $application->fresh(),
        $requirement,
        UploadedFile::fake()->create('foto.jpg', 100, 'image/jpeg'),
    );
    $originalPath = $document->file_path;

    expect(fn () => $service->upload(
        $application->fresh(),
        $requirement,
        UploadedFile::fake()->create('salah.pdf', 100, 'application/pdf'),
    ))->toThrow(RuntimeException::class);

    $document->refresh();

    expect($document->status)->toBe(DocumentStatus::Draft)
        ->and($document->file_path)->toBe($originalPath);

    Storage::disk('local')->assertExists($originalPath);
});

test('draft documents are not reviewable or downloadable by staff', function () {
    Storage::fake('local');

    $camaba = makeCamaba();
    $this->actingAs($camaba);

    $application = app(ApplicationService::class)->draftFor($camaba);
    $requirement = $application->allDocumentRequirements()->firstWhere('code', 'kartu_identitas');

    $document = app(DocumentService::class)->upload(
        $application->fresh(),
        $requirement,
        UploadedFile::fake()->create('ktp.pdf', 100, 'application/pdf'),
    );

    $admin = makeUser('admin');

    $this->actingAs($admin)
        ->get(route('files.document', $document))
        ->assertForbidden();

    expect(fn () => app(DocumentService::class)->approve($document, $admin))
        ->toThrow(RuntimeException::class);
});

test('admin application detail hides unsubmitted draft documents', function () {
    Storage::fake('local');

    $camaba = makeCamaba();
    $this->actingAs($camaba);

    $application = app(ApplicationService::class)->draftFor($camaba);
    $requirement = $application->allDocumentRequirements()->firstWhere('code', 'kartu_identitas');

    app(DocumentService::class)->upload(
        $application->fresh(),
        $requirement,
        UploadedFile::fake()->create('rahasia-draft.pdf', 100, 'application/pdf'),
    );

    $this->actingAs(makeUser('admin'));

    Livewire::test(\App\Livewire\Admin\Applications\Show::class, ['application' => $application->fresh()])
        ->assertOk()
        ->assertDontSee('rahasia-draft.pdf');
});

test('orphaned document files are cleaned up without touching referenced files', function () {
    Storage::fake('local');

    $camaba = makeCamaba();
    $this->actingAs($camaba);

    $application = app(ApplicationService::class)->draftFor($camaba);
    $requirement = $application->allDocumentRequirements()->firstWhere('code', 'kartu_identitas');

    $document = app(DocumentService::class)->upload(
        $application->fresh(),
        $requirement,
        UploadedFile::fake()->create('ktp.pdf', 100, 'application/pdf'),
    );

    $orphan = 'pmb/documents/'.$application->id.'/orphan.pdf';
    Storage::disk('local')->put($orphan, 'yatim');

    $result = app(DocumentService::class)->cleanupOrphanedFiles(false, 0);

    expect($result['orphaned'])->toBe(1)
        ->and($result['deleted'])->toBe(1);

    Storage::disk('local')->assertMissing($orphan);
    Storage::disk('local')->assertExists($document->file_path);
});
