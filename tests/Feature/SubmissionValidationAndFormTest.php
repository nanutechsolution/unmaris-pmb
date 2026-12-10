<?php

use App\Enums\ApplicationStatus;
use App\Livewire\Camaba\Documents;
use App\Livewire\Camaba\Wizard;
use App\Models\ApplicantEducation;
use App\Models\ApplicantFamily;
use App\Models\ApplicantProfile;
use App\Models\ApplicationDocumentVersion;
use App\Models\WilayahDistrict;
use App\Models\WilayahProvince;
use App\Models\WilayahRegency;
use App\Models\WilayahVillage;
use App\Services\ApplicationService;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;

beforeEach(function () {
    $this->withoutVite();
    seedPmb();
});

function submitButtonTag(string $html): string
{
    expect(preg_match('/<button[^>]*wire:click="submit"[^>]*>/', $html, $m))->toBe(1);

    return $m[0];
}

function buttonIsDisabled(string $html): bool
{
    return (bool) preg_match('/\sdisabled(?=[\s>])/', submitButtonTag($html));
}

test('submission blockers name every unmet requirement group', function () {
    $service = app(ApplicationService::class);

    // Everything missing: profile, education, family, choices, documents.
    $camaba = makeCamaba();
    $application = $service->startDraftFor($camaba);
    $blockers = implode("\n", $application->submissionBlockers());

    expect($application->isReadyForSubmission())->toBeFalse()
        ->and($blockers)->toContain('Data pribadi belum lengkap: NIK')
        ->and($blockers)->toContain('Jenis kelamin')
        ->and($blockers)->toContain('Alamat sesuai KTP')
        ->and($blockers)->toContain('Data pendidikan belum lengkap: Nama sekolah')
        ->and($blockers)->toContain('Data keluarga belum lengkap: Nama ayah')
        ->and($blockers)->toContain('Jalur penerimaan belum dipilih.')
        ->and($blockers)->toContain('Pilihan program studi pertama belum dipilih.')
        ->and($blockers)->toContain('Dokumen wajib belum diunggah:')
        ->and($blockers)->toContain('Pas Foto')
        ->and($blockers)->toContain('Ijazah SMP')
        ->and($blockers)->toContain('Akta Kelahiran')
        ->and($blockers)->not->toContain('Transkrip / Nilai Rapor');

    // Complete the form data; only the documents remain missing.
    completeApplicantData($application);
    $blockers = implode("\n", $application->fresh()->submissionBlockers());
    expect($blockers)->not->toContain('Data pribadi belum lengkap')
        ->and($blockers)->toContain('Dokumen wajib belum diunggah:');

    // Missing-required check is by requirement name, not just a count.
    $application = $application->fresh();
    attachRequiredDocuments($application);
    expect($application->fresh()->submissionBlockers())->toBe([])
        ->and($application->fresh()->isReadyForSubmission())->toBeTrue();
});

test('submission blockers narrow down to the specific missing fields', function () {
    $service = app(ApplicationService::class);
    $camaba = makeCamaba();
    $application = $service->startDraftFor($camaba);
    completeApplicantData($application);
    attachRequiredDocuments($application);

    ApplicantProfile::query()->where('user_id', $camaba->id)->update(['nik' => null, 'address' => '']);
    ApplicantEducation::query()->where('user_id', $camaba->id)->update(['school_name' => '']);
    ApplicantFamily::query()->where('user_id', $camaba->id)->update(['father_name' => '']);

    $blockers = implode("\n", $application->fresh()->submissionBlockers());

    expect($blockers)->toContain('Data pribadi belum lengkap: NIK, Alamat sesuai KTP')
        ->and($blockers)->toContain('Data pendidikan belum lengkap: Nama sekolah')
        ->and($blockers)->toContain('Data keluarga belum lengkap: Nama ayah')
        ->and($application->fresh()->isReadyForSubmission())->toBeFalse();
});

test('documents page disables submit with visible reasons until everything is complete', function () {
    $service = app(ApplicationService::class);
    $camaba = makeCamaba();
    $application = $service->startDraftFor($camaba);
    completeApplicantData($application);
    attachRequiredDocuments($application);

    ApplicantProfile::query()->where('user_id', $camaba->id)->update(['nik' => null]);

    $this->actingAs($camaba);
    $response = $this->get(route('camaba.dokumen'))->assertOk();
    $html = $response->getContent();

    expect(buttonIsDisabled($html))->toBeTrue()
        ->and($html)->toContain('Yang masih perlu dilengkapi:')
        ->and($html)->toContain('Data pribadi belum lengkap: NIK');

    // Complete the profile again: the same draft documents now enable it.
    ApplicantProfile::query()->where('user_id', $camaba->id)
        ->update(['nik' => '1000000000000000']);

    $html = $this->get(route('camaba.dokumen'))->assertOk()->getContent();

    expect(buttonIsDisabled($html))->toBeFalse();
});

test('all draft uploads enable submit and submitting creates each version once', function () {
    Storage::fake('local');
    $service = app(ApplicationService::class);
    $camaba = makeCamaba();
    $application = $service->startDraftFor($camaba);
    completeApplicantData($application);
    $this->actingAs($camaba);

    $component = Livewire::test(Documents::class);
    foreach ($application->fresh()->requiredDocumentRequirements() as $requirement) {
        $ext = $requirement->extensions()[0] ?? 'pdf';
        $mime = $ext === 'pdf' ? 'application/pdf' : 'image/jpeg';
        $component->set('uploads.'.$requirement->id, UploadedFile::fake()->create($requirement->code.'.'.$ext, 100, $mime))
            ->assertHasNoErrors();
    }

    $fresh = $application->fresh();
    expect($fresh->requiredDocumentsComplete())->toBeTrue()
        ->and($fresh->documents()->where('status', 'draft')->count())->toBe($fresh->requiredDocumentRequirements()->count())
        ->and(buttonIsDisabled($component->html()))->toBeFalse();

    $component->call('submit')->assertHasNoErrors();

    $submitted = $application->fresh();
    $requiredCount = $submitted->requiredDocumentRequirements()->count();

    expect($submitted->status)->toBe(ApplicationStatus::Submitted)
        ->and($submitted->documents()->count())->toBe($requiredCount)
        ->and(ApplicationDocumentVersion::query()->where('application_id', $submitted->id)->count())->toBe($requiredCount)
        ->and(ApplicationDocumentVersion::query()->where('application_id', $submitted->id)->whereNull('submitted_at')->count())->toBe(0);
});

test('personal form uses KTP address label with hint and Indonesian validation messages', function () {
    $camaba = makeCamaba();
    $this->actingAs($camaba);

    $component = Livewire::test(Wizard::class);

    $component
        ->assertSee('Alamat Sesuai KTP')
        ->assertSee('Masukkan alamat lengkap sesuai KTP atau Kartu Keluarga, termasuk nama jalan, RT/RW, nomor rumah, dusun, atau keterangan alamat lainnya.')
        ->assertDontSee('Alamat Lengkap');

    $component
        ->set('nik', '')
        ->set('gender', '')
        ->set('birth_place', '')
        ->set('religion', '')
        ->set('address', '')
        ->set('phone', '')
        ->call('saveProfile');

    $errors = $component->errors()->toArray();

    expect($errors['nik'] ?? [])->toBe(['NIK wajib diisi.'])
        ->and($errors['gender'] ?? [])->toBe(['Jenis kelamin wajib dipilih.'])
        ->and($errors['birth_place'] ?? [])->toBe(['Tempat lahir wajib diisi.'])
        ->and($errors['religion'] ?? [])->toBe(['Agama wajib dipilih.'])
        ->and($errors['address'] ?? [])->toBe(['Alamat sesuai KTP wajib diisi.'])
        ->and($errors['phone'] ?? [])->toBe(['Nomor HP/WhatsApp wajib diisi.']);

    $component
        ->assertSee('Tempat lahir wajib diisi.')
        ->assertSee('Jenis kelamin wajib dipilih.')
        ->assertDontSee('birth place wajib diisi');
});

test('region dropdowns cascade and clear children when a parent changes', function () {
    WilayahProvince::create(['code' => '53', 'name' => 'Nusa Tenggara Timur']);
    WilayahProvince::create(['code' => '54', 'name' => 'Bali']);
    WilayahRegency::create(['province_code' => '53', 'code' => '53.18', 'name' => 'Kabupaten Sumba Barat Daya']);
    WilayahRegency::create(['province_code' => '54', 'code' => '54.71', 'name' => 'Kota Denpasar']);
    WilayahDistrict::create(['regency_code' => '53.18', 'code' => '53.18.09', 'name' => 'Kota Tambolaka']);
    WilayahVillage::create(['district_code' => '53.18.09', 'code' => '53.18.09.1003', 'name' => 'Tambolaka', 'postal_code' => '87254']);

    $camaba = makeCamaba();
    $this->actingAs($camaba);

    $component = Livewire::test(Wizard::class)
        ->assertSee('Pilih provinsi terlebih dahulu')
        ->assertSet('regencies', [])
        ->assertSet('districts', [])
        ->assertSet('villages', [])
        ->set('province', 'Nusa Tenggara Timur')
        ->assertCount('regencies', 1)
        ->assertSet('district', '')
        ->assertSet('village', '')
        ->set('regency', 'Kabupaten Sumba Barat Daya')
        ->assertCount('districts', 1)
        ->set('district', 'Kota Tambolaka')
        ->assertCount('villages', 1)
        ->set('province', 'Bali')
        ->assertSet('regency', '')
        ->assertSet('district', '')
        ->assertSet('village', '')
        ->assertCount('regencies', 1);
});
