<?php

use App\Enums\CommitteePosition;
use App\Models\AcademicYear;
use App\Models\AdmissionPeriod;
use App\Models\Announcement;
use App\Models\Committee;
use App\Models\CommitteeMember;
use Database\Seeders\CommitteeContactSeeder;

beforeEach(function () {
    $this->withoutVite();
});

test('public home shows the active wave and the announcements page renders', function () {
    seedPmb();

    $this->get(route('home'))
        ->assertOk()
        ->assertSee('Gelombang 1');

    $this->get(route('public.announcements'))
        ->assertOk()
        ->assertSee('Pengumuman');
});

test('public announcements only expose published entries', function () {
    seedPmb();

    $published = Announcement::create([
        'title' => 'Pengumuman Resmi',
        'slug' => 'pengumuman-resmi',
        'body' => "Baris pertama.\nBaris kedua.",
        'is_published' => true,
        'published_at' => now()->subHour(),
    ]);

    $draft = Announcement::create([
        'title' => 'Draft Internal',
        'slug' => 'draft-internal',
        'body' => 'Belum boleh tampil.',
        'is_published' => false,
        'published_at' => now(),
    ]);

    $future = Announcement::create([
        'title' => 'Terjadwal Besok',
        'slug' => 'terjadwal-besok',
        'body' => 'Belum waktunya.',
        'is_published' => true,
        'published_at' => now()->addDay(),
    ]);

    $this->get(route('public.announcements'))
        ->assertOk()
        ->assertSee($published->title)
        ->assertDontSee($draft->title)
        ->assertDontSee($future->title);

    $this->get(route('public.announcement', $published->slug))
        ->assertOk()
        ->assertSee($published->title)
        ->assertSee('Baris pertama.');

    $this->get(route('public.announcement', $draft->slug))->assertNotFound();
    $this->get(route('public.announcement', $future->slug))->assertNotFound();
});

test('public period follows the active academic year', function () {
    seedPmb();

    $oldYear = AcademicYear::active();

    $newYear = AcademicYear::create([
        'name' => '2030/2031',
        'starts_on' => '2030-08-01',
        'ends_on' => '2031-07-31',
        'is_active' => true,
    ]);

    $oldYear?->forceFill(['is_active' => false])->save();

    AdmissionPeriod::query()->update(['is_active' => false]);

    $newPeriod = AdmissionPeriod::create([
        'academic_year_id' => $newYear->id,
        'name' => 'Penerimaan Mahasiswa Baru 2030/2031',
        'slug' => 'pmb-2030-2031',
        'registration_start' => now()->subDay()->toDateString(),
        'registration_end' => now()->addMonth()->toDateString(),
        'announcement_date' => now()->addMonths(2)->toDateString(),
        'is_active' => true,
    ]);

    expect(AdmissionPeriod::current()?->id)->toBe($newPeriod->id);

    $this->get(route('home'))
        ->assertOk()
        ->assertSee('Penerimaan Mahasiswa Baru 2030/2031')
        ->assertSee('2030/2031');

    $this->get(route('public.schedule'))
        ->assertOk()
        ->assertSee('Penerimaan Mahasiswa Baru 2030/2031');
});

test('seeded committee contacts appear on the public contact page', function () {
    seedPmb();
    $this->seed(CommitteeContactSeeder::class);

    $this->get(route('public.contact'))
        ->assertOk()
        ->assertSee('Robby Bulu Manu')
        ->assertSee('Sius Bora')
        ->assertSee('Paulus Mikku Ate')
        ->assertSee('Maria Sulistiawati Bili Kali')
        ->assertDontSee('Pak Yolen')
        ->assertSee('wa.me/6281236273625', false);
});

test('public contact page only shows active committee members flagged for public contact', function () {
    seedPmb();

    $year = AcademicYear::active();
    expect($year)->not->toBeNull();

    $committee = Committee::create([
        'academic_year_id' => $year->id,
        'name' => 'Panitia PMB',
        'is_active' => true,
    ]);

    $shown = makeUser('akademik', ['name' => 'Ketua Panitia', 'nomor_hp' => '081234567890']);
    $hidden = makeUser('akademik', ['name' => 'Anggota Tersembunyi', 'nomor_hp' => '081298765432']);
    $ended = makeUser('akademik', ['name' => 'Anggota Berakhir', 'nomor_hp' => '081211112222']);

    CommitteeMember::create([
        'committee_id' => $committee->id,
        'user_id' => $shown->id,
        'position' => CommitteePosition::Ketua->value,
        'status' => 'active',
        'is_public_contact' => true,
    ]);

    CommitteeMember::create([
        'committee_id' => $committee->id,
        'user_id' => $hidden->id,
        'position' => CommitteePosition::Anggota->value,
        'status' => 'active',
        'is_public_contact' => false,
    ]);

    CommitteeMember::create([
        'committee_id' => $committee->id,
        'user_id' => $ended->id,
        'position' => CommitteePosition::Anggota->value,
        'status' => 'ended',
        'is_public_contact' => true,
    ]);

    $this->get(route('public.contact'))
        ->assertOk()
        ->assertSee('Ketua Panitia')
        ->assertSee('Ketua')
        ->assertSee('081234567890')
        ->assertSee('wa.me/6281234567890', false)
        ->assertDontSee('Anggota Tersembunyi')
        ->assertDontSee('Anggota Berakhir');
});

test('public contact page ignores inactive committees and other academic years', function () {
    seedPmb();

    $activeYear = AcademicYear::active();

    $inactiveCommittee = Committee::create([
        'academic_year_id' => $activeYear->id,
        'name' => 'Panitia Nonaktif',
        'is_active' => false,
    ]);

    $inactiveUser = makeUser('akademik', ['name' => 'Panitia Nonaktif', 'nomor_hp' => '081200000001']);

    CommitteeMember::create([
        'committee_id' => $inactiveCommittee->id,
        'user_id' => $inactiveUser->id,
        'position' => CommitteePosition::Anggota->value,
        'status' => 'active',
        'is_public_contact' => true,
    ]);

    $otherYear = AcademicYear::create([
        'name' => '2020/2021',
        'starts_on' => '2020-08-01',
        'ends_on' => '2021-07-31',
        'is_active' => false,
    ]);

    $otherCommittee = Committee::create([
        'academic_year_id' => $otherYear->id,
        'name' => 'Panitia Tahun Lain',
        'is_active' => true,
    ]);

    $otherUser = makeUser('akademik', ['name' => 'Panitia Tahun Lain', 'nomor_hp' => '081200000002']);

    CommitteeMember::create([
        'committee_id' => $otherCommittee->id,
        'user_id' => $otherUser->id,
        'position' => CommitteePosition::Anggota->value,
        'status' => 'active',
        'is_public_contact' => true,
    ]);

    $this->get(route('public.contact'))
        ->assertOk()
        ->assertDontSee('Panitia Nonaktif')
        ->assertDontSee('Panitia Tahun Lain');
});
