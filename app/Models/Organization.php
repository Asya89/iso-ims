<?php

namespace App\Models;

use App\Enums\MembershipStatus;
use App\Enums\OrganizationStatus;
use App\Enums\StandardActivationStatus;
use Database\Factories\OrganizationFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

#[Fillable(['name', 'slug', 'status'])]
class Organization extends Model
{
    /** @use HasFactory<OrganizationFactory> */
    use HasFactory;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'status' => OrganizationStatus::class,
        ];
    }

    public function memberships(): HasMany
    {
        return $this->hasMany(OrganizationMembership::class);
    }

    public function documents(): HasMany
    {
        return $this->hasMany(Document::class);
    }

    public function registerRecords(): HasMany
    {
        return $this->hasMany(RegisterRecord::class);
    }

    public function registerTemplateConfigs(): HasMany
    {
        return $this->hasMany(OrganizationRegisterTemplate::class);
    }

    public function iso22000RegisterRecords(): HasMany
    {
        return $this->hasMany(Iso22000RegisterRecord::class);
    }

    public function iso22000RegisterTemplateConfigs(): HasMany
    {
        return $this->hasMany(Iso22000OrganizationRegisterTemplate::class);
    }

    public function iso22000Hazards(): HasMany
    {
        return $this->hasMany(Iso22000Hazard::class);
    }

    public function iso22000HazardCriterion(): HasOne
    {
        return $this->hasOne(Iso22000HazardCriterion::class);
    }

    public function iso22000AuditPrograms(): HasMany
    {
        return $this->hasMany(Iso22000AuditProgram::class);
    }

    public function iso22000Audits(): HasMany
    {
        return $this->hasMany(Iso22000Audit::class);
    }

    public function iso22000Capas(): HasMany
    {
        return $this->hasMany(Iso22000Capa::class);
    }

    public function iso22000Documents(): HasMany
    {
        return $this->hasMany(Iso22000Document::class);
    }

    public function iso27001RegisterRecords(): HasMany
    {
        return $this->hasMany(Iso27001RegisterRecord::class);
    }

    public function iso27001RegisterTemplateConfigs(): HasMany
    {
        return $this->hasMany(Iso27001OrganizationRegisterTemplate::class);
    }

    public function iso27001Risks(): HasMany
    {
        return $this->hasMany(Iso27001Risk::class);
    }

    public function iso27001RiskCriterion(): HasOne
    {
        return $this->hasOne(Iso27001RiskCriterion::class);
    }

    public function iso27001AuditPrograms(): HasMany
    {
        return $this->hasMany(Iso27001AuditProgram::class);
    }

    public function iso27001Audits(): HasMany
    {
        return $this->hasMany(Iso27001Audit::class);
    }

    public function iso27001Capas(): HasMany
    {
        return $this->hasMany(Iso27001Capa::class);
    }

    public function iso27001Documents(): HasMany
    {
        return $this->hasMany(Iso27001Document::class);
    }

    public function tasks(): HasMany
    {
        return $this->hasMany(Task::class);
    }

    public function appNotifications(): HasMany
    {
        return $this->hasMany(AppNotification::class);
    }

    public function activeMemberships(): HasMany
    {
        return $this->memberships()->where('status', MembershipStatus::Active);
    }

    public function users(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'organization_memberships')
            ->withPivot(['role', 'status'])
            ->withTimestamps();
    }

    public function organizationStandards(): HasMany
    {
        return $this->hasMany(OrganizationStandard::class);
    }

    public function standards(): BelongsToMany
    {
        return $this->belongsToMany(Standard::class, 'organization_standards')
            ->withPivot(['status', 'activated_at'])
            ->withTimestamps();
    }

    public function activeStandards(): BelongsToMany
    {
        return $this->standards()
            ->wherePivot('status', StandardActivationStatus::Active->value);
    }

    public function hasActiveStandard(Standard $standard): bool
    {
        return $this->organizationStandards()
            ->where('standard_id', $standard->id)
            ->where('status', StandardActivationStatus::Active)
            ->exists();
    }

    public function activateStandard(Standard $standard): OrganizationStandard
    {
        return $this->organizationStandards()->updateOrCreate(
            ['standard_id' => $standard->id],
            [
                'status' => StandardActivationStatus::Active,
                'activated_at' => now(),
            ],
        );
    }

    public function deactivateStandard(Standard $standard): void
    {
        $this->organizationStandards()
            ->where('standard_id', $standard->id)
            ->update([
                'status' => StandardActivationStatus::Inactive->value,
            ]);
    }
}
