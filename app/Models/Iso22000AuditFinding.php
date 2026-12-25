<?php

namespace App\Models;

use App\Enums\Iso22000\AuditFindingClassification;
use App\Enums\Iso22000\AuditFindingStatus;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'iso22000_audit_id',
    'iso22000_audit_checklist_item_id',
    'classification',
    'description',
    'evidence',
    'responsible_user_id',
    'follow_up',
    'iso22000_capa_id',
    'status',
    'created_by',
])]
class Iso22000AuditFinding extends Model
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
        return $this->belongsTo(Iso22000Audit::class, 'iso22000_audit_id');
    }

    public function checklistItem(): BelongsTo
    {
        return $this->belongsTo(Iso22000AuditChecklistItem::class, 'iso22000_audit_checklist_item_id');
    }

    public function responsibleUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'responsible_user_id');
    }

    public function capa(): BelongsTo
    {
        return $this->belongsTo(Iso22000Capa::class, 'iso22000_capa_id');
    }
}
