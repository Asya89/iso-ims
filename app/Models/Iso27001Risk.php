<?php

namespace App\Models;

use App\Enums\Iso27001\CiaImpact;
use App\Enums\Iso27001\RiskStatus;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable([
    'organization_id',
    'asset_name',
    'asset_owner',
    'threat',
    'vulnerability',
    'confidentiality_impact',
    'integrity_impact',
    'availability_impact',
    'likelihood',
    'consequence',
    'existing_controls',
    'risk_owner_id',
    'treatment_plan',
    'initial_risk',
    'residual_risk',
    'annex_a_references',
    'soa_reference',
    'created_by',
    'status',
    'current_revision',
    'reviewed_by',
    'reviewed_at',
])]
class Iso27001Risk extends Model
{
    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'confidentiality_impact' => CiaImpact::class,
            'integrity_impact' => CiaImpact::class,
            'availability_impact' => CiaImpact::class,
            'status' => RiskStatus::class,
            'current_revision' => 'integer',
            'reviewed_at' => 'datetime',
        ];
    }

    public function organization(): BelongsTo
    {
        return $this->belongsTo(Organization::class);
    }

    public function riskOwner(): BelongsTo
    {
        return $this->belongsTo(User::class, 'risk_owner_id');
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
        return $this->hasMany(Iso27001RiskReview::class)->orderByDesc('revision_number');
    }

    public function isArchived(): bool
    {
        return $this->status === RiskStatus::Archived;
    }

    public function isEditable(): bool
    {
        return in_array($this->status, [RiskStatus::Draft, RiskStatus::Submitted], true);
    }
}
