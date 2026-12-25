<?php

namespace App\Models;

use App\Enums\Iso22000\HazardStatus;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'iso22000_hazard_id',
    'revision_number',
    'status',
    'snapshot',
    'changed_by',
    'change_summary',
])]
class Iso22000HazardReview extends Model
{
    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'status' => HazardStatus::class,
            'snapshot' => 'array',
            'revision_number' => 'integer',
        ];
    }

    public function hazard(): BelongsTo
    {
        return $this->belongsTo(Iso22000Hazard::class, 'iso22000_hazard_id');
    }

    public function changer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'changed_by');
    }
}
