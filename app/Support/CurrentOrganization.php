<?php

namespace App\Support;

use App\Models\Organization;
use App\Models\User;

class CurrentOrganization
{
    public const SESSION_KEY = 'current_organization_id';

    public function id(): ?int
    {
        $id = session(self::SESSION_KEY);

        return is_numeric($id) ? (int) $id : null;
    }

    public function get(?User $user = null): ?Organization
    {
        $user ??= auth()->user();
        $id = $this->id();

        if (! $user instanceof User || $id === null) {
            return null;
        }

        $organization = Organization::query()->find($id);

        if (! $organization || ! $user->hasActiveMembership($organization)) {
            $this->clear();

            return null;
        }

        return $organization;
    }

    public function set(Organization $organization): void
    {
        session([self::SESSION_KEY => $organization->id]);
    }

    public function clear(): void
    {
        session()->forget(self::SESSION_KEY);
    }
}
