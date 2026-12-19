<?php

use App\Livewire\Profile\WhatsAppVerification;
use Illuminate\Support\Facades\Http;
use Livewire\Livewire;

beforeEach(function () {
    $this->withoutVite();
    seedPmb();

    config([
        'services.fonnte.token' => 'token-uji',
        'services.fonnte.url' => 'https://api.fonnte.com/send',
    ]);
});

function fakeFonnteOtp(string &$capturedMessage): void
{
    Http::fake(function ($request) use (&$capturedMessage) {
        $capturedMessage = (string) ($request->data()['message'] ?? '');

        return Http::response(['status' => true, 'detail' => 'success'], 200);
    });
}

function extractOtpCode(string $message): string
{
    preg_match('/\b(\d{6})\b/', $message, $matches);

    return $matches[1] ?? '';
}

test('sending OTP calls Fonnte and verifying the code marks the phone verified', function () {
    $message = '';
    fakeFonnteOtp($message);

    $user = makeUser('camaba', [
        'nomor_hp' => '081234567890',
        'nomor_hp_verified_at' => null,
    ]);

    $this->actingAs($user);

    Livewire::test(WhatsAppVerification::class)
        ->call('sendCode')
        ->assertSet('error', '')
        ->assertSee('Kode OTP telah dikirim');

    $code = extractOtpCode($message);

    expect(strlen($code))->toBe(6)
        ->and($message)->toContain('PMB UNMARIS');

    Http::assertSent(function ($request) {
        return $request->url() === 'https://api.fonnte.com/send'
            && $request->hasHeader('Authorization', 'token-uji')
            && ($request->data()['target'] ?? null) === '6281234567890';
    });

    Livewire::test(WhatsAppVerification::class)
        ->set('code', $code)
        ->call('verify')
        ->assertHasNoErrors()
        ->assertSet('error', '')
        ->assertSee('Nomor WhatsApp berhasil diverifikasi');

    $user->refresh();

    expect($user->hasVerifiedPhone())->toBeTrue()
        ->and($user->nomor_hp_verified_at)->not->toBeNull();
});

test('wrong OTP is rejected and locks after the maximum attempts', function () {
    $message = '';
    fakeFonnteOtp($message);

    $user = makeUser('camaba', [
        'nomor_hp' => '081234567891',
        'nomor_hp_verified_at' => null,
    ]);

    $this->actingAs($user);

    Livewire::test(WhatsAppVerification::class)->call('sendCode');

    $correct = extractOtpCode($message);
    $wrong = $correct === '000000' ? '111111' : '000000';

    $component = Livewire::test(WhatsAppVerification::class);

    for ($i = 1; $i <= 4; $i++) {
        $component->set('code', $wrong)
            ->call('verify')
            ->assertSet('error', 'Kode OTP salah. Periksa kembali kode yang dikirim ke WhatsApp Anda.');
    }

    $component->set('code', $wrong)
        ->call('verify')
        ->assertSet('error', 'Terlalu banyak percobaan kode salah. Minta kode OTP baru.');

    $component->set('code', $correct)
        ->call('verify')
        ->assertSet('error', 'Kode OTP tidak ditemukan atau sudah tidak berlaku. Minta kode baru.');

    expect($user->fresh()->hasVerifiedPhone())->toBeFalse();
});

test('expired OTP is rejected', function () {
    $message = '';
    fakeFonnteOtp($message);

    $user = makeUser('camaba', [
        'nomor_hp' => '081234567892',
        'nomor_hp_verified_at' => null,
    ]);

    $this->actingAs($user);

    Livewire::test(WhatsAppVerification::class)->call('sendCode');

    $code = extractOtpCode($message);

    $this->travel(6)->minutes();

    Livewire::test(WhatsAppVerification::class)
        ->set('code', $code)
        ->call('verify')
        ->assertSet('error', 'Kode OTP sudah kedaluwarsa. Minta kode baru.');

    expect($user->fresh()->hasVerifiedPhone())->toBeFalse();
});

test('clicking verify before filling the OTP code shows validation instead of an error', function () {
    Http::fake();

    $user = makeUser('camaba', [
        'nomor_hp' => '081234567891',
        'nomor_hp_verified_at' => null,
    ]);

    $this->actingAs($user);

    Livewire::test('profile.whatsapp-verification')
        ->call('verify')
        ->assertHasErrors(['code' => 'required'])
        ->assertSee('Masukkan 6 digit kode OTP.');

    Http::assertNothingSent();
    expect($user->fresh()->hasVerifiedPhone())->toBeFalse();
});

test('resending OTP is throttled for 60 seconds per account', function () {
    $message = '';
    fakeFonnteOtp($message);

    $user = makeUser('camaba', [
        'nomor_hp' => '081234567893',
        'nomor_hp_verified_at' => null,
    ]);

    $this->actingAs($user);

    $component = Livewire::test(WhatsAppVerification::class)
        ->call('sendCode')
        ->assertSet('error', '');

    $component->call('sendCode')
        ->assertSet('error', fn ($error) => str_contains($error, 'Tunggu'));

    Http::assertSentCount(1);

    $this->travel(61)->seconds();

    Livewire::test(WhatsAppVerification::class)
        ->call('sendCode')
        ->assertSet('error', '');

    Http::assertSentCount(2);
});

test('OTP is not sent when Fonnte is not configured', function () {
    Http::fake();

    $user = makeUser('camaba', [
        'nomor_hp' => '081234567894',
        'nomor_hp_verified_at' => null,
    ]);

    $this->actingAs($user);

    config(['services.fonnte.token' => '']);

    Livewire::test(WhatsAppVerification::class)
        ->call('sendCode')
        ->assertSet('error', 'Layanan OTP WhatsApp belum dikonfigurasi. Hubungi panitia PMB.');

    Http::assertNothingSent();
});

test('OTP fails cleanly when Fonnte rejects the request', function () {
    $user = makeUser('camaba', [
        'nomor_hp' => '081234567894',
        'nomor_hp_verified_at' => null,
    ]);

    $this->actingAs($user);

    Http::fake([
        'api.fonnte.com/*' => Http::response(['status' => false, 'reason' => 'token tidak valid'], 200),
    ]);

    Livewire::test(WhatsAppVerification::class)
        ->call('sendCode')
        ->assertSet('error', 'Kode OTP gagal dikirim oleh layanan WhatsApp. Coba lagi beberapa saat lagi.');

    expect($user->fresh()->hasVerifiedPhone())->toBeFalse();
});

test('a phone number verified on another account cannot be verified again', function () {
    $message = '';
    fakeFonnteOtp($message);

    $first = makeUser('camaba', [
        'nomor_hp' => '081234567895',
        'nomor_hp_verified_at' => now(),
    ]);
    $second = makeUser('camaba', [
        'nomor_hp' => '6281234567895',
        'nomor_hp_verified_at' => null,
    ]);

    $this->actingAs($second);

    Livewire::test(WhatsAppVerification::class)
        ->call('sendCode')
        ->assertSet('error', 'Nomor WhatsApp ini sudah terverifikasi pada akun lain.');

    Http::assertNothingSent();
    expect($second->fresh()->hasVerifiedPhone())->toBeFalse();
    expect($first->fresh()->hasVerifiedPhone())->toBeTrue();
});

test('changing the profile phone number resets WhatsApp verification', function () {
    $user = makeUser('camaba', [
        'nomor_hp' => '081234567896',
        'nomor_hp_verified_at' => now(),
    ]);

    $this->actingAs($user)
        ->patch(route('profile.update'), [
            'name' => $user->name,
            'email' => $user->email,
            'nomor_hp' => '081234567897',
        ])
        ->assertRedirect()
        ->assertSessionHasNoErrors();

    expect($user->fresh()->nomor_hp)->toBe('081234567897')
        ->and($user->fresh()->nomor_hp_verified_at)->toBeNull();
});

test('whatsapp verification view is self-contained when render variables are absent', function () {
    $user = makeUser('camaba', [
        'nomor_hp' => '081234567899',
        'nomor_hp_verified_at' => null,
    ]);

    $this->actingAs($user);

    $html = view('livewire.profile.whatsapp-verification', [
        'errors' => new \Illuminate\Support\ViewErrorBag,
    ])->render();

    expect($html)
        ->toContain('Verifikasi WhatsApp')
        ->toContain('Kirim Kode OTP')
        ->toContain('081234567899');
});

test('whatsapp verification also works through the Volt view fallback when the class is unavailable', function () {
    $message = '';
    fakeFonnteOtp($message);

    $user = makeUser('camaba', [
        'nomor_hp' => '081234567892',
        'nomor_hp_verified_at' => null,
    ]);

    $this->actingAs($user);

    $componentClass = app(\Livewire\Volt\ComponentResolver::class)->resolve(
        'profile.whatsapp-verification',
        [resource_path('views/livewire')],
    );

    expect($componentClass)->toBeString();

    \Livewire\Livewire::component('profile.whatsapp-verification', $componentClass);

    Livewire::test('profile.whatsapp-verification')
        ->call('sendCode')
        ->assertSet('error', '')
        ->assertSee('Kode OTP telah dikirim');

    Livewire::test('profile.whatsapp-verification')
        ->call('verify')
        ->assertHasErrors(['code' => 'required'])
        ->assertSee('Masukkan 6 digit kode OTP.');

    $code = extractOtpCode($message);

    Livewire::test('profile.whatsapp-verification')
        ->set('code', $code)
        ->call('verify')
        ->assertHasNoErrors()
        ->assertSet('error', '')
        ->assertSee('Nomor WhatsApp berhasil diverifikasi');

    expect($user->fresh()->hasVerifiedPhone())->toBeTrue();
});

test('profile page renders the WhatsApp verification component', function () {
    $user = makeUser('camaba', [
        'nomor_hp' => '081234567898',
        'nomor_hp_verified_at' => null,
    ]);

    $this->actingAs($user)
        ->get(route('profile'))
        ->assertOk()
        ->assertSeeLivewire('profile.whatsapp-verification')
        ->assertSee('Verifikasi WhatsApp')
        ->assertSee('Kirim Kode OTP')
        ->assertSee('Belum terverifikasi');
});
