<?php

namespace App\Policies;

use App\Enums\MembershipRole;
use App\Enums\TaskStatus;
use App\Models\Organization;
use App\Models\Task;
use App\Models\User;

class TaskPolicy
{
    public function viewAny(User $user, Organization $organization): bool
    {
        return $user->hasActiveMembership($organization);
    }

    public function view(User $user, Task $task): bool
    {
        return $user->hasActiveMembership($task->organization);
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

    public function update(User $user, Task $task): bool
    {
        if (in_array($task->status, [TaskStatus::Completed, TaskStatus::Cancelled], true)) {
            return false;
        }

        if ($user->hasActiveRole($task->organization, [
            MembershipRole::Owner,
            MembershipRole::Admin,
            MembershipRole::Manager,
        ])) {
            return true;
        }

        return $user->hasActiveRole($task->organization, [MembershipRole::Member])
            && in_array($user->id, [$task->responsible_user_id, $task->created_by], true);
    }

    public function complete(User $user, Task $task): bool
    {
        return $this->update($user, $task);
    }

    public function cancel(User $user, Task $task): bool
    {
        return $task->isOpen() && $user->hasActiveRole($task->organization, [
            MembershipRole::Owner,
            MembershipRole::Admin,
            MembershipRole::Manager,
        ]);
    }

    public function assign(User $user, Organization $organization): bool
    {
        return $user->hasActiveRole($organization, [
            MembershipRole::Owner,
            MembershipRole::Admin,
            MembershipRole::Manager,
        ]);
    }
}
