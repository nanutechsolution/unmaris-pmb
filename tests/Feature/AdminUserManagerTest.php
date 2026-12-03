<?php

use App\Livewire\Admin\UserManager;
use App\Models\User;
use Livewire\Livewire;

beforeEach(function () {
    $this->withoutVite();
});

test('admin can create a staff account with the selected role', function () {
    $admin = User::factory()->create(['role' => 'admin', 'nomor_hp' => '081200000001']);
    $this->actingAs($admin);

    Livewire::test(UserManager::class)
        ->set('activeTab', 'petugas')
        ->call('create')
        ->assertSet('role', 'keuangan')
        ->set('name', 'Petugas Keuangan')
        ->set('email', 'keuangan@example.com')
        ->set('nomor_hp', '081234567890')
        ->set('role', 'keuangan')
        ->set('password', 'password123')
        ->call('store')
        ->assertHasNoErrors()
        ->assertSet('activeTab', 'petugas');

    $created = User::where('email', 'keuangan@example.com')->first();

    expect($created)->not->toBeNull()
        ->and($created->role)->toBe('keuangan')
        ->and($created->email_verified_at)->not->toBeNull();
});

test('editing a staff account keeps its role instead of turning it into camaba', function () {
    $admin = User::factory()->create(['role' => 'admin', 'nomor_hp' => '081200000001']);
    $petugas = User::factory()->create([
        'role' => 'akademik',
        'nomor_hp' => '081200000002',
    ]);

    $this->actingAs($admin);

    Livewire::test(UserManager::class)
        ->call('edit', $petugas->id)
        ->assertSet('role', 'akademik')
        ->set('name', 'Nama Petugas Baru')
        ->call('update')
        ->assertHasNoErrors();

    $petugas->refresh();

    expect($petugas->name)->toBe('Nama Petugas Baru')
        ->and($petugas->role)->toBe('akademik');
});

test('admin can promote a camaba to a staff role', function () {
    $admin = User::factory()->create(['role' => 'admin', 'nomor_hp' => '081200000001']);
    $camaba = User::factory()->create(['role' => 'camaba', 'nomor_hp' => '081200000003']);

    $this->actingAs($admin);

    Livewire::test(UserManager::class)
        ->call('edit', $camaba->id)
        ->set('role', 'keuangan')
        ->call('update')
        ->assertHasNoErrors()
        ->assertSet('activeTab', 'petugas');

    expect($camaba->fresh()->role)->toBe('keuangan');
});

test('non admin staff cannot create or promote accounts to a staff role', function () {
    $akademik = User::factory()->create(['role' => 'akademik', 'nomor_hp' => '081200000004']);
    $keuangan = User::factory()->create(['role' => 'keuangan', 'nomor_hp' => '081200000005']);

    $this->actingAs($akademik);

    Livewire::test(UserManager::class)
        ->set('activeTab', 'petugas')
        ->call('create')
        ->assertSet('role', 'camaba')
        ->set('name', 'Akun Baru')
        ->set('email', 'akunbaru@example.com')
        ->set('nomor_hp', '081234567891')
        ->set('password', 'password123')
        ->call('store')
        ->assertHasNoErrors();

    expect(User::where('email', 'akunbaru@example.com')->first()->role)->toBe('camaba');

    Livewire::test(UserManager::class)
        ->call('edit', $keuangan->id)
        ->set('name', 'Tetap Keuangan')
        ->set('role', 'camaba')
        ->call('update')
        ->assertHasNoErrors();

    expect($keuangan->fresh()->role)->toBe('keuangan');
});

test('admin cannot demote their own account', function () {
    $admin = User::factory()->create(['role' => 'admin', 'nomor_hp' => '081200000006']);
    $this->actingAs($admin);

    Livewire::test(UserManager::class)
        ->call('edit', $admin->id)
        ->set('name', 'Admin Diperbarui')
        ->set('role', 'camaba')
        ->call('update')
        ->assertHasNoErrors();

    $admin->refresh();

    expect($admin->name)->toBe('Admin Diperbarui')
        ->and($admin->role)->toBe('admin');
});
