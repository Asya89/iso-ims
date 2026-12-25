<?php

namespace App\Models;

use App\Enums\Iso22000\DocumentStatus;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'iso22000_document_id',
    'revision_number',
    'status',
    'snapshot',
    'changed_by',
    'change_summary',
])]
class Iso22000DocumentRevision extends Model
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
        return $this->belongsTo(Iso22000Document::class, 'iso22000_document_id');
    }

    public function changer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'changed_by');
    }
}
