<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use App\Enums\MembershipRole;
use App\Enums\MembershipStatus;
use App\Enums\OrganizationStatus;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

#[Fillable(['name', 'email', 'password', 'locale'])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
        ];
    }

    public function memberships(): HasMany
    {
        return $this->hasMany(OrganizationMembership::class);
    }

    public function organizations(): BelongsToMany
    {
        return $this->belongsToMany(Organization::class, 'organization_memberships')
            ->withPivot(['role', 'status'])
            ->withTimestamps();
    }

    public function activeOrganizations(): BelongsToMany
    {
        return $this->organizations()
            ->wherePivot('status', MembershipStatus::Active->value)
            ->where('organizations.status', OrganizationStatus::Active->value);
    }

    public function membershipFor(Organization $organization): ?OrganizationMembership
    {
        return $this->memberships()
            ->where('organization_id', $organization->id)
            ->first();
    }

    public function hasActiveMembership(Organization $organization): bool
    {
        if ($organization->status !== OrganizationStatus::Active) {
            return false;
        }

        return $this->memberships()
            ->where('organization_id', $organization->id)
            ->where('status', MembershipStatus::Active)
            ->exists();
    }

    public function roleIn(Organization $organization): ?MembershipRole
    {
        $membership = $this->membershipFor($organization);

        if (! $membership || $membership->status !== MembershipStatus::Active) {
            return null;
        }

        return $membership->role;
    }

    /**
     * @param  list<MembershipRole>  $roles
     */
    public function hasActiveRole(Organization $organization, array $roles): bool
    {
        $role = $this->roleIn($organization);

        return $role !== null && in_array($role, $roles, true);
    }
}
