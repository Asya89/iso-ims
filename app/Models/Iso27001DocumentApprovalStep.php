<?php

namespace App\Models;

use App\Enums\Iso27001\DocumentApprovalDecision;
use App\Enums\Iso27001\DocumentApprovalRole;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'iso27001_document_id',
    'iso27001_document_version_id',
    'role',
    'sequence',
    'user_id',
    'decision',
    'comments',
    'decided_at',
])]
class Iso27001DocumentApprovalStep extends Model
{
    protected function casts(): array
    {
        return [
            'role' => DocumentApprovalRole::class,
            'decision' => DocumentApprovalDecision::class,
            'decided_at' => 'datetime',
            'sequence' => 'integer',
        ];
    }

    public function document(): BelongsTo
    {
        return $this->belongsTo(Iso27001Document::class, 'iso27001_document_id');
    }

    public function version(): BelongsTo
    {
        return $this->belongsTo(Iso27001DocumentVersion::class, 'iso27001_document_version_id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
