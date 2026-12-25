<?php

namespace App\Policies;

use App\Enums\Iso22000\DocumentStatus;
use App\Enums\MembershipRole;
use App\Models\Iso22000Document;
use App\Models\Organization;
use App\Models\User;
use App\Support\Iso22000DocumentService;

class Iso22000DocumentPolicy
{
    public function viewAny(User $user, Organization $organization): bool
    {
        return $user->hasActiveMembership($organization);
    }

    public function view(User $user, Iso22000Document $document): bool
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

    public function update(User $user, Iso22000Document $document): bool
    {
        return ! $document->isLocked()
            && ! $document->isObsolete()
            && $this->create($user, $document->organization);
    }

    public function submit(User $user, Iso22000Document $document): bool
    {
        return in_array($document->status, [DocumentStatus::Draft, DocumentStatus::Rejected], true)
            && $this->create($user, $document->organization);
    }

    public function decide(User $user, Iso22000Document $document): bool
    {
        if ($document->status !== DocumentStatus::Pending || ! $document->currentVersion) {
            return false;
        }

        $step = app(Iso22000DocumentService::class)->currentPendingStep($document->currentVersion);

        return $step !== null
            && $step->user_id === $user->id
            && $user->hasActiveMembership($document->organization);
    }

    public function version(User $user, Iso22000Document $document): bool
    {
        return ! $document->isObsolete()
            && $document->status !== DocumentStatus::Pending
            && $this->create($user, $document->organization);
    }

    public function obsolete(User $user, Iso22000Document $document): bool
    {
        return ! $document->isObsolete() && $this->create($user, $document->organization);
    }

    public function download(User $user, Iso22000Document $document): bool
    {
        return $this->view($user, $document);
    }
}
