<?php

namespace App\Models;

use App\Enums\Iso27001\CapaSource;
use App\Enums\Iso27001\CapaStatus;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable([
    'organization_id',
    'source',
    'iso27001_audit_finding_id',
    'iso27001_risk_id',
    'description',
    'evidence',
    'immediate_correction',
    'containment',
    'root_cause',
    'corrective_action_plan',
    'responsible_user_id',
    'deadline',
    'implementation_evidence',
    'effectiveness_verification',
    'effectiveness_verified_by',
    'effectiveness_verified_at',
    'closure_notes',
    'closed_by',
    'closed_at',
    'status',
    'current_revision',
    'created_by',
])]
class Iso27001Capa extends Model
{
    protected function casts(): array
    {
        return [
            'source' => CapaSource::class,
            'status' => CapaStatus::class,
            'deadline' => 'date',
            'effectiveness_verified_at' => 'datetime',
            'closed_at' => 'datetime',
            'current_revision' => 'integer',
        ];
    }

    public function organization(): BelongsTo
    {
        return $this->belongsTo(Organization::class);
    }

    public function finding(): BelongsTo
    {
        return $this->belongsTo(Iso27001AuditFinding::class, 'iso27001_audit_finding_id');
    }

    public function risk(): BelongsTo
    {
        return $this->belongsTo(Iso27001Risk::class, 'iso27001_risk_id');
    }

    public function responsibleUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'responsible_user_id');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function verifier(): BelongsTo
    {
        return $this->belongsTo(User::class, 'effectiveness_verified_by');
    }

    public function closer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'closed_by');
    }

    public function reviews(): HasMany
    {
        return $this->hasMany(Iso27001CapaReview::class)->orderByDesc('revision_number');
    }

    public function isClosed(): bool
    {
        return $this->status === CapaStatus::Closed;
    }

    public function isOverdue(): bool
    {
        return $this->deadline !== null
            && ! $this->isClosed()
            && $this->deadline->lt(now()->startOfDay());
    }

    /**
     * @param  array<string, mixed>  $payload
     */
    public function hasActionProgress(array $payload): bool
    {
        return filled($payload['immediate_correction'] ?? null)
            || filled($payload['containment'] ?? null)
            || filled($payload['root_cause'] ?? null)
            || filled($payload['corrective_action_plan'] ?? null)
            || filled($payload['implementation_evidence'] ?? null);
    }
}
