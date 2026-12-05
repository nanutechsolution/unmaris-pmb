<?php

use App\Enums\UserType;
use App\Livewire\Auth\Login;
use App\Livewire\Auth\Register;
use App\Models\User;
use Illuminate\Support\Facades\Hash;
use Livewire\Livewire;

beforeEach(function () {
    $this->withoutVite();
});

test('registration creates a camaba account and never allows privilege mass assignment', function () {
    Livewire::test(Register::class)
        ->set('name', 'Calon Mahasiswa')
        ->set('email', 'calon@example.com')
        ->set('nomor_hp', '081234567890')
        ->set('password', 'rahasia123')
        ->set('password_confirmation', 'rahasia123')
        ->call('register')
        ->assertHasNoErrors()
        ->assertRedirect(route('verification.notice'));

    $user = User::where('email', 'calon@example.com')->firstOrFail();

    expect($user->user_type)->toBe(UserType::Camaba)
        ->and($user->is_active)->toBeTrue()
        ->and($user->email_verified_at)->toBeNull()
        ->and(Hash::check('rahasia123', $user->password))->toBeTrue();

    $user->fill(['user_type' => UserType::Internal, 'is_active' => false])->save();

    expect($user->fresh()->user_type)->toBe(UserType::Camaba)
        ->and($user->fresh()->is_active)->toBeTrue();
});

test('active user can log in and is redirected to the dashboard', function () {
    $user = makeCamaba();

    Livewire::test(Login::class)
        ->set('form.email', $user->email)
        ->set('form.password', 'password')
        ->call('login')
        ->assertHasNoErrors()
        ->assertRedirect(route('dashboard'));

    $this->assertAuthenticatedAs($user);
});

test('inactive user cannot log in', function () {
    $user = makeCamaba(['is_active' => false]);

    Livewire::test(Login::class)
        ->set('form.email', $user->email)
        ->set('form.password', 'password')
        ->call('login')
        ->assertHasErrors('form.credentials');

    $this->assertGuest();
});

test('wrong credentials are rejected', function () {
    $user = makeCamaba();

    Livewire::test(Login::class)
        ->set('form.email', $user->email)
        ->set('form.password', 'password-salah')
        ->call('login')
        ->assertHasErrors('form.credentials');

    $this->assertGuest();
});

test('staff and applicants are redirected to their own dashboards', function () {
    $this->actingAs(makeCamaba())
        ->get(route('dashboard'))
        ->assertRedirect(route('camaba.dashboard'));

    $this->actingAs(makeUser('admin'))
        ->get(route('dashboard'))
        ->assertRedirect(route('admin.dashboard'));
});

test('inactive session user is logged out by middleware', function () {
    $user = makeCamaba();
    $user->forceFill(['is_active' => false])->save();

    $this->actingAs($user->fresh())
        ->get(route('dashboard'))
        ->assertRedirect(route('login'));

    $this->assertGuest();
});

test('login and register forms expose accessible password visibility toggles', function () {
    $this->get(route('login'))
        ->assertOk()
        ->assertSee('Tampilkan kata sandi');

    $this->get(route('register'))
        ->assertOk()
        ->assertSee('Tampilkan kata sandi');
});
