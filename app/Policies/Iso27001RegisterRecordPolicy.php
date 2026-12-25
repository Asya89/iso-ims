<?php

namespace App\Policies;

use App\Enums\Iso27001\RegisterRecordStatus;
use App\Enums\MembershipRole;
use App\Models\Iso27001RegisterRecord;
use App\Models\Organization;
use App\Models\User;

class Iso27001RegisterRecordPolicy
{
    public function viewAny(User $user, Organization $organization): bool
    {
        return $user->hasActiveMembership($organization);
    }

    public function view(User $user, Iso27001RegisterRecord $record): bool
    {
        return $user->hasActiveMembership($record->organization);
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

    public function update(User $user, Iso27001RegisterRecord $record): bool
    {
        if ($record->isArchived() || $record->status === RegisterRecordStatus::Reviewed) {
            return false;
        }

        if ($user->hasActiveRole($record->organization, [
            MembershipRole::Owner,
            MembershipRole::Admin,
            MembershipRole::Manager,
        ])) {
            return true;
        }

        return $user->hasActiveRole($record->organization, [MembershipRole::Member])
            && $record->created_by === $user->id
            && $record->status === RegisterRecordStatus::Draft;
    }

    public function submit(User $user, Iso27001RegisterRecord $record): bool
    {
        return $record->status === RegisterRecordStatus::Draft && $this->update($user, $record);
    }

    public function review(User $user, Iso27001RegisterRecord $record): bool
    {
        return $record->status === RegisterRecordStatus::Submitted
            && $user->hasActiveRole($record->organization, [
                MembershipRole::Owner,
                MembershipRole::Admin,
                MembershipRole::Manager,
                MembershipRole::Auditor,
            ]);
    }

    public function archive(User $user, Iso27001RegisterRecord $record): bool
    {
        return ! $record->isArchived() && $user->hasActiveRole($record->organization, [
            MembershipRole::Owner,
            MembershipRole::Admin,
            MembershipRole::Manager,
        ]);
    }

    public function export(User $user, Iso27001RegisterRecord $record): bool
    {
        return $this->view($user, $record);
    }

    public function download(User $user, Iso27001RegisterRecord $record): bool
    {
        return $this->view($user, $record);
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
