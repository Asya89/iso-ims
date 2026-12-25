<?php

namespace App\Models;

use App\Enums\Iso27001\DocumentStatus;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'iso27001_document_id',
    'revision_number',
    'status',
    'snapshot',
    'changed_by',
    'change_summary',
])]
class Iso27001DocumentRevision extends Model
{
    protected function casts(): array
    {
        return [
            'status' => DocumentStatus::class,
            'snapshot' => 'array',
            'revision_number' => 'integer',
        ];
    }

    public function document(): BelongsTo
    {
        return $this->belongsTo(Iso27001Document::class, 'iso27001_document_id');
    }

    public function changer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'changed_by');
    }
}
