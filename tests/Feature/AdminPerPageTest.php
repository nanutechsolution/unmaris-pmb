<?php

use App\Livewire\Admin\Applications\Index as ApplicationsIndex;
use App\Livewire\Admin\Documents\VerificationQueue as DocumentsQueue;
use App\Services\ApplicationService;
use Livewire\Livewire;

beforeEach(function () {
    $this->withoutVite();
    seedPmb();
});

test('admin tables offer a per-page selector that keeps the current default', function () {
    $this->actingAs(makeUser('admin'));
    app(ApplicationService::class)->draftFor(makeCamaba());

    $submitted = app(ApplicationService::class)->draftFor(makeCamaba());
    completeApplicantData($submitted);
    attachRequiredDocuments($submitted);
    app(ApplicationService::class)->submit($submitted);

    Livewire::test(ApplicationsIndex::class)
        ->assertSet('perPage', 15)
        ->assertSee('per halaman')
        ->set('perPage', 50)
        ->assertSet('perPage', 50)
        ->assertHasNoErrors();

    Livewire::test(DocumentsQueue::class)
        ->assertSet('perPage', 12)
        ->assertSee('per halaman')
        ->set('perPage', 100)
        ->assertSet('perPage', 100)
        ->assertHasNoErrors();
});
