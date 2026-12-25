<?php

namespace App\Models;

use App\Enums\Iso27001\RiskStatus;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'iso27001_risk_id',
    'revision_number',
    'status',
    'snapshot',
    'changed_by',
    'change_summary',
])]
class Iso27001RiskReview extends Model
{
    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'status' => RiskStatus::class,
            'snapshot' => 'array',
            'revision_number' => 'integer',
        ];
    }

    public function risk(): BelongsTo
    {
        return $this->belongsTo(Iso27001Risk::class, 'iso27001_risk_id');
    }

    public function changer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'changed_by');
    }
}
