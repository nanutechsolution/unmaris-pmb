<?php

namespace App\Services;

use App\Enums\AssignmentTaskType;
use App\Enums\DocumentStatus;
use App\Enums\Permission;
use App\Enums\StatusStage;
use App\Models\Application;
use App\Models\ApplicationDocument;
use App\Models\ApplicationDocumentVersion;
use App\Models\DocumentRequirement;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use RuntimeException;

class DocumentService
{
    public function __construct(private readonly WorkflowService $workflow) {}

    public function upload(Application $application, DocumentRequirement $requirement, UploadedFile $file): ApplicationDocument
    {
        if (! $application->isEditable()) {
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

        return DB::transaction(function () use ($application, $requirement, $file, $extension, $sizeKb) {
            $document = $application->documents()->firstOrNew(['document_requirement_id' => $requirement->id]);
            $fromStatus = $document->status?->value;

            // Legacy document rows (created before versioning) become version 1
            // first, so the new upload is always a distinct version.
            $this->ensureLegacyVersion($document, $requirement);

            $path = $file->storeAs(
                'pmb/documents/'.$application->id,
                $requirement->code.'-'.now()->format('YmdHis').'-'.Str::lower(Str::random(8)).'.'.$extension,
                'local',
            );

            $version = ((int) $document->versionHistory()->max('version_number')) + 1;

            $documentVersion = ApplicationDocumentVersion::create([
                'application_id' => $application->id,
                'document_requirement_id' => $requirement->id,
                'version_number' => $version,
                'file_path' => $path,
                'original_name' => $file->getClientOriginalName(),
                'mime_type' => $file->getMimeType(),
                'size_kb' => $sizeKb,
                'uploaded_at' => now(),
                'uploaded_by' => auth()->id(),
                'status' => DocumentStatus::Pending,
                'rejection_reason' => null,
                'verified_at' => null,
                'verified_by' => null,
                'notes' => null,
            ]);

            $this->mirrorVersion($document, $documentVersion);
            $document->application_id = $application->id;
            $document->save();

            // The previous file is intentionally kept for audit purposes and
            // remains downloadable by authorized staff.

            if ($requirement->code === 'pas_foto' && $application->user->profile) {
                $application->user->profile->forceFill(['photo_path' => $path])->save();
            }

            $this->workflow->record(
                $application,
                StatusStage::Document,
                $fromStatus,
                DocumentStatus::Pending->value,
                ($fromStatus ? 'Dokumen diunggah ulang: ' : 'Dokumen diunggah: ').$requirement->name.' (versi '.$version.')',
                $document->id,
                null,
                null,
                $documentVersion->id,
            );

            $this->workflow->syncApplicationStatus($application);

            ActivityLogger::log('document.uploaded', 'Dokumen diunggah: '.$requirement->name.' (versi '.$version.').', $application, [
                'document_id' => $document->id,
                'document_version_id' => $documentVersion->id,
            ]);

            return $document->fresh();
        });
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

            $version = $document->activeVersion
                ?? $this->ensureLegacyVersion($document, $document->requirement);

            if (! $version || ! $version->hasFile()) {
                throw new RuntimeException('Dokumen belum diunggah.');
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
            'version_number' => 1,
            'file_path' => $document->file_path,
            'original_name' => $document->original_name,
            'mime_type' => $document->mime_type,
            'size_kb' => $document->size_kb,
            'uploaded_at' => $document->uploaded_at ?? $document->created_at ?? now(),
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
}
