<?php

namespace App\Policies;

use App\Enums\Iso27001\CapaStatus;
use App\Enums\MembershipRole;
use App\Models\Iso27001Capa;
use App\Models\Organization;
use App\Models\User;

class Iso27001CapaPolicy
{
    public function viewAny(User $user, Organization $organization): bool
    {
        return $user->hasActiveMembership($organization);
    }

    public function view(User $user, Iso27001Capa $capa): bool
    {
        return $user->hasActiveMembership($capa->organization);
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

    public function update(User $user, Iso27001Capa $capa): bool
    {
        return ! $capa->isClosed() && $this->create($user, $capa->organization);
    }

    public function submit(User $user, Iso27001Capa $capa): bool
    {
        return in_array($capa->status, [CapaStatus::Open, CapaStatus::InProgress, CapaStatus::Draft], true)
            && $this->update($user, $capa);
    }

    public function verify(User $user, Iso27001Capa $capa): bool
    {
        return $capa->status === CapaStatus::PendingVerification
            && blank($capa->effectiveness_verified_at)
            && $user->hasActiveRole($capa->organization, [
                MembershipRole::Owner,
                MembershipRole::Admin,
                MembershipRole::Manager,
                MembershipRole::Auditor,
            ]);
    }

    public function close(User $user, Iso27001Capa $capa): bool
    {
        return $capa->status === CapaStatus::PendingVerification
            && $capa->effectiveness_verified_at !== null
            && $user->hasActiveRole($capa->organization, [
                MembershipRole::Owner,
                MembershipRole::Admin,
                MembershipRole::Manager,
            ]);
    }
}
