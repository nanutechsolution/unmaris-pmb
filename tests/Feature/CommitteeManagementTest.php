<?php

use App\Enums\CommitteeDecreeType;
use App\Enums\Permission;
use App\Livewire\Admin\Committees\Index as CommitteeIndex;
use App\Models\AcademicYear;
use App\Models\Committee;
use App\Models\CommitteeMember;
use App\Models\User;
use App\Services\CommitteeService;
use Illuminate\Database\QueryException;
use Livewire\Livewire;

beforeEach(function () {
    $this->withoutVite();
    seedPmb();
});

/**
 * Create an additional academic year for cross-year scenarios.
 */
function committeeTestYear(string $name, string $startsOn, string $endsOn): AcademicYear
{
    return AcademicYear::create([
        'name' => $name,
        'starts_on' => $startsOn,
        'ends_on' => $endsOn,
        'is_active' => false,
    ]);
}

/**
 * Create a committee with a predictable name for the given year.
 */
function committeeTestCommittee(AcademicYear $year, string $name, array $attributes = []): Committee
{
    return Committee::create(array_merge([
        'academic_year_id' => $year->id,
        'name' => $name,
        'description' => null,
        'decree_number' => null,
        'decree_date' => null,
        'is_active' => true,
    ], $attributes));
}

/**
 * Attach a user to a committee.
 */
function committeeTestMember(Committee $committee, User $user, string $position = 'anggota', array $attributes = []): CommitteeMember
{
    return CommitteeMember::create(array_merge([
        'committee_id' => $committee->id,
        'user_id' => $user->id,
        'position' => $position,
        'status' => 'active',
        'joined_at' => now()->toDateString(),
        'ended_at' => null,
        'notes' => null,
    ], $attributes));
}

test('administrator dapat membuka halaman kepanitiaan dan default mengikuti tahun akademik aktif', function () {
    $this->actingAs(makeUser('admin'))
        ->get(route('admin.committees.index'))
        ->assertOk()
        ->assertSee('Kepanitiaan');

    Livewire::test(CommitteeIndex::class)
        ->assertSet('academic_year', (string) AcademicYear::active()->id);

    $this->actingAs(makeUser('akademik'))
        ->get(route('admin.committees.index'))
        ->assertForbidden();

    $this->actingAs(makeUser('keuangan'))
        ->get(route('admin.committees.index'))
        ->assertForbidden();
});

test('kepanitiaan dibuat pada tahun akademik terpilih dan anggota dapat diberi jabatan', function () {
    $staff = makeUser('akademik', ['name' => 'Panitia Satu']);
    $this->actingAs(makeUser('admin'));

    $component = Livewire::test(CommitteeIndex::class)
        ->call('create')
        ->set('form.name', 'Panitia Penerimaan Mahasiswa Baru')
        ->set('form.decree_number', '001/SK/UNMARIS/2027')
        ->set('form.decree_date', '2027-01-10')
        ->set('form.is_active', true)
        ->call('save')
        ->assertHasNoErrors();

    $committee = Committee::query()->where('name', 'Panitia Penerimaan Mahasiswa Baru')->firstOrFail();

    expect($committee->academic_year_id)->toBe(AcademicYear::active()->id)
        ->and($committee->is_active)->toBeTrue()
        ->and($committee->decree_number)->toBe('001/SK/UNMARIS/2027');

    $component
        ->set('memberForm.user_id', (string) $staff->id)
        ->set('memberForm.position', 'ketua')
        ->set('memberForm.joined_at', '2027-01-11')
        ->call('addMember')
        ->assertHasNoErrors();

    $member = CommitteeMember::query()
        ->where('committee_id', $committee->id)
        ->where('user_id', $staff->id)
        ->firstOrFail();

    expect($member->position->value)->toBe('ketua')
        ->and($member->status->value)->toBe('active');

    $component->call('updateMemberPosition', $member->id, 'sekretaris');

    expect($member->fresh()->position->value)->toBe('sekretaris')
        ->and($staff->fresh()->getRoleNames()->sort()->values()->all())
        ->toBe(['panitia_seleksi', 'penguji_ujian_tulis', 'verifikator_berkas']);
});

test('mengakhiri penugasan menyimpan riwayat tanpa mengubah akun pengguna', function () {
    $staff = makeUser('akademik');
    $committee = committeeTestCommittee(AcademicYear::active(), 'Panitia Aktif');
    $member = committeeTestMember($committee, $staff, 'ketua');

    $this->actingAs(makeUser('admin'));

    Livewire::test(CommitteeIndex::class)
        ->set('academic_year', (string) AcademicYear::active()->id)
        ->call('selectCommittee', $committee->id)
        ->call('endMember', $member->id)
        ->assertHasNoErrors();

    $fresh = $member->fresh();

    expect($fresh)->not->toBeNull()
        ->and($fresh->status->value)->toBe('ended')
        ->and($fresh->ended_at)->not->toBeNull()
        ->and($fresh->position->value)->toBe('ketua')
        ->and($fresh->joined_at)->not->toBeNull();

    expect($staff->fresh()->getRoleNames()->sort()->values()->all())
        ->toBe(['panitia_seleksi', 'penguji_ujian_tulis', 'verifikator_berkas'])
        ->and($staff->fresh()->is_active)->toBeTrue();
});

test('duplikasi kepanitiaan tahun sebelumnya menghasilkan draft tahun baru tanpa mengubah riwayat asal', function () {
    $activeMember = makeUser('akademik');
    $endedMember = makeUser('keuangan');

    $sourceYear = committeeTestYear('2025/2026', '2025-08-01', '2026-07-31');
    $source = committeeTestCommittee($sourceYear, 'Panitia PMB 2025/2026', [
        'decree_number' => '001/SK/2025',
        'decree_date' => '2025-09-01',
    ]);

    committeeTestMember($source, $activeMember, 'ketua');
    committeeTestMember($source, $endedMember, 'anggota', [
        'status' => 'ended',
        'ended_at' => '2026-01-31',
    ]);

    $targetYear = AcademicYear::active();

    $this->actingAs(makeUser('admin'));

    Livewire::test(CommitteeIndex::class)
        ->set('academic_year', (string) $sourceYear->id)
        ->call('selectCommittee', $source->id)
        ->call('openDuplicate')
        ->assertSet('duplicateForm.academic_year_id', (string) $targetYear->id)
        ->set('duplicateForm.name', 'Panitia PMB 2027/2028 Duplikat')
        ->call('duplicate')
        ->assertHasNoErrors();

    $copy = Committee::query()
        ->where('academic_year_id', $targetYear->id)
        ->where('name', 'Panitia PMB 2027/2028 Duplikat')
        ->firstOrFail();

    expect($copy->is_active)->toBeFalse()
        ->and($copy->decree_number)->toBeNull()
        ->and($copy->members)->toHaveCount(1)
        ->and($copy->members->first()->user_id)->toBe($activeMember->id)
        ->and($copy->members->first()->position->value)->toBe('ketua')
        ->and($copy->members->first()->status->value)->toBe('active');

    $source->refresh();

    expect($source->is_active)->toBeTrue()
        ->and($source->decree_number)->toBe('001/SK/2025')
        ->and($source->members)->toHaveCount(2)
        ->and($source->members()->where('status', 'ended')->count())->toBe(1);
});

test('filter tahun akademik menampilkan kepanitiaan sesuai tahun dan riwayat tetap dapat diakses', function () {
    $currentYear = AcademicYear::active();
    $previousYear = committeeTestYear('2024/2025', '2024-08-01', '2025-07-31');

    committeeTestCommittee($currentYear, 'Panitia Saat Ini');
    committeeTestCommittee($previousYear, 'Panitia Tahun Lama');

    $this->actingAs(makeUser('admin'));

    $component = Livewire::test(CommitteeIndex::class)
        ->assertSet('academic_year', (string) $currentYear->id);

    $currentNames = $component->viewData('committees')->pluck('name');

    expect($currentNames)->toContain('Panitia Saat Ini')
        ->and($currentNames)->not->toContain('Panitia Tahun Lama');

    $component->set('academic_year', (string) $previousYear->id)
        ->assertSee('Panitia Tahun Lama')
        ->assertDontSee('Panitia Saat Ini');

    $previousNames = $component->viewData('committees')->pluck('name');

    expect($previousNames)->toContain('Panitia Tahun Lama')
        ->and($previousNames)->not->toContain('Panitia Saat Ini');
});

test('jabatan kepanitiaan tidak menambah peran atau hak akses aplikasi', function () {
    $member = makeUser('akademik');
    $committee = committeeTestCommittee(AcademicYear::active(), 'Panitia Uji Hak Akses');

    committeeTestMember($committee, $member, 'ketua');

    $member->refresh();

    expect($member->getRoleNames()->sort()->values()->all())
        ->toBe(['panitia_seleksi', 'penguji_ujian_tulis', 'verifikator_berkas'])
        ->and($member->hasPermission(Permission::UsersCreate))->toBeFalse()
        ->and($member->hasPermission(Permission::CommitteesManage))->toBeFalse();

    $this->actingAs($member)
        ->get(route('admin.committees.index'))
        ->assertForbidden();

    $this->actingAs($member)
        ->get(route('admin.users'))
        ->assertForbidden();
});

test('satu akun tidak dapat ditambahkan dua kali pada kepanitiaan yang sama', function () {
    $staff = makeUser('akademik');
    $committee = committeeTestCommittee(AcademicYear::active(), 'Panitia Uji Duplikat');
    committeeTestMember($committee, $staff);

    $this->actingAs(makeUser('admin'));

    Livewire::test(CommitteeIndex::class)
        ->set('academic_year', (string) AcademicYear::active()->id)
        ->call('selectCommittee', $committee->id)
        ->set('memberForm.user_id', (string) $staff->id)
        ->set('memberForm.position', 'anggota')
        ->call('addMember')
        ->assertHasErrors(['memberForm.user_id']);

    expect($committee->members()->where('user_id', $staff->id)->count())->toBe(1);
});

test('riwayat kepanitiaan pengguna menampilkan penugasan lintas tahun termasuk yang berakhir', function () {
    $staff = makeUser('akademik', ['name' => 'Panitia Riwayat']);
    $currentYear = AcademicYear::active();
    $previousYear = committeeTestYear('2023/2024', '2023-08-01', '2024-07-31');

    $currentCommittee = committeeTestCommittee($currentYear, 'Panitia Sekarang');
    $previousCommittee = committeeTestCommittee($previousYear, 'Panitia Dulu');

    committeeTestMember($currentCommittee, $staff, 'sekretaris');
    committeeTestMember($previousCommittee, $staff, 'anggota', [
        'status' => 'ended',
        'ended_at' => '2024-07-31',
    ]);

    $this->actingAs(makeUser('admin'));

    $component = Livewire::test(CommitteeIndex::class)
        ->call('openHistory')
        ->assertSet('showHistory', true)
        ->set('historyUserId', (string) $staff->id);

    $history = $component->viewData('historyMemberships');

    expect($history)->toHaveCount(2)
        ->and($history->pluck('position')->map(fn ($position) => $position->value)->all())
        ->toContain('sekretaris', 'anggota')
        ->and($history->first()->committee->name)->toBe('Panitia Sekarang');

    $component->assertSee('Panitia Sekarang')
        ->assertSee('Panitia Dulu')
        ->assertSee('Berakhir');
});

test('dokumen SK kepanitiaan dapat diunduh administrator dan ditolak untuk staf lain', function () {
    $staff = makeUser('akademik');
    $committee = committeeTestCommittee(AcademicYear::active(), 'Panitia SK', [
        'decree_number' => '002/SK/UNMARIS/2027',
        'decree_date' => '2027-02-01',
    ]);
    committeeTestMember($committee, $staff, 'ketua');

    $admin = makeUser('admin');
    $decree = app(CommitteeService::class)->issueDecree(
        $committee,
        CommitteeDecreeType::Initial,
        '002/SK/UNMARIS/2027',
        '2027-02-01',
        null,
        $admin,
    );

    $this->actingAs($admin)
        ->get(route('admin.committees.decree', $decree))
        ->assertOk()
        ->assertHeader('content-type', 'application/pdf');

    $this->actingAs(makeUser('akademik'))
        ->get(route('admin.committees.decree', $decree))
        ->assertForbidden();
});

test('kepanitiaan dengan anggota tidak dapat dihapus permanen pada level basis data', function () {
    $staff = makeUser('akademik');
    $committee = committeeTestCommittee(AcademicYear::active(), 'Panitia Terkunci');
    $member = committeeTestMember($committee, $staff);

    // The foreign key is restrictOnDelete, so even code outside the Livewire
    // guard cannot cascade-delete assignment history.
    expect(fn () => $committee->delete())->toThrow(QueryException::class);

    expect(Committee::query()->whereKey($committee->id)->exists())->toBeTrue()
        ->and(CommitteeMember::query()->whereKey($member->id)->exists())->toBeTrue();
});

test('kepanitiaan beranggota diarsipkan dan tidak dapat dihapus', function () {
    $staff = makeUser('akademik');
    $committee = committeeTestCommittee(AcademicYear::active(), 'Panitia Arsip');
    $member = committeeTestMember($committee, $staff, 'ketua');
    $newMember = makeUser('akademik');

    $this->actingAs(makeUser('admin'));

    $component = Livewire::test(CommitteeIndex::class)
        ->set('academic_year', (string) AcademicYear::active()->id)
        ->call('selectCommittee', $committee->id)
        ->call('archive', $committee->id)
        ->assertHasNoErrors();

    $committee->refresh();

    expect($committee->archived_at)->not->toBeNull()
        ->and($committee->is_active)->toBeFalse();

    // Archived committees are read-only and cannot be deleted.
    $component->call('delete', $committee->id)->assertHasErrors(['action']);
    $component->call('toggleActive', $committee->id)->assertHasErrors(['action']);
    $component->call('openDecree')->assertHasErrors(['action']);
    $component->call('updateMemberPosition', $member->id, 'sekretaris')->assertHasErrors(['action']);
    $component->call('endMember', $member->id)->assertHasErrors(['action']);
    $component->set('memberForm.user_id', (string) $newMember->id)
        ->set('memberForm.position', 'anggota')
        ->call('addMember')
        ->assertHasErrors(['action']);

    expect(Committee::query()->whereKey($committee->id)->exists())->toBeTrue()
        ->and($member->fresh())->not->toBeNull()
        ->and($committee->members()->where('user_id', $newMember->id)->exists())->toBeFalse();

    $component->call('unarchive', $committee->id);

    expect($committee->fresh()->archived_at)->toBeNull()
        ->and($committee->fresh()->is_active)->toBeFalse();
});

test('anggota yang berhenti dapat bergabung kembali tanpa kehilangan riwayat', function () {
    $staff = makeUser('akademik');
    $committee = committeeTestCommittee(AcademicYear::active(), 'Panitia Rejoin');
    $firstTerm = committeeTestMember($committee, $staff, 'ketua');

    $this->actingAs(makeUser('admin'));

    $component = Livewire::test(CommitteeIndex::class)
        ->set('academic_year', (string) AcademicYear::active()->id)
        ->call('selectCommittee', $committee->id)
        ->call('endMember', $firstTerm->id)
        ->assertHasNoErrors()
        ->set('memberForm.user_id', (string) $staff->id)
        ->set('memberForm.position', 'anggota')
        ->set('memberForm.joined_at', '2027-03-01')
        ->call('addMember')
        ->assertHasNoErrors();

    $terms = CommitteeMember::query()
        ->where('committee_id', $committee->id)
        ->where('user_id', $staff->id)
        ->orderBy('id')
        ->get();

    expect($terms)->toHaveCount(2)
        ->and($terms[0]->status->value)->toBe('ended')
        ->and($terms[0]->position->value)->toBe('ketua')
        ->and($terms[0]->ended_at)->not->toBeNull()
        ->and($terms[1]->status->value)->toBe('active')
        ->and($terms[1]->position->value)->toBe('anggota')
        ->and($terms[1]->active_user_id)->toBe($staff->id);

    // A second simultaneous active term is still rejected.
    $component->set('memberForm.user_id', (string) $staff->id)
        ->set('memberForm.position', 'bendahara')
        ->call('addMember')
        ->assertHasErrors(['memberForm.user_id']);

    expect($committee->members()->where('user_id', $staff->id)->count())->toBe(2);
});

test('SK hanya memuat anggota aktif dan snapshot tidak berubah setelah penyuntingan', function () {
    $active = makeUser('akademik', ['name' => 'Anggota Aktif']);
    $ended = makeUser('keuangan', ['name' => 'Anggota Berhenti']);
    $committee = committeeTestCommittee(AcademicYear::active(), 'Panitia Snapshot SK');
    committeeTestMember($committee, $active, 'ketua');
    committeeTestMember($committee, $ended, 'anggota', [
        'status' => 'ended',
        'ended_at' => '2027-01-01',
    ]);

    $admin = makeUser('admin');
    $this->actingAs($admin);

    $decree = app(CommitteeService::class)->issueDecree(
        $committee,
        CommitteeDecreeType::Initial,
        '003/SK/UNMARIS/2027',
        '2027-02-01',
        null,
        $admin,
    );

    $snapshot = $decree->fresh()->snapshot;

    expect($snapshot['members'])->toHaveCount(1)
        ->and($snapshot['members'][0]['name'])->toBe('Anggota Aktif')
        ->and($snapshot['members'][0]['position'])->toBe('ketua')
        ->and($snapshot['type'])->toBe('initial');

    // Later changes must not rewrite the issued document.
    $committee->members()->where('user_id', $active->id)->firstOrFail()
        ->forceFill(['position' => 'sekretaris'])
        ->save();
    committeeTestMember($committee, makeUser('akademik', ['name' => 'Anggota Baru']), 'anggota');

    $decree->refresh();

    expect($decree->snapshot)->toBe($snapshot)
        ->and($decree->snapshot['members'][0]['position'])->toBe('ketua');

    $html = view('pdf.committee-decree', ['snapshot' => $decree->snapshot])->render();

    expect($html)->toContain('Anggota Aktif')
        ->and($html)->toContain('SK Awal')
        ->and($html)->not->toContain('Anggota Berhenti')
        ->and($html)->not->toContain('Anggota Baru');
});

test('SK perubahan menampilkan anggota aktif terbaru tanpa mengubah SK awal', function () {
    $first = makeUser('akademik', ['name' => 'Anggota Pertama']);
    $second = makeUser('akademik', ['name' => 'Anggota Kedua']);
    $committee = committeeTestCommittee(AcademicYear::active(), 'Panitia SK Perubahan');
    committeeTestMember($committee, $first, 'ketua');

    $admin = makeUser('admin');
    $this->actingAs($admin);

    $initial = app(CommitteeService::class)->issueDecree(
        $committee,
        CommitteeDecreeType::Initial,
        '005/SK/UNMARIS/2027',
        '2027-02-01',
        null,
        $admin,
    );

    committeeTestMember($committee, $second, 'sekretaris');

    $change = app(CommitteeService::class)->issueDecree(
        $committee,
        CommitteeDecreeType::Change,
        '006/SK/UNMARIS/2027',
        '2027-03-01',
        'Penambahan sekretaris',
        $admin,
    );

    expect($change->snapshot['type'])->toBe('change')
        ->and($change->snapshot['members'])->toHaveCount(2)
        ->and($initial->fresh()->snapshot['members'])->toHaveCount(1)
        ->and($initial->fresh()->snapshot['members'][0]['name'])->toBe('Anggota Pertama');

    $this->get(route('admin.committees.decree', $change))
        ->assertOk()
        ->assertHeader('content-type', 'application/pdf');
});

test('manipulasi id tidak dapat mengakses atau mengubah kepanitiaan tahun lain', function () {
    $currentYear = AcademicYear::active();
    $previousYear = committeeTestYear('2022/2023', '2022-08-01', '2023-07-31');
    $oldCommittee = committeeTestCommittee($previousYear, 'Panitia Lama');
    $currentCommittee = committeeTestCommittee($currentYear, 'Panitia Sekarang');
    $foreignMember = committeeTestMember($oldCommittee, makeUser('akademik'));

    $this->actingAs(makeUser('admin'));

    Livewire::test(CommitteeIndex::class)
        ->set('academic_year', (string) $currentYear->id)
        ->call('selectCommittee', $oldCommittee->id)
        ->assertStatus(404);

    Livewire::test(CommitteeIndex::class)
        ->set('academic_year', (string) $currentYear->id)
        ->call('edit', $oldCommittee->id)
        ->assertStatus(404);

    Livewire::test(CommitteeIndex::class)
        ->set('academic_year', (string) $currentYear->id)
        ->set('editingId', $oldCommittee->id)
        ->set('form.name', 'Nama Diubah')
        ->call('save')
        ->assertStatus(404);

    Livewire::test(CommitteeIndex::class)
        ->set('academic_year', (string) $currentYear->id)
        ->call('selectCommittee', $currentCommittee->id)
        ->call('endMember', $foreignMember->id)
        ->assertStatus(404);

    expect($oldCommittee->fresh()->name)->toBe('Panitia Lama')
        ->and($foreignMember->fresh()->status->value)->toBe('active');
});

test('admin dapat menandai anggota aktif sebagai kontak publik dan menolak anggota berakhir', function () {
    $active = makeUser('akademik', ['name' => 'Kontak Aktif', 'nomor_hp' => '081234567890']);
    $ended = makeUser('akademik', ['name' => 'Kontak Berakhir', 'nomor_hp' => '081298765432']);

    $committee = committeeTestCommittee(AcademicYear::active(), 'Panitia Kontak Publik');
    $activeMember = committeeTestMember($committee, $active, 'ketua');
    $endedMember = committeeTestMember($committee, $ended, 'anggota', [
        'status' => 'ended',
        'ended_at' => '2027-01-01',
    ]);

    $this->actingAs(makeUser('admin'));

    Livewire::test(CommitteeIndex::class)
        ->set('academic_year', (string) AcademicYear::active()->id)
        ->call('selectCommittee', $committee->id)
        ->call('togglePublicContact', $activeMember->id)
        ->assertHasNoErrors();

    expect($activeMember->fresh()->is_public_contact)->toBeTrue();

    Livewire::test(CommitteeIndex::class)
        ->set('academic_year', (string) AcademicYear::active()->id)
        ->call('selectCommittee', $committee->id)
        ->call('togglePublicContact', $endedMember->id)
        ->assertHasErrors(['action']);

    expect($endedMember->fresh()->is_public_contact)->toBeFalse();

    $this->assertDatabaseHas('activity_logs', [
        'action' => 'committees.public_contact_toggled',
    ]);
});

test('draft kosong tanpa SK boleh dihapus permanen', function () {
    $committee = committeeTestCommittee(AcademicYear::active(), 'Draft Kosong', [
        'is_active' => false,
    ]);

    $this->actingAs(makeUser('admin'));

    Livewire::test(CommitteeIndex::class)
        ->set('academic_year', (string) AcademicYear::active()->id)
        ->call('delete', $committee->id)
        ->assertHasNoErrors();

    expect(Committee::query()->whereKey($committee->id)->exists())->toBeFalse();
});
