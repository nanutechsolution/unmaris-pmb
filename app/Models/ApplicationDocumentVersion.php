<?php

namespace App\Models;

use App\Enums\DocumentStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ApplicationDocumentVersion extends Model
{
    protected $fillable = [
        'application_id',
        'document_requirement_id',
        'version_number',
        'file_path',
        'original_name',
        'mime_type',
        'size_kb',
        'uploaded_at',
        'submitted_at',
        'uploaded_by',
        'status',
        'rejection_reason',
        'verified_at',
        'verified_by',
        'notes',
    ];

    protected $casts = [
        'status' => DocumentStatus::class,
        'uploaded_at' => 'datetime',
        'submitted_at' => 'datetime',
        'verified_at' => 'datetime',
        'size_kb' => 'integer',
    ];

    public function application(): BelongsTo
    {
        return $this->belongsTo(Application::class);
    }

    public function requirement(): BelongsTo
    {
        return $this->belongsTo(DocumentRequirement::class, 'document_requirement_id');
    }

    public function uploader(): BelongsTo
    {
        return $this->belongsTo(User::class, 'uploaded_by');
    }

    public function verifier(): BelongsTo
    {
        return $this->belongsTo(User::class, 'verified_by');
    }

    public function hasFile(): bool
    {
        return filled($this->file_path);
    }
}
