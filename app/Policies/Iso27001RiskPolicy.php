<?php

namespace App\Policies;

use App\Enums\Iso27001\RiskStatus;
use App\Enums\MembershipRole;
use App\Models\Iso27001Risk;
use App\Models\Organization;
use App\Models\User;

class Iso27001RiskPolicy
{
    public function viewAny(User $user, Organization $organization): bool
    {
        return $user->hasActiveMembership($organization);
    }

    public function view(User $user, Iso27001Risk $risk): bool
    {
        return $user->hasActiveMembership($risk->organization);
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

    public function update(User $user, Iso27001Risk $risk): bool
    {
        if ($risk->isArchived() || $risk->status === RiskStatus::Reviewed) {
            return false;
        }

        if ($user->hasActiveRole($risk->organization, [
            MembershipRole::Owner,
            MembershipRole::Admin,
            MembershipRole::Manager,
        ])) {
            return true;
        }

        return $user->hasActiveRole($risk->organization, [MembershipRole::Member])
            && $risk->created_by === $user->id
            && $risk->status === RiskStatus::Draft;
    }

    public function submit(User $user, Iso27001Risk $risk): bool
    {
        return $risk->status === RiskStatus::Draft && $this->update($user, $risk);
    }

    public function review(User $user, Iso27001Risk $risk): bool
    {
        return $risk->status === RiskStatus::Submitted
            && $user->hasActiveRole($risk->organization, [
                MembershipRole::Owner,
                MembershipRole::Admin,
                MembershipRole::Manager,
                MembershipRole::Auditor,
            ]);
    }

    public function archive(User $user, Iso27001Risk $risk): bool
    {
        return ! $risk->isArchived() && $user->hasActiveRole($risk->organization, [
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
