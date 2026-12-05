<?php

use App\Livewire\Admin\Referrals\Reports;
use App\Models\AdmissionPath;
use App\Models\AdmissionWave;
use App\Models\Application;
use App\Models\CommissionPayoutAllocation;
use App\Models\PaymentMethod;
use App\Models\ReferralCategory;
use App\Models\ReferralCommission;
use App\Models\Referrer;
use App\Models\StudyProgram;
use App\Models\User;
use App\Models\UserDataScope;
use App\Services\ApplicationService;
use App\Services\CommissionPayoutService;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\DB;
use Livewire\Livewire;
use PhpOffice\PhpSpreadsheet\IOFactory;

beforeEach(function () {
    $this->withoutVite();
    seedPmb();
});

function phase2e3Application(array $snapshot = []): Application
{
    $application = app(ApplicationService::class)->startApplication(makeCamaba(), [
        'admission_path_id' => AdmissionPath::query()->where('code', 'reguler')->value('id'),
        'admission_wave_id' => null,
        'study_program_choice_1_id' => StudyProgram::query()->where('code', 'teknik-informatika')->value('id'),
        'study_program_choice_2_id' => null,
        'registration_source' => 'instagram',
        'registration_source_notes' => null,
    ]);

    $application->forceFill(array_merge([
        'referrer_name' => 'Budi Santoso',
        'referral_category_id' => ReferralCategory::query()->where('name', 'Mahasiswa Aktif')->value('id'),
        'referral_category_name' => 'Mahasiswa Aktif',
        'referrer_identity' => '081234567890',
        'referrer_internal_id' => '202101001',
    ], $snapshot))->save();

    return $application->fresh();
}

function phase2e3Referrer(array $attributes = []): Referrer
{
    return Referrer::create(array_merge([
        'referral_category_id' => ReferralCategory::query()->where('name', 'Mahasiswa Aktif')->value('id'),
        'name' => 'Budi Santoso',
        'internal_id' => '202101001',
        'is_active' => true,
    ], $attributes));
}

function phase2e3Commission(Application $application, User $approver, array $attributes = []): ReferralCommission
{
    $commission = new ReferralCommission;
    $commission->forceFill(array_merge([
        'application_id' => $application->id,
        'referrer_id' => $application->referrer_id,
        'admission_path_id' => AdmissionPath::query()->where('code', 'reguler')->value('id'),
        'referral_category_id' => ReferralCategory::query()->where('name', 'Mahasiswa Aktif')->value('id'),
        'referrer_name' => $application->referrer_name,
        'referral_category_name' => 'Mahasiswa Aktif',
        'amount' => 100000,
        'status' => 'approved',
        'approved_by' => $approver->id,
        'approved_at' => now(),
    ], $attributes));
    $commission->save();

    return $commission;
}

function phase2e3Allocation(ReferralCommission $commission, array $attributes = []): CommissionPayoutAllocation
{
    return CommissionPayoutAllocation::create(array_merge([
        'commission_id' => $commission->id,
        'current_payout_item_id' => null,
        'pending_reversal_item_id' => null,
        'state' => CommissionPayoutAllocation::STATE_UNASSIGNED,
        'is_anomalous' => false,
        'anomaly_note' => null,
    ], $attributes));
}

function phase2e3Cash(): PaymentMethod
{
    return PaymentMethod::query()->where('code', 'CASH')->firstOrFail();
}

/**
 * Mirrors the clarified 2E-1B fixture: normal gross 200k (paid, reversed,
 * repaid), reversal -100k, synthesized legacy 50k, clean unattributed
 * legacy 75k. Returns the first payment payout for tampering hooks.
 */
function phase2e3Fixture(User $approver, User $creator, User $finalizer, User $payer): array
{
    $referrer = phase2e3Referrer();
    $service = app(CommissionPayoutService::class);

    $application = phase2e3Application();
    $application->forceFill(['referrer_id' => $referrer->id])->save();
    $main = phase2e3Commission($application->fresh(), $approver);
    phase2e3Allocation($main);

    $first = $service->createDraft($referrer, [$main->id], $creator);
    $service->complete($first, $finalizer, phase2e3Cash()->id, null, null, now()->toDateTimeString(), 'Pertama.');
    $reversal = $service->createReversalDraft($first, $creator, 'Salah rekening.');
    $service->completeReversal($reversal, $finalizer, phase2e3Cash()->id);
    $second = $service->createDraft($referrer, [$main->id], $creator);
    $service->complete($second, $finalizer, phase2e3Cash()->id, null, null, now()->toDateTimeString(), 'Ulang.');

    $legacyApplication = phase2e3Application(['referrer_internal_id' => 'LEG-2E3']);
    $legacyApplication->forceFill(['referrer_id' => $referrer->id])->save();
    phase2e3Commission($legacyApplication->fresh(), $approver, [
        'amount' => 50000,
        'status' => 'paid',
        'paid_by' => $payer->id,
        'paid_at' => now()->subDays(2),
    ]);

    phase2e3Commission(phase2e3Application(['referrer_internal_id' => 'LEG-2E3-NULL']), $approver, [
        'referrer_id' => null,
        'amount' => 75000,
        'status' => 'paid',
        'paid_by' => $payer->id,
        'paid_at' => now()->subDays(2),
    ]);

    $service->catchUpLegacyAllocations();

    return [$referrer, $first->fresh(), $reversal->fresh(), $second->fresh()];
}

function phase2e3ExportUrl(string $format, array $params = []): string
{
    return route('admin.referrals.reports.export', ['format' => $format] + $params);
}

function phase2e3SheetValues($response, string $sheetTitle): array
{
    $file = $response->baseResponse->getFile();
    $workbook = IOFactory::load($file->getPathname());
    $sheet = $workbook->getSheetByName($sheetTitle);
    expect($sheet)->not->toBeNull();

    $rows = [];
    foreach ($sheet->toArray() as $row) {
        $rows[] = $row;
    }

    return [$rows, $sheet, $workbook];
}

test('xlsx export contains the clarified fixture metrics as numeric cells', function () {
    $approver = makeUser('keuangan');
    $creator = makeUser('keuangan');
    $finalizer = makeUser('keuangan');
    $payer = makeUser('keuangan');
    phase2e3Fixture($approver, $creator, $finalizer, $payer);

    $this->actingAs($approver);
    $response = $this->get(phase2e3ExportUrl('xlsx'));
    $response->assertOk();
    expect($response->headers->get('Content-Type'))->toContain('spreadsheet');

    [$rows, $sheet] = phase2e3SheetValues($response, 'Ringkasan');
    $byMetric = [];
    foreach ($rows as $row) {
        if (is_string($row[0] ?? null)) {
            $byMetric[$row[0]] = $row;
        }
    }

    expect((int) $byMetric['Gross Ledger Normal'][2])->toBe(200000)
        ->and((int) $byMetric['Gross Ledger Legacy Tersintesis'][2])->toBe(50000)
        ->and((int) $byMetric['Reversal Ledger'][2])->toBe(-100000)
        ->and((int) $byMetric['Net Ledger'][2])->toBe(150000)
        ->and((int) $byMetric['Legacy Manual Belum Teratribusi (di luar Net Ledger)'][2])->toBe(75000);

    $grossCell = $sheet->getCell('C'.(array_search('Gross Ledger Normal', array_column($rows, 0)) + 1));
    expect($grossCell->getDataType())->toBe('n');
});

test('csv export streams the same sections with numeric amounts', function () {
    $approver = makeUser('keuangan');
    $creator = makeUser('keuangan');
    $finalizer = makeUser('keuangan');
    $payer = makeUser('keuangan');
    [, $first] = phase2e3Fixture($approver, $creator, $finalizer, $payer);

    $this->actingAs($approver);
    $response = $this->get(phase2e3ExportUrl('csv'));
    $response->assertOk();
    expect($response->headers->get('Content-Type'))->toContain('text/csv');

    $csv = $response->streamedContent();
    expect($csv)->toContain('Gross Ledger Normal')
        ->and($csv)->toContain('200000')
        ->and($csv)->toContain('-100000')
        ->and($csv)->toContain('75000')
        ->and($csv)->toContain($first->payout_number);
});

test('export is forbidden without the referrals permission', function () {
    $approver = makeUser('keuangan');
    $creator = makeUser('keuangan');
    $finalizer = makeUser('keuangan');
    $payer = makeUser('keuangan');
    phase2e3Fixture($approver, $creator, $finalizer, $payer);

    $this->actingAs(makeCamaba());
    $this->get(phase2e3ExportUrl('xlsx'))->assertForbidden();
    $this->get(phase2e3ExportUrl('csv'))->assertForbidden();

    $this->actingAs(makeUser('panitia_seleksi'));
    $this->get(phase2e3ExportUrl('csv'))->assertForbidden();
});

test('scoped officers export only their visible payouts', function () {
    $approver = makeUser('keuangan');
    $creator = makeUser('keuangan');
    $finalizer = makeUser('keuangan');
    $payer = makeUser('keuangan');
    $wave = AdmissionWave::query()->firstOrFail();

    [$referrer, $firstPayment] = phase2e3Fixture($approver, $creator, $finalizer, $payer);

    // A second paid payout whose application sits outside the scoped wave.
    $hiddenApplication = phase2e3Application(['referrer_internal_id' => 'HIDDEN-2E3']);
    $hiddenApplication->forceFill(['referrer_id' => $referrer->id])->save();
    $hiddenCommission = phase2e3Commission($hiddenApplication->fresh(), $approver);
    phase2d3AllocationSafe($hiddenCommission);
    $hiddenPayout = app(CommissionPayoutService::class)->createDraft($referrer, [$hiddenCommission->id], $creator);
    app(CommissionPayoutService::class)->complete($hiddenPayout, $finalizer, phase2e3Cash()->id);

    // The fixture's first application becomes visible inside the wave.
    $firstPayment->items->first()->commission->application
        ->forceFill(['admission_wave_id' => $wave->id])->save();

    $scoped = makeUser('keuangan');
    $scoped->dataScopes()->delete();
    $scoped->dataScopes()->create([
        'scope_type' => UserDataScope::TYPE_WAVE,
        'scope_id' => $wave->id,
        'granted_by' => $approver->id,
    ]);

    $this->actingAs($scoped);
    $csv = $this->get(phase2e3ExportUrl('csv'))->assertOk()->streamedContent();

    expect($csv)->toContain($firstPayment->payout_number)
        ->and($csv)->not->toContain($hiddenPayout->payout_number)
        ->and($csv)->not->toContain($hiddenApplication->user->name);
});

function phase2d3AllocationSafe(ReferralCommission $commission): void
{
    phase2e3Allocation($commission);
}

test('header and snapshot mismatches are flagged in the transaction export', function () {
    $approver = makeUser('keuangan');
    $creator = makeUser('keuangan');
    $finalizer = makeUser('keuangan');
    $payer = makeUser('keuangan');
    [, $firstPayment] = phase2e3Fixture($approver, $creator, $finalizer, $payer);

    DB::table('commission_payouts')->where('id', $firstPayment->id)->update(['total_amount' => 555555]);
    DB::table('commission_payout_items')->where('payout_id', $firstPayment->id)
        ->update(['referrer_name_snapshot' => 'Nama Berbeda']);

    $this->actingAs($approver);
    $response = $this->get(phase2e3ExportUrl('xlsx'));
    [$rows] = phase2e3SheetValues($response, 'Transaksi');

    $row = collect($rows)->first(fn ($r) => ($r[0] ?? null) === $firstPayment->payout_number);
    expect($row)->not->toBeNull()
        ->and((int) $row[7])->toBe(555555)
        ->and((int) $row[8])->toBe(100000)
        ->and($row[10])->toBe('ya')
        ->and($row[11])->toBe('ya');
});

test('unsafe anomaly nominals export as text and stay out of clean legacy totals', function () {
    $approver = makeUser('keuangan');
    $creator = makeUser('keuangan');
    $finalizer = makeUser('keuangan');
    $payer = makeUser('keuangan');
    [, $firstPayment] = phase2e3Fixture($approver, $creator, $finalizer, $payer);

    $application = phase2e3Application(['referrer_internal_id' => 'UNSAFE-2E3']);
    $unsafeId = DB::table('referral_commissions')->insertGetId([
        'application_id' => $application->id,
        'referrer_id' => null,
        'commission_rule_id' => null,
        'payment_id' => null,
        'admission_path_id' => $application->admission_path_id,
        'referral_category_id' => $application->referral_category_id,
        'referrer_name' => 'Nominal Raksasa',
        'referral_category_name' => 'Mahasiswa Aktif',
        'amount' => '18446744073709551615',
        'status' => 'paid',
        'approved_by' => $approver->id,
        'approved_at' => now(),
        'paid_by' => $payer->id,
        'paid_at' => now(),
        'paid_note' => null,
        'cancelled_by' => null,
        'cancelled_at' => null,
        'cancellation_reason' => null,
        'cancellation_type' => null,
        'referrer_changed_by' => null,
        'referrer_changed_at' => null,
        'created_at' => now(),
        'updated_at' => now(),
    ]);
    app(CommissionPayoutService::class)->catchUpLegacyAllocations();

    $this->actingAs($approver);
    $response = $this->get(phase2e3ExportUrl('xlsx'));
    [$rows, $sheet] = phase2e3SheetValues($response, 'Legacy & Anomali');

    $rowIndex = null;
    foreach ($rows as $index => $row) {
        if (($row[0] ?? null) === $application->registration_number) {
            $rowIndex = $index;
            break;
        }
    }
    expect($rowIndex)->not->toBeNull();

    $cell = $sheet->getCellByColumnAndRow(3, $rowIndex + 1);
    expect($cell->getDataType())->toBe('s')
        ->and((string) $cell->getValue())->toBe('18446744073709551615');

    // The clean unattributed total in the summary excludes the unsafe row.
    [$summaryRows] = phase2e3SheetValues($response, 'Ringkasan');
    $legacyRow = collect($summaryRows)->first(fn ($r) => ($r[0] ?? null) === 'Legacy Manual Belum Teratribusi (di luar Net Ledger)');
    expect((int) $legacyRow[2])->toBe(75000);
    expect($firstPayment->id)->toBeGreaterThan(0);
    expect($unsafeId)->toBeGreaterThan(0);
});

test('csv export neutralizes formula injection in text cells', function () {
    $approver = makeUser('keuangan');
    $creator = makeUser('keuangan');
    $finalizer = makeUser('keuangan');
    $payer = makeUser('keuangan');
    [, $firstPayment] = phase2e3Fixture($approver, $creator, $finalizer, $payer);

    DB::table('commission_payouts')->where('id', $firstPayment->id)
        ->update(['referrer_name_snapshot' => '=2+5+HACK()']);
    DB::table('commission_payout_items')->where('payout_id', $firstPayment->id)
        ->update(['referrer_name_snapshot' => '=2+5+HACK()']);

    $this->actingAs($approver);
    $csv = $this->get(phase2e3ExportUrl('csv'))->assertOk()->streamedContent();

    expect($csv)->toContain("'=2+5+HACK()")
        ->and($csv)->not->toContain("\n=2+5+HACK(),");
});

test('export row cap is enforced with a clear message', function () {
    Config::set('commission.exports.max_rows', 1);
    $approver = makeUser('keuangan');
    $creator = makeUser('keuangan');
    $finalizer = makeUser('keuangan');
    $payer = makeUser('keuangan');
    phase2e3Fixture($approver, $creator, $finalizer, $payer);

    $this->actingAs($approver);
    $response = $this->get(phase2e3ExportUrl('csv'));
    $response->assertStatus(422);
    expect($response->getContent())->toContain('melebihi batas ekspor');
});

test('export filters scope transactions consistently with the page', function () {
    $approver = makeUser('keuangan');
    $creator = makeUser('keuangan');
    $finalizer = makeUser('keuangan');
    $payer = makeUser('keuangan');
    [, $firstPayment, $reversal] = phase2e3Fixture($approver, $creator, $finalizer, $payer);

    $this->actingAs($approver);

    $future = $this->get(phase2e3ExportUrl('csv', ['date_from' => now()->addDay()->toDateString()]));
    expect($future->streamedContent())->not->toContain($firstPayment->payout_number);

    $reversalsOnly = $this->get(phase2e3ExportUrl('csv', ['kind' => 'reversal']));
    expect($reversalsOnly->streamedContent())->toContain($reversal->payout_number);

    $wrongPeriod = $this->get(phase2e3ExportUrl('csv', ['period_id' => 999999]));
    expect($wrongPeriod->streamedContent())->not->toContain($firstPayment->payout_number);
});

test('report page exposes both download actions', function () {
    $this->actingAs(makeUser('keuangan'));

    Livewire::test(Reports::class)
        ->assertOk()
        ->assertSee('Unduh Excel')
        ->assertSee('Unduh CSV')
        ->assertSee('laporan/ekspor');
});
