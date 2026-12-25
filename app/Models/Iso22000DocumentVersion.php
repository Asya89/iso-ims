<?php

namespace App\Models;

use App\Enums\Iso22000\DocumentStatus;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable([
    'iso22000_document_id',
    'version_number',
    'original_filename',
    'stored_path',
    'mime_type',
    'file_size',
    'status',
    'locked',
    'change_summary',
    'uploaded_by',
    'uploaded_at',
    'external_signature_provider',
    'external_signature_reference',
    'external_signature_status',
])]
class Iso22000DocumentVersion extends Model
{
    protected function casts(): array
    {
        return [
            'status' => DocumentStatus::class,
            'locked' => 'boolean',
            'uploaded_at' => 'datetime',
            'version_number' => 'integer',
            'file_size' => 'integer',
        ];
    }

    public function document(): BelongsTo
    {
        return $this->belongsTo(Iso22000Document::class, 'iso22000_document_id');
    }

    public function uploader(): BelongsTo
    {
        return $this->belongsTo(User::class, 'uploaded_by');
    }

    public function approvalSteps(): HasMany
    {
        return $this->hasMany(Iso22000DocumentApprovalStep::class)->orderBy('sequence');
    }
}
