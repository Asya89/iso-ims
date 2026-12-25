<?php

namespace App\Models;

use App\Enums\Iso27001\DocumentCategory;
use App\Enums\Iso27001\DocumentStatus;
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
class Iso27001Document extends Model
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
        return $this->belongsTo(Iso27001DocumentVersion::class, 'current_version_id');
    }

    public function versions(): HasMany
    {
        return $this->hasMany(Iso27001DocumentVersion::class)->orderByDesc('version_number');
    }

    public function approvalSteps(): HasMany
    {
        return $this->hasMany(Iso27001DocumentApprovalStep::class)->orderBy('sequence');
    }

    public function revisions(): HasMany
    {
        return $this->hasMany(Iso27001DocumentRevision::class)->orderByDesc('revision_number');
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
