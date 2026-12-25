<?php

namespace App\Models;

use App\Enums\RegisterRecordStatus;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable([
    'organization_id',
    'standard_id',
    'register_template_id',
    'register_template_version_id',
    'record_date',
    'responsible_user_id',
    'created_by',
    'status',
    'schema_snapshot',
    'data',
    'current_revision',
    'confirmed_by',
    'confirmed_at',
    'retain_until',
])]
class RegisterRecord extends Model
{
    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'status' => RegisterRecordStatus::class,
            'schema_snapshot' => 'array',
            'data' => 'array',
            'record_date' => 'date',
            'confirmed_at' => 'datetime',
            'retain_until' => 'date',
            'current_revision' => 'integer',
        ];
    }

    public function organization(): BelongsTo
    {
        return $this->belongsTo(Organization::class);
    }

    public function standard(): BelongsTo
    {
        return $this->belongsTo(Standard::class);
    }

    public function template(): BelongsTo
    {
        return $this->belongsTo(RegisterTemplate::class, 'register_template_id');
    }

    public function templateVersion(): BelongsTo
    {
        return $this->belongsTo(RegisterTemplateVersion::class, 'register_template_version_id');
    }

    public function responsibleUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'responsible_user_id');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function confirmer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'confirmed_by');
    }

    public function revisions(): HasMany
    {
        return $this->hasMany(RegisterRecordRevision::class)->orderByDesc('revision_number');
    }

    public function attachments(): HasMany
    {
        return $this->hasMany(RegisterRecordAttachment::class);
    }

    public function isArchived(): bool
    {
        return $this->status === RegisterRecordStatus::Archived;
    }

    public function isEditable(): bool
    {
        return in_array($this->status, [RegisterRecordStatus::Draft, RegisterRecordStatus::Submitted], true);
    }
}
