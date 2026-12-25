<?php

namespace App\Models;

use App\Enums\Iso22000\DocumentCategory;
use App\Enums\Iso22000\DocumentStatus;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable([
    'organization_id',
    'title',
    'code',
    'description',
    'category',
    'status',
    'responsible_user_id',
    'current_version_id',
    'current_revision',
    'legacy_document_id',
    'created_by',
])]
class Iso22000Document extends Model
{
    protected function casts(): array
    {
        return [
            'category' => DocumentCategory::class,
            'status' => DocumentStatus::class,
            'current_revision' => 'integer',
        ];
    }

    public function organization(): BelongsTo
    {
        return $this->belongsTo(Organization::class);
    }

    public function responsibleUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'responsible_user_id');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function currentVersion(): BelongsTo
    {
        return $this->belongsTo(Iso22000DocumentVersion::class, 'current_version_id');
    }

    public function versions(): HasMany
    {
        return $this->hasMany(Iso22000DocumentVersion::class)->orderByDesc('version_number');
    }

    public function approvalSteps(): HasMany
    {
        return $this->hasMany(Iso22000DocumentApprovalStep::class)->orderBy('sequence');
    }

    public function revisions(): HasMany
    {
        return $this->hasMany(Iso22000DocumentRevision::class)->orderByDesc('revision_number');
    }

    public function isLocked(): bool
    {
        return in_array($this->status, [DocumentStatus::Approved, DocumentStatus::Obsolete, DocumentStatus::Pending], true);
    }

    public function isObsolete(): bool
    {
        return $this->status === DocumentStatus::Obsolete;
    }
}
