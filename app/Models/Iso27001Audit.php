<?php

namespace App\Models;

use App\Enums\Iso27001\AuditStatus;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable([
    'organization_id',
    'iso27001_audit_program_id',
    'title',
    'scope',
    'criteria',
    'annex_a_references',
    'soa_reference',
    'planned_start',
    'planned_end',
    'auditor_user_id',
    'responsible_user_id',
    'status',
    'report_summary',
    'follow_up',
    'created_by',
])]
class Iso27001Audit extends Model
{
    protected function casts(): array
    {
        return [
            'status' => AuditStatus::class,
            'planned_start' => 'date',
            'planned_end' => 'date',
        ];
    }

    public function organization(): BelongsTo
    {
        return $this->belongsTo(Organization::class);
    }

    public function program(): BelongsTo
    {
        return $this->belongsTo(Iso27001AuditProgram::class, 'iso27001_audit_program_id');
    }

    public function auditor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'auditor_user_id');
    }

    public function responsibleUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'responsible_user_id');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function checklistItems(): HasMany
    {
        return $this->hasMany(Iso27001AuditChecklistItem::class)->orderBy('sort_order');
    }

    public function findings(): HasMany
    {
        return $this->hasMany(Iso27001AuditFinding::class)->latest('id');
    }

    public function isClosed(): bool
    {
        return $this->status === AuditStatus::Closed;
    }
}
