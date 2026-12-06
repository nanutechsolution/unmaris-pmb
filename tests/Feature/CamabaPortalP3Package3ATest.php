<?php

use App\Livewire\Camaba\NotificationBell;
use App\Notifications\ApplicationStatusNotification;
use App\Services\ApplicationService;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;

/*
 * P3 Paket 3A regression coverage. The wizard guard now also intercepts
 * Livewire SPA navigations through the cancelable `alpine:navigate` event
 * (verified against the installed Livewire v3.7.1 bundle: Alpine.navigate
 * fires it with {url, history, cached} and aborts when prevented), and the
 * history sentinel is released automatically once the form is clean again.
 *
 * The test client does not execute JavaScript, so these tests prove the
 * rendered wiring and the unchanged server-side baseline contract; the
 * actual browser sequences (bell click while dirty → stay/leave, Back
 * after save) are documented as manual scenarios in the Paket 3A report.
 */

beforeEach(function () {
    $this->withoutVite();
    seedPmb();
});

test('wizard guards SPA navigations (notification bell) while dirty', function () {
    $camaba = makeCamaba();
    app(ApplicationService::class)->draftFor($camaba);
    $this->actingAs($camaba);

    $this->get(route('camaba.formulir'))
        ->assertOk()
        // Verified Livewire 3.7.1 hook: Alpine.navigate dispatches the
        // cancelable alpine:navigate event before swapping pages.
        ->assertSee('alpine:navigate')
        ->assertSee('pendingNavigateUrl')
        ->assertSee('Alpine.navigate(url)')
        ->assertSee('event.preventDefault()')
        // The bell itself is present in the layout header on the wizard page.
        ->assertSee('aria-label="Notifikasi', false)
        ->assertSee('data-baseline=');
});

test('wizard sentinel is released automatically when the form becomes clean', function () {
    $camaba = makeCamaba();
    app(ApplicationService::class)->draftFor($camaba);
    $this->actingAs($camaba);

    $this->get(route('camaba.formulir'))
        ->assertOk()
        // Release path: armed sentinel is consumed via a suppressed
        // popstate once the baseline changes (successful save) or the
        // user reverts their edits, instead of lingering in history.
        ->assertSee('releaseSentinelIfClean')
        ->assertSee('MutationObserver')
        ->assertSee('suppressPop')
        ->assertSee('pendingPopstate');
});

test('notification bell open still marks read and redirects exactly once', function () {
    $camaba = makeCamaba();
    $existing = $camaba->notifications()->pluck('id');
    $camaba->notify(new ApplicationStatusNotification('Judul 3A', 'Isi', route('camaba.hasil')));
    $notification = $camaba->notifications()->whereNotIn('id', $existing)->firstOrFail();

    $this->actingAs($camaba);

    Livewire::test(NotificationBell::class)
        ->call('open', $notification->id)
        ->assertRedirect(route('camaba.hasil'));

    expect($notification->fresh()->read_at)->not->toBeNull()
        ->and($camaba->fresh()->notifications()->count())->toBe(1);
});

test('baseline contract from Paket 3 is unchanged', function () {
    Storage::fake('local');
    $camaba = makeCamaba();
    $application = app(ApplicationService::class)->draftFor($camaba);
    $this->actingAs($camaba);

    // Untouched state matches the saved baseline (no false dirty).
    Livewire::test(\App\Livewire\Camaba\Wizard::class)
        ->assertSet('father_status', 'alive')
        ->assertSet('school_name', '');

    expect($application->fresh()->status->value)->toBe('draft');
});
