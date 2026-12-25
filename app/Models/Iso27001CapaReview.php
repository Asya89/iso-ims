<?php

namespace App\Models;

use App\Enums\Iso27001\CapaStatus;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'iso27001_capa_id',
    'revision_number',
    'status',
    'snapshot',
    'changed_by',
    'change_summary',
])]
class Iso27001CapaReview extends Model
{
    protected function casts(): array
    {
        return [
            'status' => CapaStatus::class,
            'snapshot' => 'array',
            'revision_number' => 'integer',
        ];
    }

    public function capa(): BelongsTo
    {
        return $this->belongsTo(Iso27001Capa::class, 'iso27001_capa_id');
    }

    public function changer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'changed_by');
    }
}
