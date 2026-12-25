<?php

namespace App\Policies;

use App\Enums\MembershipRole;
use App\Models\Iso22000Audit;
use App\Models\Organization;
use App\Models\User;

class Iso22000AuditPolicy
{
    public function viewAny(User $user, Organization $organization): bool
    {
        return $user->hasActiveMembership($organization);
    }

    public function view(User $user, Iso22000Audit $audit): bool
    {
        return $user->hasActiveMembership($audit->organization);
    }

    public function create(User $user, Organization $organization): bool
    {
        return $user->hasActiveRole($organization, [
            MembershipRole::Owner,
            MembershipRole::Admin,
            MembershipRole::Manager,
            MembershipRole::Auditor,
        ]);
    }

    public function update(User $user, Iso22000Audit $audit): bool
    {
        return ! $audit->isClosed() && $this->create($user, $audit->organization);
    }

    public function conduct(User $user, Iso22000Audit $audit): bool
    {
        return ! $audit->isClosed() && $this->create($user, $audit->organization);
    }

    public function report(User $user, Iso22000Audit $audit): bool
    {
        return ! $audit->isClosed() && $this->create($user, $audit->organization);
    }

    public function close(User $user, Iso22000Audit $audit): bool
    {
        return ! $audit->isClosed() && $this->create($user, $audit->organization);
    }
}
