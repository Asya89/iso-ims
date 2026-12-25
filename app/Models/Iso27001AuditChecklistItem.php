<?php

namespace App\Models;

use App\Enums\Iso27001\AuditChecklistResult;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'iso27001_audit_id',
    'clause_reference',
    'annex_a_reference',
    'soa_reference',
    'question',
    'result',
    'evidence',
    'notes',
    'sort_order',
])]
class Iso27001AuditChecklistItem extends Model
{
    protected function casts(): array
    {
        return [
            'result' => AuditChecklistResult::class,
            'sort_order' => 'integer',
        ];
    }

    public function audit(): BelongsTo
    {
        return $this->belongsTo(Iso27001Audit::class, 'iso27001_audit_id');
    }
}
