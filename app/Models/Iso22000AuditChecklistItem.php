<?php

namespace App\Models;

use App\Enums\Iso22000\AuditChecklistArea;
use App\Enums\Iso22000\AuditChecklistResult;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'iso22000_audit_id',
    'area',
    'process_name',
    'question',
    'result',
    'evidence',
    'notes',
    'sort_order',
])]
class Iso22000AuditChecklistItem extends Model
{
    protected function casts(): array
    {
        return [
            'area' => AuditChecklistArea::class,
            'result' => AuditChecklistResult::class,
            'sort_order' => 'integer',
        ];
    }

    public function audit(): BelongsTo
    {
        return $this->belongsTo(Iso22000Audit::class, 'iso22000_audit_id');
    }
}
