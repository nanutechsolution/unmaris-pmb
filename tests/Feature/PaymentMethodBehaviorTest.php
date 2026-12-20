<?php

use App\Enums\PaymentStatus;
use App\Livewire\Admin\Master\PaymentMethodManager;
use App\Livewire\Camaba\Payment as CamabaPayment;
use App\Models\AdmissionPath;
use App\Models\PaymentMethod;
use App\Models\StudyProgram;
use App\Services\ApplicationService;
use App\Services\PaymentService;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;

beforeEach(function () {
    $this->withoutVite();
    seedPmb();
});

function paymentMethodTestData(): array
{
    return [
        'admission_path_id' => AdmissionPath::query()->where('code', 'reguler')->value('id'),
        'admission_wave_id' => null,
        'study_program_choice_1_id' => StudyProgram::query()->where('code', 'teknik-informatika')->value('id'),
        'study_program_choice_2_id' => null,
        'registration_source' => 'instagram',
        'registration_source_notes' => null,
    ];
}

test('applicant payment page shows active cash as officer-recorded info and only offers transfer accounts', function () {
    $camaba = makeCamaba();
    $application = app(ApplicationService::class)->startApplication($camaba, paymentMethodTestData());
    $this->actingAs($camaba);

    $cash = PaymentMethod::query()->where('code', 'CASH')->firstOrFail();
    $transfer = PaymentMethod::transfer()->firstOrFail();

    $component = Livewire::test(CamabaPayment::class);

    expect($component->viewData('methods')->pluck('id')->all())
        ->toContain($transfer->id)
        ->not->toContain($cash->id);

    $component
        ->assertSee('Pembayaran tunai tersedia')
        ->assertSee($cash->name)
        ->assertSee('tidak dipilih melalui unggah bukti transfer');

    $cash->forceFill(['is_active' => false])->save();

    Livewire::test(CamabaPayment::class)
        ->assertDontSee('Pembayaran tunai tersedia')
        ->assertDontSee($cash->name);
});

test('verified cash payment shows payment summary instead of transfer accounts', function () {
    $admin = makeUser('admin');
    $camaba = makeCamaba();
    $application = app(ApplicationService::class)->startApplication($camaba, paymentMethodTestData());

    $payment = app(PaymentService::class)->recordCash(
        $application->fresh()->payment,
        $admin,
        ['paid_at' => now()->toDateString()],
    );

    $this->actingAs($camaba);

    Livewire::test(CamabaPayment::class)
        ->assertSee('Pembayaran Diterima')
        ->assertSee('Tanggal pembayaran')
        ->assertSee('Metode pembayaran')
        ->assertSee($payment->receipt_number)
        ->assertSee('Unduh Kuitansi')
        ->assertSee('Unggah Bukti Kuitansi Tunai (Cap Basah)')
        ->assertDontSee('Rekening Resmi')
        ->assertDontSee('21860-10007-26301')
        ->assertDontSee('Pembayaran tunai tersedia');
});

test('applicant cannot upload transfer proof with a cash or inactive transfer method', function () {
    Storage::fake('local');

    $camaba = makeCamaba();
    $application = app(ApplicationService::class)->startApplication($camaba, paymentMethodTestData());
    $payment = $application->fresh()->payment;
    $this->actingAs($camaba);

    $cash = PaymentMethod::cash()->firstOrFail();

    // A stale/historical cash method on the payment must not become the default
    // when the applicant uploads a transfer proof.
    $payment->forceFill(['payment_method_id' => $cash->id])->save();

    Livewire::test(CamabaPayment::class)
        ->assertSet('payment_method_id', PaymentMethod::transfer()->value('id'));

    Livewire::test(CamabaPayment::class)
        ->set('payment_method_id', $cash->id)
        ->set('paid_at', now()->toDateString())
        ->set('proof', UploadedFile::fake()->create('bukti.pdf', 100, 'application/pdf'))
        ->call('uploadProof')
        ->assertHasErrors('payment_method_id');

    expect($payment->fresh()->status)->toBe(PaymentStatus::Unpaid);

    $inactive = PaymentMethod::transfer()->firstOrFail();
    $inactive->forceFill(['is_active' => false])->save();

    Livewire::test(CamabaPayment::class)
        ->set('payment_method_id', $inactive->id)
        ->set('paid_at', now()->toDateString())
        ->set('proof', UploadedFile::fake()->create('bukti.pdf', 100, 'application/pdf'))
        ->call('uploadProof')
        ->assertHasErrors('payment_method_id');

    expect($payment->fresh()->status)->toBe(PaymentStatus::Unpaid);

    expect(fn () => app(PaymentService::class)->uploadProof(
        $application->fresh(),
        ['payment_method_id' => $cash->id, 'paid_at' => now()->toDateString()],
        UploadedFile::fake()->create('bukti.pdf', 100, 'application/pdf'),
    ))->toThrow(RuntimeException::class, 'tidak aktif');
});

test('admin payment method manager marks cash as officer-recorded and protects it', function () {
    $admin = makeUser('admin');
    $this->actingAs($admin);

    $cash = PaymentMethod::query()->where('code', 'CASH')->firstOrFail();

    Livewire::test(PaymentMethodManager::class)
        ->assertSee('Pembayaran tunai dicatat petugas')
        ->assertDontSee('wire:click="delete('.$cash->id.')"', false)
        ->call('delete', $cash->id)
        ->assertHasErrors('delete');

    expect(PaymentMethod::find($cash->id))->not->toBeNull();

    Livewire::test(PaymentMethodManager::class)
        ->call('edit', $cash->id)
        ->assertSet('form.code', 'CASH')
        ->set('form.code', 'CASH2')
        ->set('form.name', 'Tunai Baru')
        ->set('form.account_number', '')
        ->set('form.account_holder', '')
        ->call('save')
        ->assertHasNoErrors();

    expect($cash->fresh()->code)->toBe('CASH')
        ->and($cash->fresh()->name)->toBe('Tunai Baru')
        ->and($cash->fresh()->account_number)->toBe($cash->account_number)
        ->and($cash->fresh()->account_holder)->toBe($cash->account_holder);
});

test('deactivating the cash method disables officer cash recording', function () {
    $admin = makeUser('admin');
    $camaba = makeCamaba();
    $application = app(ApplicationService::class)->startApplication($camaba, paymentMethodTestData());

    $cash = PaymentMethod::query()->where('code', 'CASH')->firstOrFail();
    $this->actingAs($admin);

    Livewire::test(PaymentMethodManager::class)
        ->call('toggle', $cash->id)
        ->assertHasNoErrors();

    expect($cash->fresh()->is_active)->toBeFalse();

    expect(fn () => app(PaymentService::class)->recordCash(
        $application->fresh()->payment,
        $admin,
        ['paid_at' => now()->toDateString()],
    ))->toThrow(RuntimeException::class, 'belum aktif');

    Livewire::test(PaymentMethodManager::class)
        ->call('toggle', $cash->id)
        ->assertHasNoErrors();

    expect($cash->fresh()->is_active)->toBeTrue();
});
