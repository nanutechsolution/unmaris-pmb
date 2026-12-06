<?php

use App\Enums\ApplicationStatus;
use App\Enums\DocumentStatus;
use App\Enums\PaymentStatus;
use App\Enums\SelectionStatus;
use App\Enums\UserType;
use App\Models\AdmissionPeriod;
use App\Models\Application;
use App\Models\User;
use App\Models\UserDataScope;
use App\Services\ApplicationService;
use App\Services\DocumentService;
use App\Services\SelectionService;
use Illuminate\Support\Facades\DB;
use Illuminate\Testing\TestResponse;

/*
 * Paket C-3 Tahap 1 regression coverage: dashboard information integrity —
 * finance/referral aggregates gated by the permissions that already exist,
 * card destinations matching their definitions, and period-consistent
 * announcement counts. No new permissions, scopes, or business rules.
 */

function pkC3User(string $role): User
{
    $user = User::factory()->create();
    $user->forceFill(['user_type' => UserType::Internal, 'is_active' => true])->save();
    $user->syncRoles([$role]);
    $user->dataScopes()->updateOrCreate(
        ['scope_type' => UserDataScope::TYPE_ALL, 'scope_id' => null],
        ['granted_by' => $user->id],
    );

    return $user->fresh();
}

function pkC3SubmittedApp(User $camaba, int $offset = 0): Application
{
    $application = app(ApplicationService::class)->draftFor($camaba);
    completeApplicantData($application, $offset);
    attachRequiredDocuments($application);

    return app(ApplicationService::class)->submit($application);
}

function pkC3DecideUnannounced(Application $application, User $actor): void
{
    foreach ($application->fresh()->documents as $document) {
        app(DocumentService::class)->approve($document, $actor);
    }

    app(SelectionService::class)->decide(
        $application->fresh(),
        SelectionStatus::Passed,
        80,
        85,
        'Lolos uji C3.',
        $actor,
        (int) $application->study_program_choice_1_id,
    );
}

function pkC3PastPeriod(): AdmissionPeriod
{
    $past = AdmissionPeriod::current()->replicate();
    $past->forceFill([
        'name' => 'Periode Sebelumnya C3',
        'slug' => 'periode-sebelumnya-c3',
        'is_active' => false,
        'registration_start' => now()->subYear()->startOfDay(),
        'registration_end' => now()->subYear()->addMonth()->startOfDay(),
    ])->save();

    return $past->fresh();
}

function pkC3AnnouncementBadge(TestResponse $response): ?int
{
    return preg_match('/amber-800">\s*(\d+)\s*</', $response->getContent(), $matches) === 1
        ? (int) $matches[1]
        : null;
}

beforeEach(function () {
    $this->withoutVite();
    seedPmb();
    $this->seed(\Database\Seeders\AccessSeeder::class);
});

// Finance and referral aggregates must not even render for roles lacking the
// matching permission (payments.view / referrals.manage in the catalog).
test('finance and referral breakdowns are hidden from roles without the matching permission', function () {
    $rolesWithoutPaymentView = ['verifikator_berkas', 'ketua_prodi', 'operator_pddikti', 'admin_sistem', 'operator_akademik'];

    foreach ($rolesWithoutPaymentView as $role) {
        $this->actingAs(pkC3User($role));

        $this->get(route('admin.dashboard'))
            ->assertOk()
            ->assertSee('Per Jalur Masuk')
            ->assertDontSee('Penerimaan per Metode')
            ->assertDontSee('Penerimaan per Petugas')
            ->assertDontSee('Per Kategori Pemberi Referensi')
            ->assertDontSee('Tunai Hari Ini');
    }
});

// Roles holding the permission keep seeing their breakdowns: rektor has
// payments.view (finance) but no referrals.manage and no payments.verify;
// admin_pmb has both.
test('authorized roles still see their permitted breakdowns', function () {
    $this->actingAs(pkC3User('rektor'));

    $this->get(route('admin.dashboard'))
        ->assertOk()
        ->assertSee('Penerimaan per Metode')
        ->assertSee('Penerimaan per Petugas')
        ->assertDontSee('Per Kategori Pemberi Referensi')
        ->assertDontSee('Pembayaran Terverifikasi')
        ->assertDontSee('Operasional Komisi');

    $this->actingAs(pkC3User('admin_pmb'));

    $this->get(route('admin.dashboard'))
        ->assertOk()
        ->assertSee('Penerimaan per Metode')
        ->assertSee('Penerimaan per Petugas')
        ->assertSee('Per Kategori Pemberi Referensi')
        ->assertSee('Tunai Hari Ini')
        ->assertSee('Operasional Komisi');
});

// Gating is enforced in the Livewire layer too: the finance aggregation
// queries are not executed at all for a user without payments.view.
test('sensitive finance aggregations are not queried without payments.view', function () {
    $normalizedSql = function (): string {
        $sql = collect(DB::getQueryLog())->pluck('query')->implode("\n");

        return str_replace(['`', '"'], '', strtolower($sql));
    };

    $this->actingAs(pkC3User('verifikator_berkas'));
    DB::enableQueryLog();
    DB::flushQueryLog();
    $this->get(route('admin.dashboard'))->assertOk();
    $berkasSql = $normalizedSql();
    DB::disableQueryLog();

    expect(str_contains($berkasSql, 'sum(amount)'))->toBeFalse();

    $this->actingAs(pkC3User('rektor'));
    DB::enableQueryLog();
    DB::flushQueryLog();
    $this->get(route('admin.dashboard'))->assertOk();
    $rektorSql = $normalizedSql();
    DB::disableQueryLog();

    expect(str_contains($rektorSql, 'sum(amount)'))->toBeTrue();
});

// Every actionable card lands on the filtered queue whose definition matches
// the card number, and those destinations actually work when followed.
test('dashboard cards link to the filtered queues matching their definitions', function () {
    $camaba = makeCamaba();
    $application = pkC3SubmittedApp($camaba);

    $this->actingAs(pkC3User('admin_pmb'));

    $this->get(route('admin.dashboard'))
        ->assertOk()
        ->assertSee('Baru Diajukan')
        ->assertSee('Sedang Diverifikasi')
        ->assertSee(route('admin.applications.index', ['status' => ApplicationStatus::Submitted->value]), false)
        ->assertSee(route('admin.applications.index', ['status' => ApplicationStatus::UnderReview->value]), false)
        ->assertSee(route('admin.applications.index', ['status' => ApplicationStatus::NeedsRevision->value]), false)
        ->assertSee(route('admin.payments.index', ['status' => PaymentStatus::Pending->value]), false)
        ->assertSee(route('admin.payments.index', ['status' => PaymentStatus::Verified->value]), false)
        ->assertSee(route('admin.documents.index', ['status' => DocumentStatus::Pending->value]), false)
        ->assertSee(route('admin.selection.index', ['filter' => 'ready']), false)
        ->assertSee(route('admin.selection.index', ['filter' => 'passed']), false)
        ->assertSee(route('admin.selection.index', ['filter' => 'unannounced']), false)
        ->assertSee('tujuan menampilkan semua pembayaran terverifikasi');

    // The destinations accept and honor those parameters.
    $this->get(route('admin.applications.index', ['status' => ApplicationStatus::Submitted->value]))
        ->assertOk()
        ->assertSee($application->registration_number);

    $this->get(route('admin.applications.index', ['status' => ApplicationStatus::UnderReview->value]))
        ->assertOk();

    $this->get(route('admin.payments.index', ['status' => PaymentStatus::Verified->value]))
        ->assertOk()
        ->assertSee($application->fresh()->payment->invoice_number);

    $this->get(route('admin.documents.index', ['status' => DocumentStatus::Pending->value]))
        ->assertOk()
        ->assertSee($camaba->name);

    $this->get(route('admin.selection.index', ['filter' => 'passed']))
        ->assertOk();

    $this->get(route('admin.selection.index', ['filter' => 'ready']))
        ->assertOk();
});

// The "decided but not announced" badge counts only the current period when
// one is active, and spans all periods when none is (the established
// dashboard pattern when AdmissionPeriod::current() is null).
test('announcement badge follows the dashboard period scope', function () {
    $actor = makeUser('admin');

    $currentApp = pkC3SubmittedApp(makeCamaba(), 21);
    pkC3DecideUnannounced($currentApp, $actor);

    $pastApp = pkC3SubmittedApp(makeCamaba(), 22);
    pkC3DecideUnannounced($pastApp, $actor);
    $pastApp->forceFill(['admission_period_id' => pkC3PastPeriod()->id])->save();

    $this->actingAs(pkC3User('admin_pmb'));

    $response = $this->get(route('admin.dashboard'))->assertOk();
    expect(pkC3AnnouncementBadge($response))->toBe(1);

    // No active period at all: counts span periods again.
    DB::statement('SET FOREIGN_KEY_CHECKS=0');
    try {
        AdmissionPeriod::query()->delete();

        $response = $this->get(route('admin.dashboard'))->assertOk();
        expect(pkC3AnnouncementBadge($response))->toBe(2);
    } finally {
        DB::statement('SET FOREIGN_KEY_CHECKS=1');
    }
});

// Regression: task-only roles still never reach the general dashboard
// (Package A landing behavior is unchanged by this phase).
test('task-only roles keep their workspace landing instead of the dashboard', function () {
    $proctor = pkC3User('penguji_ujian_tulis');
    $this->actingAs($proctor);

    $this->get(route('dashboard'))
        ->assertRedirect(route('admin.exam.attendance'));

    $this->get(route('admin.dashboard'))
        ->assertForbidden();
});
