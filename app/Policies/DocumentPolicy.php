<?php

namespace App\Policies;

use App\Enums\MembershipRole;
use App\Models\Document;
use App\Models\Organization;
use App\Models\User;

class DocumentPolicy
{
    public function viewAny(User $user, Organization $organization): bool
    {
        return $user->hasActiveMembership($organization);
    }

    public function view(User $user, Document $document): bool
    {
        return $user->hasActiveMembership($document->organization);
    }

    public function create(User $user, Organization $organization): bool
    {
        return $user->hasActiveRole($organization, [
            MembershipRole::Owner,
            MembershipRole::Admin,
            MembershipRole::Manager,
        ]);
    }

    public function update(User $user, Document $document): bool
    {
        return ! $document->isArchived() && $user->hasActiveRole($document->organization, [
            MembershipRole::Owner,
            MembershipRole::Admin,
            MembershipRole::Manager,
        ]);
    }

    public function archive(User $user, Document $document): bool
    {
        return ! $document->isArchived() && $user->hasActiveRole($document->organization, [
            MembershipRole::Owner,
            MembershipRole::Admin,
            MembershipRole::Manager,
        ]);
    }

    public function download(User $user, Document $document): bool
    {
        return $this->view($user, $document);
    }
}
