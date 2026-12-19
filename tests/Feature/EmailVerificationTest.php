<?php

use App\Livewire\Admin\Users\Index as UsersIndex;
use App\Livewire\Auth\Register;
use App\Livewire\Auth\VerifyEmail;
use App\Models\User;
use App\Notifications\VerifyEmailNotification;
use Illuminate\Auth\Events\Registered;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\URL;
use Livewire\Livewire;

beforeEach(function () {
    $this->withoutVite();
    seedPmb();
});

/**
 * Register a fresh applicant through the public registration form.
 */
function registerApplicantThroughForm(string $email = 'calon.mahasiswa@example.test'): User
{
    Livewire::test(Register::class)
        ->set('name', 'Maria Calon Mahasiswa')
        ->set('nomor_hp', '081234567890')
        ->set('email', $email)
        ->set('password', 'Rahasia123')
        ->set('password_confirmation', 'Rahasia123')
        ->call('register')
        ->assertHasNoErrors()
        ->assertRedirect(route('verification.notice', absolute: false));

    return User::query()->where('email', $email)->firstOrFail();
}

test('registration creates an unverified applicant and sends the branded verification email', function () {
    Notification::fake();

    $user = registerApplicantThroughForm();

    expect($user->hasVerifiedEmail())->toBeFalse()
        ->and($user->user_type->value)->toBe('camaba')
        ->and(Auth::id())->toBe($user->id);

    Notification::assertSentTo($user, VerifyEmailNotification::class, function (VerifyEmailNotification $notification) use ($user) {
        $mail = $notification->toMail($user);

        return $mail->subject === 'Verifikasi Email Akun PMB UNMARIS'
            && $mail->view === 'mail.verify-email'
            && str_contains($mail->viewData['url'], '/verify-email/'.$user->id.'/')
            && str_contains($mail->viewData['url'], 'signature=')
            && str_contains($mail->render(), 'UNIVERSITAS STELLA MARIS SUMBA')
            && str_contains($mail->render(), 'Verifikasi Email');
    });
});

test('registration still succeeds when the verification email cannot be sent', function () {
    Notification::fake();
    Event::listen(Registered::class, fn () => throw new RuntimeException('SMTP tidak tersedia'));

    Livewire::test(Register::class)
        ->set('name', 'Budi Tetap Terdaftar')
        ->set('nomor_hp', '081234567891')
        ->set('email', 'budi.tetap@example.test')
        ->set('password', 'Rahasia123')
        ->set('password_confirmation', 'Rahasia123')
        ->call('register')
        ->assertHasNoErrors()
        ->assertRedirect(route('verification.notice', absolute: false))
        ->assertSessionHas('verification_mail_failed', true);

    $user = User::query()->where('email', 'budi.tetap@example.test')->firstOrFail();

    expect($user->hasVerifiedEmail())->toBeFalse()
        ->and(Auth::id())->toBe($user->id);
});

test('unverified applicant is blocked until the signed verification link is opened', function () {
    $user = makeUser('camaba', ['email_verified_at' => null]);

    $this->actingAs($user)
        ->get(route('camaba.dashboard'))
        ->assertRedirect(route('verification.notice'));

    $url = URL::temporarySignedRoute('verification.verify', now()->addMinutes(60), [
        'id' => $user->id,
        'hash' => sha1($user->email),
    ]);

    $this->get($url)->assertRedirect(route('camaba.dashboard'));

    expect($user->fresh()->hasVerifiedEmail())->toBeTrue();

    $this->get(route('camaba.dashboard'))->assertOk();
});

test('a tampered verification link is rejected', function () {
    $user = makeUser('camaba', ['email_verified_at' => null]);

    $url = URL::temporarySignedRoute('verification.verify', now()->addMinutes(60), [
        'id' => $user->id,
        'hash' => sha1($user->email),
    ]);

    $tampered = preg_replace('/signature=[^&]+/', 'signature=invalid', $url);

    $this->actingAs($user)
        ->get($tampered)
        ->assertForbidden();

    expect($user->fresh()->hasVerifiedEmail())->toBeFalse();
});

test('resend verification email is throttled per applicant', function () {
    Notification::fake();
    $user = makeUser('camaba', ['email_verified_at' => null]);

    $this->actingAs($user);

    Livewire::test(VerifyEmail::class)
        ->call('sendVerification')
        ->assertSet('sent', true)
        ->assertHasNoErrors()
        ->call('sendVerification')
        ->assertHasErrors(['resend'])
        ->assertSet('sent', false);

    Notification::assertSentToTimes($user, VerifyEmailNotification::class, 1);
});

test('verified users are redirected away from the verification notice page', function () {
    $user = makeUser('camaba');

    $this->actingAs($user)
        ->get(route('verification.notice'))
        ->assertRedirect(route('dashboard', absolute: false));
});

test('changing the profile email resets verification and sends a new link', function () {
    Notification::fake();
    $user = makeUser('camaba');

    $this->actingAs($user)
        ->patch(route('profile.update'), [
            'name' => $user->name,
            'email' => 'email.baru@example.test',
            'nomor_hp' => '081234567892',
        ])
        ->assertRedirect(route('verification.notice'));

    $user->refresh();

    expect($user->email)->toBe('email.baru@example.test')
        ->and($user->hasVerifiedEmail())->toBeFalse();

    Notification::assertSentTo($user, VerifyEmailNotification::class);
});

test('admin can manually verify an applicant email and the action is audited', function () {
    $admin = makeUser('admin');
    $camaba = makeUser('camaba', ['email_verified_at' => null]);

    $this->actingAs($admin);

    Livewire::test(UsersIndex::class)
        ->call('openConfirmVerify', $camaba->id)
        ->assertSet('confirmKind', 'verify')
        ->call('confirmAction')
        ->assertHasNoErrors();

    expect($camaba->fresh()->hasVerifiedEmail())->toBeTrue();

    $this->assertDatabaseHas('activity_logs', [
        'action' => 'access.user_email_verified_manually',
        'subject_type' => User::class,
        'subject_id' => $camaba->id,
        'user_id' => $admin->id,
    ]);
});

test('staff without user management permission cannot open the users page', function () {
    $akademik = makeUser('akademik');

    $this->actingAs($akademik)
        ->get(route('admin.users'))
        ->assertForbidden();
});
