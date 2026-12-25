<?php

namespace App\Models;

use App\Enums\Iso27001\RegisterRecordStatus;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable([
    'organization_id',
    'iso27001_register_template_id',
    'iso27001_register_template_version_id',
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
class Iso27001RegisterRecord extends Model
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

    public function template(): BelongsTo
    {
        return $this->belongsTo(Iso27001RegisterTemplate::class, 'iso27001_register_template_id');
    }

    public function templateVersion(): BelongsTo
    {
        return $this->belongsTo(Iso27001RegisterTemplateVersion::class, 'iso27001_register_template_version_id');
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
        return $this->hasMany(Iso27001RegisterRecordRevision::class)->orderByDesc('revision_number');
    }

    public function attachments(): HasMany
    {
        return $this->hasMany(Iso27001RegisterRecordAttachment::class);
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
