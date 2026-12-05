<?php

namespace App\Models;

use App\Enums\DocumentStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ApplicationDocument extends Model
{
    /**
     * Identity documents that require the sensitive-document permission in
     * addition to the general document permission.
     *
     * @var array<int, string>
     */
    public const SENSITIVE_REQUIREMENT_CODES = [
        'kartu_identitas',
        'kartu_keluarga',
        'akta_kelahiran',
    ];

    protected $fillable = [
        'application_id',
        'document_requirement_id',
        'active_version_id',
        'file_path',
        'original_name',
        'mime_type',
        'size_kb',
        'status',
        'notes',
        'uploaded_at',
        'verified_at',
        'verified_by',
    ];

    protected $casts = [
        'status' => DocumentStatus::class,
        'uploaded_at' => 'datetime',
        'verified_at' => 'datetime',
    ];

    public function application(): BelongsTo
    {
        return $this->belongsTo(Application::class);
    }

    public function requirement(): BelongsTo
    {
        return $this->belongsTo(DocumentRequirement::class, 'document_requirement_id');
    }

    public function activeVersion(): BelongsTo
    {
        return $this->belongsTo(ApplicationDocumentVersion::class, 'active_version_id');
    }

    /**
     * All stored versions for this requirement, newest first. Kept as a query
     * builder because the relation is scoped by two application keys.
     */
    public function versionHistory()
    {
        return ApplicationDocumentVersion::query()
            ->where('application_id', $this->application_id)
            ->where('document_requirement_id', $this->document_requirement_id)
            ->orderByDesc('version_number');
    }

    public function verifier(): BelongsTo
    {
        return $this->belongsTo(User::class, 'verified_by');
    }

    public function hasFile(): bool
    {
        return filled($this->file_path);
    }

    public function isSensitive(): bool
    {
        return in_array($this->requirement?->code, self::SENSITIVE_REQUIREMENT_CODES, true);
    }

    public function isImage(): bool
    {
        return str_starts_with((string) $this->mime_type, 'image/');
    }

    public function isPdf(): bool
    {
        return $this->mime_type === 'application/pdf';
    }
}
