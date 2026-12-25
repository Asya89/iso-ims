<?php

namespace App\Policies;

use App\Enums\Iso22000\HazardStatus;
use App\Enums\MembershipRole;
use App\Models\Iso22000Hazard;
use App\Models\Organization;
use App\Models\User;

class Iso22000HazardPolicy
{
    public function viewAny(User $user, Organization $organization): bool
    {
        return $user->hasActiveMembership($organization);
    }

    public function view(User $user, Iso22000Hazard $hazard): bool
    {
        return $user->hasActiveMembership($hazard->organization);
    }

    public function create(User $user, Organization $organization): bool
    {
        return $user->hasActiveRole($organization, [
            MembershipRole::Owner,
            MembershipRole::Admin,
            MembershipRole::Manager,
            MembershipRole::Member,
        ]);
    }

    public function update(User $user, Iso22000Hazard $hazard): bool
    {
        if ($hazard->isArchived() || $hazard->status === HazardStatus::Reviewed) {
            return false;
        }

        if ($user->hasActiveRole($hazard->organization, [
            MembershipRole::Owner,
            MembershipRole::Admin,
            MembershipRole::Manager,
        ])) {
            return true;
        }

        return $user->hasActiveRole($hazard->organization, [MembershipRole::Member])
            && $hazard->created_by === $user->id
            && $hazard->status === HazardStatus::Draft;
    }

    public function submit(User $user, Iso22000Hazard $hazard): bool
    {
        return $hazard->status === HazardStatus::Draft && $this->update($user, $hazard);
    }

    public function review(User $user, Iso22000Hazard $hazard): bool
    {
        return $hazard->status === HazardStatus::Submitted
            && $user->hasActiveRole($hazard->organization, [
                MembershipRole::Owner,
                MembershipRole::Admin,
                MembershipRole::Manager,
                MembershipRole::Auditor,
            ]);
    }

    public function archive(User $user, Iso22000Hazard $hazard): bool
    {
        return ! $hazard->isArchived() && $user->hasActiveRole($hazard->organization, [
            MembershipRole::Owner,
            MembershipRole::Admin,
            MembershipRole::Manager,
        ]);
    }

    public function configure(User $user, Organization $organization): bool
    {
        return $user->hasActiveRole($organization, [
            MembershipRole::Owner,
            MembershipRole::Admin,
            MembershipRole::Manager,
        ]);
    }
}
