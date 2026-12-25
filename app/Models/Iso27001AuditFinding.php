<?php

namespace App\Models;

use App\Enums\Iso27001\AuditFindingClassification;
use App\Enums\Iso27001\AuditFindingStatus;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'iso27001_audit_id',
    'iso27001_audit_checklist_item_id',
    'classification',
    'description',
    'evidence',
    'annex_a_reference',
    'soa_reference',
    'responsible_user_id',
    'follow_up',
    'iso27001_capa_id',
    'status',
    'created_by',
])]
class Iso27001AuditFinding extends Model
{
    protected function casts(): array
    {
        return [
            'classification' => AuditFindingClassification::class,
            'status' => AuditFindingStatus::class,
        ];
    }

    public function audit(): BelongsTo
    {
        return $this->belongsTo(Iso27001Audit::class, 'iso27001_audit_id');
    }

    public function checklistItem(): BelongsTo
    {
        return $this->belongsTo(Iso27001AuditChecklistItem::class, 'iso27001_audit_checklist_item_id');
    }

    public function responsibleUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'responsible_user_id');
    }

    public function capa(): BelongsTo
    {
        return $this->belongsTo(Iso27001Capa::class, 'iso27001_capa_id');
    }
}
