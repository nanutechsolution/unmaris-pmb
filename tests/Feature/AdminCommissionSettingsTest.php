<?php

use App\Livewire\Admin\Referrals\Settings as ReferralSettings;
use App\Models\AdmissionPath;
use App\Models\ReferralCategory;
use App\Models\ReferralCommissionRule;
use App\Models\User;
use App\Models\UserDataScope;
use Livewire\Livewire;

/*
 * Commission master-data separation: categories and commission rules moved
 * from the operational commission list to their own Pengaturan Komisi page.
 * CRUD behavior, validation, and referrals.manage gating are unchanged.
 */

function commSetUser(string $role): User
{
    $user = User::factory()->create();
    $user->forceFill(['user_type' => \App\Enums\UserType::Internal, 'is_active' => true])->save();
    $user->syncRoles([$role]);
    $user->dataScopes()->updateOrCreate(
        ['scope_type' => UserDataScope::TYPE_ALL, 'scope_id' => null],
        ['granted_by' => $user->id],
    );

    return $user->fresh();
}

beforeEach(function () {
    $this->withoutVite();
    seedPmb();
    $this->seed(\Database\Seeders\AccessSeeder::class);
});

test('commission list is an operational workspace without master data forms', function () {
    $this->actingAs(commSetUser('admin_pmb'));

    $this->get(route('admin.referrals.index'))
        ->assertOk()
        ->assertSee('Menunggu Persetujuan')
        ->assertDontSee('id="category-name"', false)
        ->assertDontSee('id="rule-amount"', false)
        ->assertDontSee('Tambah Kategori')
        ->assertDontSee('Simpan Aturan');
});

test('settings page hosts category and rule master data in the module navigation', function () {
    $this->actingAs(commSetUser('admin_pmb'));

    $this->get(route('admin.referrals.settings'))
        ->assertOk()
        ->assertSee('Pengaturan Komisi')
        ->assertSee('id="category-name"', false)
        ->assertSee('id="rule-amount"', false)
        ->assertSeeInOrder([
            'Daftar Komisi',
            'Batch Pembayaran',
            'Buat Draft',
            'Laporan',
            'Rekonsiliasi',
            'Pengaturan Komisi',
            'Pemetaan Referer Lama',
        ]);
});

test('category CRUD behaves as before on the settings page', function () {
    $this->actingAs(commSetUser('admin_pmb'));

    $component = Livewire::test(ReferralSettings::class)
        ->set('categoryName', 'Kategori Uji Pemisahan')
        ->set('categorySort', 7)
        ->call('saveCategory')
        ->assertHasNoErrors();

    $category = ReferralCategory::query()->where('name', 'Kategori Uji Pemisahan')->firstOrFail();
    expect($category->sort_order)->toBe(7)
        ->and($category->is_active)->toBeTrue();

    // Duplicate names are still rejected.
    $component
        ->set('categoryName', 'Kategori Uji Pemisahan')
        ->call('saveCategory')
        ->assertHasErrors('categoryName');

    // Edit keeps the same update-by-id behavior.
    $component
        ->call('editCategory', $category->id)
        ->assertSet('categoryName', 'Kategori Uji Pemisahan')
        ->set('categoryName', 'Kategori Uji Berubah')
        ->call('saveCategory')
        ->assertHasNoErrors();

    expect($category->fresh()->name)->toBe('Kategori Uji Berubah');

    // Activate/deactivate toggling is unchanged.
    $component->call('toggleCategory', $category->id);
    expect($category->fresh()->is_active)->toBeFalse();

    $component->call('toggleCategory', $category->id);
    expect($category->fresh()->is_active)->toBeTrue();
});

test('rule CRUD behaves as before on the settings page', function () {
    $this->actingAs(commSetUser('admin_pmb'));

    $pathId = AdmissionPath::query()->where('code', 'reguler')->value('id');
    $categoryId = ReferralCategory::query()->where('name', 'Mahasiswa Aktif')->value('id');

    $component = Livewire::test(ReferralSettings::class)
        ->set('rulePathId', $pathId)
        ->set('ruleCategoryId', $categoryId)
        ->set('ruleAmount', '')
        ->call('saveRule')
        ->assertHasErrors('ruleAmount');

    $component
        ->set('ruleAmount', '123000')
        ->call('saveRule')
        ->assertHasNoErrors();

    $rule = ReferralCommissionRule::query()
        ->where('admission_path_id', $pathId)
        ->where('referral_category_id', $categoryId)
        ->firstOrFail();
    expect((int) $rule->amount)->toBe(123000)
        ->and($rule->is_active)->toBeTrue();

    $component
        ->call('editRule', $rule->id)
        ->assertSet('ruleAmount', '123000')
        ->set('ruleAmount', '124000')
        ->call('saveRule')
        ->assertHasNoErrors();

    expect((int) $rule->fresh()->amount)->toBe(124000);

    $component->call('toggleRule', $rule->id);
    expect($rule->fresh()->is_active)->toBeFalse();

    $component->call('toggleRule', $rule->id);
    expect($rule->fresh()->is_active)->toBeTrue();
});

test('settings page remains behind referrals.manage', function () {
    $this->actingAs(commSetUser('rektor'));

    $this->get(route('admin.referrals.settings'))->assertForbidden();
    $this->get(route('admin.referrals.index'))->assertForbidden();
});
