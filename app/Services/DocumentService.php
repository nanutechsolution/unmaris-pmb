<?php

namespace App\Services;

use App\Enums\ApplicationStatus;
use App\Enums\AssignmentTaskType;
use App\Enums\DocumentStatus;
use App\Enums\Permission;
use App\Enums\StatusStage;
use App\Models\Application;
use App\Models\ApplicationDocument;
use App\Models\ApplicationDocumentVersion;
use App\Models\DocumentRequirement;
use App\Models\User;
use Carbon\CarbonInterface;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use RuntimeException;
use Throwable;

class DocumentService
{
    public function __construct(private readonly WorkflowService $workflow) {}

    /**
     * Store a document upload.
     *
     * While the application is still a draft the upload replaces the current
     * draft file and never creates a verification version. During a revision
     * (after the application has been submitted) the upload is kept as a draft
     * revision until the applicant finalizes the submission again.
     */
    public function upload(Application $application, DocumentRequirement $requirement, UploadedFile $file): ApplicationDocument
    {
        $application = $application->fresh();

        if (! $application || ! $application->isEditable()) {
            throw new RuntimeException('Pendaftaran sudah dikirim. Dokumen tidak dapat diubah.');
        }

        $extension = strtolower($file->getClientOriginalExtension() ?: $file->extension());
        if (! $requirement->acceptsExtension($extension)) {
            throw new RuntimeException("Format file {$requirement->name} harus salah satu dari: {$requirement->allowed_extensions}.");
        }

        $sizeKb = (int) ceil($file->getSize() / 1024);
        if ($sizeKb > $requirement->max_size_kb) {
            throw new RuntimeException("Ukuran file {$requirement->name} maksimal {$requirement->max_size_kb} KB.");
        }

        $isDraftStage = $application->status === ApplicationStatus::Draft;
        $path = $file->storeAs(
            'pmb/documents/'.$application->id,
            $requirement->code.'-'.now()->format('YmdHis').'-'.Str::lower(Str::random(8)).'.'.$extension,
            'local',
        );

        $oldPath = null;

        try {
            $document = DB::transaction(function () use ($application, $requirement, $file, $sizeKb, $path, $isDraftStage, &$oldPath) {
                $document = $application->documents()
                    ->where('document_requirement_id', $requirement->id)
                    ->lockForUpdate()
                    ->first();

                if (! $document) {
                    $document = new ApplicationDocument([
                        'application_id' => $application->id,
                        'document_requirement_id' => $requirement->id,
                    ]);
                }

                $oldPath = $document->file_path;

                $activeVersion = $document->active_version_id
                    ? ApplicationDocumentVersion::query()->lockForUpdate()->find($document->active_version_id)
                    : null;

                if ($isDraftStage || ($activeVersion && $activeVersion->status === DocumentStatus::Draft)) {
                    // Draft uploads are never versioned. Replacing an existing
                    // draft updates the same row/version in place.
                    $this->applyDraftFile($document, $activeVersion, $path, $file, $sizeKb);
                } else {
                    // A previously submitted document is being revised. Make
                    // sure the old file is captured as a version before adding
                    // the new draft revision on top of it.
                    if (! $activeVersion) {
                        $this->ensureLegacyVersion($document);
                    }

                    $version = $this->createVersion(
                        applicationId: $application->id,
                        requirementId: $requirement->id,
                        path: $path,
                        originalName: $file->getClientOriginalName(),
                        mimeType: $file->getMimeType(),
                        sizeKb: $sizeKb,
                        uploadedAt: now(),
                        status: DocumentStatus::Draft,
                    );

                    $this->mirrorVersion($document, $version);
                    $document->save();
                }

                if ($requirement->code === 'pas_foto' && $application->user?->profile) {
                    $application->user->profile->forceFill(['photo_path' => $path])->save();
                }

                ActivityLogger::log(
                    $isDraftStage ? 'document.draft_uploaded' : 'document.revision_draft_uploaded',
                    ($isDraftStage ? 'Dokumen draft disimpan: ' : 'Dokumen revisi draft disimpan: ').$requirement->name.'.',
                    $application,
                    ['document_id' => $document->id, 'path' => $path],
                );

                return $document;
            });
        } catch (Throwable $exception) {
            // The database transaction rolled back, so the freshly stored file
            // is not referenced anywhere and can be removed safely.
            $this->deleteIfUnreferenced($path);

            throw $exception;
        }

        if ($oldPath && $oldPath !== $path) {
            // Only delete a replaced file after the database has committed the
            // new reference. Files still referenced by submitted versions are
            // kept.
            $this->deleteIfUnreferenced($oldPath);
        }

        return $document->fresh();
    }

    /**
     * Snapshot every uploaded draft into a submitted version and promote draft
     * revisions to pending. Called inside the application submit transaction.
     */
    public function finalizeForSubmission(Application $application): void
    {
        $application->loadMissing('documents.requirement');

        foreach ($application->documents as $document) {
            $locked = ApplicationDocument::query()->lockForUpdate()->find($document->id);

            if (! $locked || ! $locked->hasFile()) {
                continue;
            }

            $locked->loadMissing('requirement');

            $version = $locked->active_version_id
                ? ApplicationDocumentVersion::query()->lockForUpdate()->find($locked->active_version_id)
                : null;

            if ($version) {
                if ($version->status === DocumentStatus::Draft) {
                    $from = $version->status;

                    $version->forceFill([
                        'status' => DocumentStatus::Pending,
                        'submitted_at' => $version->submitted_at ?? now(),
                        'rejection_reason' => null,
                        'verified_at' => null,
                        'verified_by' => null,
                        'notes' => null,
                    ])->save();

                    $this->workflow->record(
                        $application,
                        StatusStage::Document,
                        $from->value,
                        DocumentStatus::Pending->value,
                        'Dokumen dikirim untuk verifikasi: '.$locked->requirement?->name.'.',
                        $locked->id,
                        null,
                        null,
                        $version->id,
                    );
                } elseif (! $version->submitted_at) {
                    // Legacy versions created before submitted_at existed.
                    $version->forceFill(['submitted_at' => now()])->save();
                }

                $this->mirrorVersion($locked, $version);
                $locked->save();

                continue;
            }

            $status = $locked->status instanceof DocumentStatus ? $locked->status : DocumentStatus::Pending;

            if ($status === DocumentStatus::Draft) {
                $status = DocumentStatus::Pending;
            }

            $version = $this->createVersion(
                applicationId: $application->id,
                requirementId: $locked->document_requirement_id,
                path: $locked->file_path,
                originalName: $locked->original_name,
                mimeType: $locked->mime_type,
                sizeKb: $locked->size_kb,
                uploadedAt: $locked->uploaded_at ?? now(),
                status: $status,
                submittedAt: now(),
            );

            $version->forceFill([
                'verified_at' => $locked->verified_at,
                'verified_by' => $locked->verified_by,
                'notes' => $locked->notes,
                'rejection_reason' => $status === DocumentStatus::Rejected ? $locked->notes : null,
            ])->save();

            $this->mirrorVersion($locked, $version);
            $locked->save();

            $this->workflow->record(
                $application,
                StatusStage::Document,
                null,
                $status->value,
                'Dokumen diajukan: '.$locked->requirement?->name.'.',
                $locked->id,
                null,
                null,
                $version->id,
            );
        }
    }

    public function approve(ApplicationDocument $document, User $actor, ?string $notes = null): ApplicationDocument
    {
        return $this->review($document, $actor, DocumentStatus::Approved, $notes);
    }

    public function reject(ApplicationDocument $document, User $actor, string $notes): ApplicationDocument
    {
        if (! $actor->hasPermission(Permission::DocumentsReject)) {
            throw new RuntimeException('Anda tidak memiliki izin untuk menolak dokumen.');
        }

        if (trim($notes) === '') {
            throw new RuntimeException('Alasan penolakan wajib diisi.');
        }

        return $this->review($document, $actor, DocumentStatus::Rejected, $notes);
    }

    private function review(ApplicationDocument $document, User $actor, DocumentStatus $status, ?string $notes): ApplicationDocument
    {
        if (! $actor->hasPermission(Permission::DocumentsVerify)
            || ! $actor->canPerformTask($document->application, AssignmentTaskType::DocumentVerification)) {
            throw new RuntimeException('Anda tidak memiliki izin atau penugasan untuk memverifikasi dokumen ini.');
        }

        return DB::transaction(function () use ($document, $actor, $status, $notes) {
            $document = $document->fresh(['application.user', 'activeVersion']);

            if ($document->application?->status === ApplicationStatus::Draft) {
                throw new RuntimeException('Dokumen belum diajukan oleh pendaftar.');
            }

            $version = $document->activeVersion
                ?? $this->ensureLegacyVersion($document, $document->requirement);

            if (! $version || ! $version->hasFile()) {
                throw new RuntimeException('Dokumen belum diunggah.');
            }
            if ($version->status === DocumentStatus::Draft) {
                throw new RuntimeException('Dokumen belum dikirim untuk verifikasi.');
            }
            if ($version->status !== DocumentStatus::Pending) {
                throw new RuntimeException('Dokumen ini sudah diverifikasi. Muat ulang halaman.');
            }

            $from = $version->status;

            $version->forceFill([
                'status' => $status,
                'rejection_reason' => $status === DocumentStatus::Rejected ? $notes : null,
                'notes' => $notes,
                'verified_at' => now(),
                'verified_by' => $actor->id,
            ])->save();

            $this->mirrorVersion($document, $version);
            $document->save();

            $this->workflow->record(
                $document->application,
                StatusStage::Document,
                $from->value,
                $status->value,
                $notes,
                $document->id,
                null,
                null,
                $version->id,
            );

            $this->workflow->syncApplicationStatus($document->application);

            $this->workflow->notify(
                $document->application,
                $status === DocumentStatus::Approved ? 'Dokumen Diterima' : 'Dokumen Perlu Diperbaiki',
                $status === DocumentStatus::Approved
                    ? 'Dokumen '.$document->requirement->name.' telah diterima.'
                    : 'Dokumen '.$document->requirement->name.' ditolak. Catatan: '.$notes,
                route('camaba.dokumen'),
            );

            ActivityLogger::log('document.'.$status->value, 'Verifikasi dokumen: '.$document->requirement->name, $document->application, [
                'document_id' => $document->id,
                'document_version_id' => $version->id,
                'notes' => $notes,
            ]);

            return $document->fresh();
        });
    }

    /**
     * Create version 1 from a document row that predates versioning.
     */
    public function ensureLegacyVersion(ApplicationDocument $document, ?DocumentRequirement $requirement = null): ?ApplicationDocumentVersion
    {
        if ($document->application?->status === ApplicationStatus::Draft) {
            return null;
        }

        if ($document->active_version_id) {
            $active = ApplicationDocumentVersion::find($document->active_version_id);

            if ($active) {
                return $active;
            }
        }

        if (! $document->hasFile()) {
            return null;
        }

        $version = ApplicationDocumentVersion::create([
            'application_id' => $document->application_id,
            'document_requirement_id' => $document->document_requirement_id,
            'version_number' => $this->nextVersionNumber($document->application_id, $document->document_requirement_id),
            'file_path' => $document->file_path,
            'original_name' => $document->original_name,
            'mime_type' => $document->mime_type,
            'size_kb' => $document->size_kb,
            'uploaded_at' => $document->uploaded_at ?? $document->created_at ?? now(),
            'submitted_at' => $document->application?->submitted_at,
            'uploaded_by' => null,
            'status' => $document->status ?? DocumentStatus::Pending,
            'rejection_reason' => $document->status === DocumentStatus::Rejected ? $document->notes : null,
            'verified_at' => $document->verified_at,
            'verified_by' => $document->verified_by,
            'notes' => $document->notes,
        ]);

        $document->forceFill(['active_version_id' => $version->id])->save();

        return $version;
    }

    /**
     * Remove orphaned files from the private document directory. Files that are
     * still referenced by a document or any version are always kept.
     *
     * @return array{orphaned: int, deleted: int, files: array<int, string>}
     */
    public function cleanupOrphanedFiles(bool $dryRun = false, int $olderThanHours = 24): array
    {
        $disk = Storage::disk('local');
        $referenced = array_flip(array_unique(array_merge(
            ApplicationDocument::query()->whereNotNull('file_path')->pluck('file_path')->all(),
            ApplicationDocumentVersion::query()->whereNotNull('file_path')->pluck('file_path')->all(),
            \App\Models\ApplicantProfile::query()->whereNotNull('photo_path')->pluck('photo_path')->all(),
            \App\Models\ApplicationProfile::query()->whereNotNull('photo_path')->pluck('photo_path')->all(),
        )));

        $threshold = now()->subHours(max(0, $olderThanHours))->getTimestamp();
        $orphans = [];
        $deleted = 0;

        foreach ($disk->allFiles('pmb/documents') as $file) {
            if (isset($referenced[$file])) {
                continue;
            }

            if ($olderThanHours > 0 && $disk->lastModified($file) > $threshold) {
                continue;
            }

            $orphans[] = $file;

            if (! $dryRun) {
                $disk->delete($file);
                $deleted++;
            }
        }

        return ['orphaned' => count($orphans), 'deleted' => $deleted, 'files' => $orphans];
    }

    private function applyDraftFile(
        ApplicationDocument $document,
        ?ApplicationDocumentVersion $version,
        string $path,
        UploadedFile $file,
        int $sizeKb,
    ): void {
        $document->forceFill([
            'file_path' => $path,
            'original_name' => $file->getClientOriginalName(),
            'mime_type' => $file->getMimeType(),
            'size_kb' => $sizeKb,
            'status' => DocumentStatus::Draft,
            'notes' => null,
            'uploaded_at' => now(),
            'verified_at' => null,
            'verified_by' => null,
        ]);

        if ($version) {
            $version->forceFill([
                'file_path' => $path,
                'original_name' => $file->getClientOriginalName(),
                'mime_type' => $file->getMimeType(),
                'size_kb' => $sizeKb,
                'status' => DocumentStatus::Draft,
                'notes' => null,
                'rejection_reason' => null,
                'uploaded_at' => now(),
                'submitted_at' => null,
                'verified_at' => null,
                'verified_by' => null,
            ])->save();

            $document->active_version_id = $version->id;
        } else {
            $document->active_version_id = null;
        }

        $document->save();
    }

    private function createVersion(
        int $applicationId,
        int $requirementId,
        string $path,
        ?string $originalName,
        ?string $mimeType,
        ?int $sizeKb,
        ?CarbonInterface $uploadedAt,
        DocumentStatus $status,
        ?CarbonInterface $submittedAt = null,
    ): ApplicationDocumentVersion {
        return ApplicationDocumentVersion::create([
            'application_id' => $applicationId,
            'document_requirement_id' => $requirementId,
            'version_number' => $this->nextVersionNumber($applicationId, $requirementId),
            'file_path' => $path,
            'original_name' => $originalName,
            'mime_type' => $mimeType,
            'size_kb' => $sizeKb,
            'uploaded_at' => $uploadedAt ?? now(),
            'submitted_at' => $submittedAt,
            'uploaded_by' => auth()->id(),
            'status' => $status,
            'rejection_reason' => null,
            'verified_at' => null,
            'verified_by' => null,
            'notes' => null,
        ]);
    }

    private function nextVersionNumber(int $applicationId, int $requirementId): int
    {
        return ((int) ApplicationDocumentVersion::query()
            ->where('application_id', $applicationId)
            ->where('document_requirement_id', $requirementId)
            ->max('version_number')) + 1;
    }

    /**
     * Keep the application_documents row as the fast current-state mirror of
     * its active version so every existing query and view keeps working.
     */
    private function mirrorVersion(ApplicationDocument $document, ApplicationDocumentVersion $version): void
    {
        $document->forceFill([
            'active_version_id' => $version->id,
            'file_path' => $version->file_path,
            'original_name' => $version->original_name,
            'mime_type' => $version->mime_type,
            'size_kb' => $version->size_kb,
            'status' => $version->status,
            'notes' => $version->notes,
            'uploaded_at' => $version->uploaded_at,
            'verified_at' => $version->verified_at,
            'verified_by' => $version->verified_by,
        ]);
    }

    /**
     * Delete a file only when no document or version still references it.
     */
    private function deleteIfUnreferenced(?string $path): void
    {
        if (blank($path)) {
            return;
        }

        if (ApplicationDocument::query()->where('file_path', $path)->exists()) {
            return;
        }

        if (ApplicationDocumentVersion::query()->where('file_path', $path)->exists()) {
            return;
        }

        if (\App\Models\ApplicantProfile::query()->where('photo_path', $path)->exists()) {
            return;
        }

        if (\App\Models\ApplicationProfile::query()->where('photo_path', $path)->exists()) {
            return;
        }

        Storage::disk('local')->delete($path);
    }
}
