<?php

use App\Enums\UserType;
use App\Models\ApplicantEducation;
use App\Models\ApplicantFamily;
use App\Models\AdmissionPath;
use App\Models\AdmissionWave;
use App\Models\ApplicantProfile;
use App\Models\Application;
use App\Models\ApplicationDocument;
use App\Models\DocumentRequirement;
use App\Models\Payment;
use App\Models\Role as RoleModel;
use App\Models\StudyProgram;
use App\Models\User;
use App\Models\UserDataScope;
use App\Services\ApplicationService;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;

/*
|--------------------------------------------------------------------------
| Test Case
|--------------------------------------------------------------------------
*/

pest()->extend(Tests\TestCase::class)
    ->use(RefreshDatabase::class)
    ->in('Feature');

/*
|--------------------------------------------------------------------------
| Helpers
|--------------------------------------------------------------------------
*/

function seedPmb(): void
{
    app(DatabaseSeeder::class)->run();
}

function makeUser(string $preset = 'camaba', array $attributes = []): User
{
    $user = User::factory()->create($attributes);

    $presets = [
        'admin' => [
            'user_type' => UserType::Internal,
            'roles' => ['super_admin'],
        ],
        'akademik' => [
            'user_type' => UserType::Internal,
            'roles' => ['verifikator_berkas', 'panitia_seleksi', 'penguji_ujian_tulis'],
        ],
        'keuangan' => [
            'user_type' => UserType::Internal,
            'roles' => ['verifikator_keuangan'],
        ],
        'external' => [
            'user_type' => UserType::External,
            'roles' => ['auditor'],
        ],
        'camaba' => [
            'user_type' => UserType::Camaba,
            'roles' => [],
        ],
    ];

    $config = $presets[$preset] ?? $presets['camaba'];

    $user->forceFill([
        'user_type' => $config['user_type'],
        'is_active' => $attributes['is_active'] ?? true,
    ])->save();

    $roles = $config['roles'];

    if ($roles !== [] && RoleModel::query()->whereIn('name', $roles)->exists()) {
        $user->syncRoles($roles);

        // Test staff keep the historic global visibility unless a test
        // explicitly removes this row and installs a narrower scope.
        $user->dataScopes()->updateOrCreate(
            ['scope_type' => UserDataScope::TYPE_ALL, 'scope_id' => null],
            ['granted_by' => $user->id],
        );
    }

    return $user->fresh();
}

function makeCamaba(array $attributes = []): User
{
    return makeUser('camaba', $attributes);
}

/**
 * Complete the applicant's personal, education, and family data.
 */
function completeApplicantData(Application $application, int $offset = 0): void
{
    $user = $application->user;

    // Extract day, month, year from original birth_date
    $originalBirthDate = '2005-05-20';
    $birthDay = substr($originalBirthDate, 8, 2); // 20
    $birthMonth = substr($originalBirthDate, 5, 2); // 05
    $birthYear = substr($originalBirthDate, 0, 4); // 2005

    // Combine birth day/month/year into Y-m-d format for database storage
    $birthDate = $birthYear . '-' . $birthMonth . '-' . $birthDay;

    ApplicantProfile::updateOrCreate(
        ['user_id' => $user->id],
        [
            'nik' => str_pad((string) (1000000000000000 + $offset), 16, '0', STR_PAD_LEFT),
            'nisn' => str_pad((string) (1000000000 + $offset), 10, '0', STR_PAD_LEFT),
            'birth_place' => 'Tambolaka',
            'birth_date' => $birthDate,
            'birth_day' => $birthDay,
            'birth_month' => $birthMonth,
            'birth_year' => $birthYear,
            'gender' => 'L',
            'religion' => 'Katolik',
            'phone' => '081234567890',
            'address' => 'Jl. Karya Kasih No. 5, Tambolaka',
            'village' => 'Tambolaka',
            'district' => 'Kota Tambolaka',
            'regency' => 'Sumba Barat Daya',
            'province' => 'Nusa Tenggara Timur',
            'postal_code' => '87254',
        ],
    );

    ApplicantEducation::updateOrCreate(
        ['user_id' => $user->id],
        [
            'school_name' => 'SMA Negeri 1 Tambolaka',
            'school_type' => 'SMA',
            'graduation_year' => 2024,
            'school_address' => 'Jl. Pendidikan, Tambolaka',
        ],
    );

    ApplicantFamily::updateOrCreate(
        ['user_id' => $user->id],
        [
            'father_name' => 'Bapak Contoh',
            'father_status' => 'alive',
            'father_education' => 'SMA',
            'father_occupation' => 'Petani',
            'mother_name' => 'Ibu Contoh',
            'mother_status' => 'alive',
            'mother_education' => 'SMA',
            'mother_occupation' => 'Ibu Rumah Tangga',
        ],
    );

    $user->forceFill(['nomor_hp' => '081234567890'])->save();

    // Submit-ready data includes an explicit choice, exactly as an applicant
    // saves it in wizard step 4. Drafts no longer carry a default path,
    // wave, or program, so tests must choose them deliberately.
    if ($application->isEditable()) {
        $path = AdmissionPath::active()->first();
        $program = StudyProgram::active()->orderBy('sort_order')->first();

        if ($path && $program) {
            $wave = AdmissionWave::query()
                ->where('admission_period_id', $application->admission_period_id)
                ->where('is_active', true)
                ->orderBy('sort_order')
                ->first();

            app(ApplicationService::class)->saveChoices($application->fresh(), [
                'admission_path_id' => $path->id,
                'admission_wave_id' => $wave?->id,
                'study_program_choice_1_id' => $program->id,
                'study_program_choice_2_id' => null,
            ]);
        }

        // Submission now requires a verified payment (stage 3), so the
        // helper leaves a verified invoice behind, as an officer would.
        $payment = app(ApplicationService::class)->ensureInvoice($application->fresh());
        if ($payment->status !== \App\Enums\PaymentStatus::Verified) {
            $payment->forceFill([
                'proof_path' => 'pmb/payments/'.$application->id.'/bukti.pdf',
                'paid_at' => now()->toDateString(),
                'status' => \App\Enums\PaymentStatus::Verified,
                'verified_at' => now(),
            ])->save();
        }
    }

    $application->refresh();
}

/**
 * Create uploaded document records for every active required requirement.
 *
 * @return array<int, ApplicationDocument>
 */
function attachRequiredDocuments(Application $application, string $status = 'pending'): array
{
    $documents = [];

    foreach ($application->requiredDocumentRequirements() as $requirement) {
        $documents[] = ApplicationDocument::updateOrCreate(
            [
                'application_id' => $application->id,
                'document_requirement_id' => $requirement->id,
            ],
            [
                'file_path' => 'pmb/documents/'.$application->id.'/'.$requirement->code.'.pdf',
                'original_name' => $requirement->code.'.pdf',
                'mime_type' => 'application/pdf',
                'size_kb' => 128,
                'status' => $status,
                'uploaded_at' => now(),
            ],
        );
    }

    return $documents;
}

function markAllRequiredDocumentsApproved(Application $application, User $actor): void
{
    foreach ($application->requiredDocumentRequirements() as $requirement) {
        $document = ApplicationDocument::updateOrCreate(
            [
                'application_id' => $application->id,
                'document_requirement_id' => $requirement->id,
            ],
            [
                'file_path' => 'pmb/documents/'.$application->id.'/'.$requirement->code.'.pdf',
                'original_name' => $requirement->code.'.pdf',
                'mime_type' => 'application/pdf',
                'size_kb' => 128,
                'status' => 'approved',
                'uploaded_at' => now(),
                'verified_at' => now(),
                'verified_by' => $actor->id,
            ],
        );
    }
}

/**
 * Build a submitted application with complete data, paid invoice, and
 * pending payment proof.
 */
function makeSubmittedApplication(User $camaba, User $admin): Application
{
    $application = app(ApplicationService::class)->draftFor($camaba);
    completeApplicantData($application);
    attachRequiredDocuments($application, 'approved');
    $application = app(ApplicationService::class)->submit($application);

    $application->payment->forceFill([
        'proof_path' => 'pmb/payments/'.$application->id.'/bukti.pdf',
        'paid_at' => now()->toDateString(),
        'status' => 'pending',
    ])->save();

    return $application->fresh();
}

function makeDocumentRequirement(array $attributes = []): DocumentRequirement
{
    return DocumentRequirement::create(array_merge([
        'code' => 'lainnya-'.uniqid(),
        'name' => 'Dokumen Lain '.uniqid(),
        'is_required' => false,
        'allowed_extensions' => 'pdf',
        'max_size_kb' => 5120,
        'sort_order' => 99,
        'is_active' => true,
    ], $attributes));
}

function makePaymentFor(Application $application, array $attributes = []): Payment
{
    return Payment::updateOrCreate(
        ['application_id' => $application->id],
        array_merge([
            'invoice_number' => 'INV-TEST-'.uniqid(),
            'amount' => 200000,
            'status' => 'unpaid',
        ], $attributes),
    );
}
