<?php

use App\Models\User;
use Livewire\Volt\Volt;

test('the login page provides a password visibility toggle', function () {
    $this->get('/login')
        ->assertOk()
        ->assertSee('data-password-toggle', false)
        ->assertSee('Tampilkan password');
});

test('the register page provides visibility toggles for both passwords', function () {
    $this->get('/register')
        ->assertOk()
        ->assertSee('data-password-toggle', false)
        ->assertSee('Konfirmasi password sama');
});

test('login shows a clear indonesian message for invalid credentials', function () {
    $user = User::factory()->create();

    $component = Volt::test('pages.auth.login')
        ->set('form.email', $user->email)
        ->set('form.password', 'wrong-password');

    $component->call('login');

    $component
        ->assertHasErrors(['form.credentials'])
        ->assertSee('Tidak dapat masuk')
        ->assertSee('Email atau password yang Anda masukkan salah')
        ->assertNoRedirect();

    $this->assertGuest();
});

test('login validates empty fields with indonesian messages', function () {
    $component = Volt::test('pages.auth.login');

    $component->call('login');

    $component
        ->assertHasErrors(['form.email', 'form.password'])
        ->assertSee('Alamat email wajib diisi.')
        ->assertSee('Password wajib diisi.');
});

test('login shows a clear indonesian message after too many attempts', function () {
    $user = User::factory()->create();

    for ($attempt = 0; $attempt < 5; $attempt++) {
        Volt::test('pages.auth.login')
            ->set('form.email', $user->email)
            ->set('form.password', 'wrong-password')
            ->call('login');
    }

    $component = Volt::test('pages.auth.login')
        ->set('form.email', $user->email)
        ->set('form.password', 'wrong-password');

    $component->call('login');

    $component
        ->assertHasErrors(['form.credentials'])
        ->assertSee('Terlalu banyak percobaan masuk');
});

test('login accepts an email written in uppercase', function () {
    $user = User::factory()->create(['email' => 'user@example.com']);

    $component = Volt::test('pages.auth.login')
        ->set('form.email', '  USER@EXAMPLE.COM  ')
        ->set('form.password', 'password');

    $component->call('login');

    $component
        ->assertHasNoErrors()
        ->assertRedirect(route('dashboard', absolute: false));

    $this->assertAuthenticatedAs($user);
});

test('register validates empty fields with indonesian messages', function () {
    $component = Volt::test('pages.auth.register');

    $component->call('register');

    $component
        ->assertHasErrors(['name', 'nomor_hp', 'email', 'password'])
        ->assertSee('Nama lengkap wajib diisi.')
        ->assertSee('Nomor WhatsApp wajib diisi.')
        ->assertSee('Alamat email wajib diisi.')
        ->assertSee('Password wajib dibuat.');
});

test('register rejects a whatsapp number that is too short with a clear message', function () {
    $component = Volt::test('pages.auth.register')
        ->set('name', 'Test User')
        ->set('nomor_hp', '0812')
        ->set('email', 'test@example.com')
        ->set('password', 'password')
        ->set('password_confirmation', 'password');

    $component->call('register');

    $component
        ->assertHasErrors(['nomor_hp'])
        ->assertSee('Nomor WhatsApp harus terdiri dari 10 sampai 15 angka');
});

test('register explains a password mismatch in indonesian', function () {
    $component = Volt::test('pages.auth.register')
        ->set('name', 'Test User')
        ->set('nomor_hp', '081234567890')
        ->set('email', 'test@example.com')
        ->set('password', 'password')
        ->set('password_confirmation', 'password-beda');

    $component->call('register');

    $component
        ->assertHasErrors(['password'])
        ->assertSee('Konfirmasi password belum sama.');
});

test('register rejects an email that is already used with a clear message', function () {
    User::factory()->create(['email' => 'used@example.com']);

    $component = Volt::test('pages.auth.register')
        ->set('name', 'Test User')
        ->set('nomor_hp', '081234567890')
        ->set('email', 'used@example.com')
        ->set('password', 'password')
        ->set('password_confirmation', 'password');

    $component->call('register');

    $component
        ->assertHasErrors(['email'])
        ->assertSee('Email ini sudah terdaftar.');
});

test('register normalizes the name, email, and whatsapp number', function () {
    $component = Volt::test('pages.auth.register')
        ->set('name', '  Test   User  ')
        ->set('nomor_hp', '+62 812-3456-7890')
        ->set('email', ' Test.User@Example.COM ')
        ->set('password', 'password123')
        ->set('password_confirmation', 'password123');

    $component->call('register');

    $component
        ->assertHasNoErrors()
        ->assertRedirect(route('dashboard', absolute: false));

    $user = User::where('email', 'test.user@example.com')->first();

    expect($user)->not->toBeNull();
    expect($user->name)->toBe('Test User');
    expect($user->nomor_hp)->toBe('081234567890');
});
