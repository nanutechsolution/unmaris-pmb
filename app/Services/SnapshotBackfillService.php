<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;

/**
 * Backfills the per-application snapshot tables and the payment/document
 * version history from the legacy rows that existed before the versioning
 * migration.
 *
 * The backfill is intentionally idempotent: it only creates a snapshot when
 * the application does not already have one, and it only creates a version
 * when the source row has not been versioned yet. Running it multiple times
 * (migration + manual command) never duplicates rows.
 *
 * Because the legacy schema stored applicant data once per user, the backfill
 * can only capture the data that exists at migration time. It cannot restore
 * historical values that were never persisted.
 */
class SnapshotBackfillService
{
    public function run(): void
    {
        $this->backfillSnapshots();
        $this->backfillPayments();
        $this->backfillDocuments();
    }

    public function backfillSnapshots(): void
    {
        DB::table('applications')
            ->orderBy('id')
            ->chunkById(100, function ($applications): void {
                foreach ($applications as $application) {
                    if (DB::table('application_profiles')->where('application_id', $application->id)->exists()) {
                        continue;
                    }

                    $user = DB::table('users')->where('id', $application->user_id)->first();
                    $profile = DB::table('applicant_profiles')->where('user_id', $application->user_id)->first();
                    $education = DB::table('applicant_educations')->where('user_id', $application->user_id)->first();
                    $family = DB::table('applicant_families')->where('user_id', $application->user_id)->first();

                    DB::table('application_profiles')->insertOrIgnore([
                        'application_id' => $application->id,
                        'full_name' => $user->name ?? null,
                        'email' => $user->email ?? null,
                        'nik' => $profile->nik ?? null,
                        'nisn' => $profile->nisn ?? null,
                        'birth_place' => $profile->birth_place ?? null,
                        'birth_date' => $profile->birth_date ?? null,
                        'gender' => $profile->gender ?? null,
                        'religion' => $profile->religion ?? null,
                        'phone' => $profile->phone ?? null,
                        'address' => $profile->address ?? null,
                        'village' => $profile->village ?? null,
                        'district' => $profile->district ?? null,
                        'regency' => $profile->regency ?? null,
                        'province' => $profile->province ?? null,
                        'postal_code' => $profile->postal_code ?? null,
                        'photo_path' => $profile->photo_path ?? null,
                        'created_at' => now(),
                        'updated_at' => now(),
                    ]);

                    if ($education) {
                        DB::table('application_educations')->insertOrIgnore([
                            'application_id' => $application->id,
                            'school_name' => $education->school_name,
                            'school_type' => $education->school_type,
                            'graduation_year' => $education->graduation_year,
                            'school_address' => $education->school_address,
                            'created_at' => now(),
                            'updated_at' => now(),
                        ]);
                    }

                    if ($family) {
                        DB::table('application_families')->insertOrIgnore([
                            'application_id' => $application->id,
                            'father_name' => $family->father_name,
                            'father_nik' => $family->father_nik,
                            'father_status' => $family->father_status,
                            'father_education' => $family->father_education,
                            'father_occupation' => $family->father_occupation,
                            'mother_name' => $family->mother_name,
                            'mother_nik' => $family->mother_nik,
                            'mother_status' => $family->mother_status,
                            'mother_education' => $family->mother_education,
                            'mother_occupation' => $family->mother_occupation,
                            'guardian_name' => $family->guardian_name,
                            'guardian_relation' => $family->guardian_relation,
                            'guardian_phone' => $family->guardian_phone,
                            'guardian_occupation' => $family->guardian_occupation,
                            'created_at' => now(),
                            'updated_at' => now(),
                        ]);
                    }
                }
            });
    }

    public function backfillPayments(): void
    {
        DB::table('payments')
            ->orderBy('id')
            ->chunkById(100, function ($payments): void {
                foreach ($payments as $payment) {
                    $latest = DB::table('payment_submissions')
                        ->where('payment_id', $payment->id)
                        ->orderByDesc('version_number')
                        ->first();

                    if ($latest) {
                        DB::table('payments')->where('id', $payment->id)->update([
                            'active_submission_id' => $latest->id,
                        ]);

                        continue;
                    }

                    if (! $payment->proof_path
                        && $payment->status === 'unpaid'
                        && ! $payment->rejection_reason) {
                        continue;
                    }

                    $submissionId = DB::table('payment_submissions')->insertGetId([
                        'application_id' => $payment->application_id,
                        'payment_id' => $payment->id,
                        'version_number' => 1,
                        'amount' => $payment->amount,
                        'payment_method_id' => $payment->payment_method_id,
                        'paid_at' => $payment->paid_at,
                        'proof_path' => $payment->proof_path,
                        'submitted_at' => $payment->paid_at
                            ? $payment->paid_at.' 00:00:00'
                            : ($payment->created_at ?? now()),
                        'status' => $payment->status,
                        'rejection_reason' => $payment->rejection_reason,
                        'verified_at' => $payment->verified_at,
                        'verified_by' => $payment->verified_by,
                        'notes' => null,
                        'created_at' => $payment->created_at ?? now(),
                        'updated_at' => $payment->updated_at ?? now(),
                    ]);

                    DB::table('payments')->where('id', $payment->id)->update([
                        'active_submission_id' => $submissionId,
                    ]);
                }
            });
    }

    public function backfillDocuments(): void
    {
        DB::table('application_documents')
            ->whereNotNull('file_path')
            ->orderBy('id')
            ->chunkById(100, function ($documents): void {
                foreach ($documents as $document) {
                    // Draft applications do not have official versions yet.
                    $applicationStatus = DB::table('applications')
                        ->where('id', $document->application_id)
                        ->value('status');

                    if ($applicationStatus === 'draft') {
                        continue;
                    }

                    $latest = DB::table('application_document_versions')
                        ->where('application_id', $document->application_id)
                        ->where('document_requirement_id', $document->document_requirement_id)
                        ->orderByDesc('version_number')
                        ->first();

                    if ($latest) {
                        DB::table('application_documents')->where('id', $document->id)->update([
                            'active_version_id' => $latest->id,
                        ]);

                        continue;
                    }

                    $versionId = DB::table('application_document_versions')->insertGetId([
                        'application_id' => $document->application_id,
                        'document_requirement_id' => $document->document_requirement_id,
                        'version_number' => 1,
                        'file_path' => $document->file_path,
                        'original_name' => $document->original_name,
                        'mime_type' => $document->mime_type,
                        'size_kb' => $document->size_kb,
                        'uploaded_at' => $document->uploaded_at ?? $document->created_at ?? now(),
                        'uploaded_by' => null,
                        'status' => $document->status,
                        'rejection_reason' => $document->status === 'rejected' ? $document->notes : null,
                        'verified_at' => $document->verified_at,
                        'verified_by' => $document->verified_by,
                        'notes' => $document->notes,
                        'created_at' => $document->created_at ?? now(),
                        'updated_at' => $document->updated_at ?? now(),
                    ]);

                    DB::table('application_documents')->where('id', $document->id)->update([
                        'active_version_id' => $versionId,
                    ]);
                }
            });
    }
}
