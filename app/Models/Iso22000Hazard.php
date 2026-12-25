<?php

namespace App\Models;

use App\Enums\Iso22000\HazardControlDecision;
use App\Enums\Iso22000\HazardStatus;
use App\Enums\Iso22000\HazardType;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable([
    'organization_id',
    'process_step',
    'product',
    'hazard_type',
    'hazard_name',
    'source',
    'cause',
    'severity',
    'likelihood',
    'risk_evaluation',
    'evaluation_justification',
    'existing_control_measures',
    'additional_control_measures',
    'control_decision',
    'decision_justification',
    'responsible_user_id',
    'created_by',
    'status',
    'current_revision',
    'reviewed_by',
    'reviewed_at',
])]
class Iso22000Hazard extends Model
{
    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'hazard_type' => HazardType::class,
            'control_decision' => HazardControlDecision::class,
            'status' => HazardStatus::class,
            'current_revision' => 'integer',
            'reviewed_at' => 'datetime',
        ];
    }

    public function organization(): BelongsTo
    {
        return $this->belongsTo(Organization::class);
    }

    public function responsibleUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'responsible_user_id');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewed_by');
    }

    public function reviews(): HasMany
    {
        return $this->hasMany(Iso22000HazardReview::class)->orderByDesc('revision_number');
    }

    public function isArchived(): bool
    {
        return $this->status === HazardStatus::Archived;
    }

    public function isEditable(): bool
    {
        return in_array($this->status, [HazardStatus::Draft, HazardStatus::Submitted], true);
    }
}
