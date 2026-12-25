<?php

namespace App\Http\Controllers;

use App\Enums\MembershipRole;
use App\Enums\MembershipStatus;
use App\Enums\OrganizationStatus;
use App\Http\Requests\StoreOrganizationRequest;
use App\Models\Organization;
use App\Models\OrganizationMembership;
use App\Support\CurrentOrganization;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Inertia\Response;

class OrganizationSelectionController extends Controller
{
    public function index(Request $request): Response
    {
        $organizations = $request->user()
            ->activeOrganizations()
            ->orderBy('name')
            ->get()
            ->map(fn (Organization $organization) => [
                'id' => $organization->id,
                'name' => $organization->name,
                'slug' => $organization->slug,
                'role' => $organization->pivot->role,
            ]);

        return Inertia::render('Organizations/Select', [
            'organizations' => $organizations,
        ]);
    }

    public function store(StoreOrganizationRequest $request, CurrentOrganization $currentOrganization): RedirectResponse
    {
        $organization = DB::transaction(function () use ($request) {
            $organization = Organization::query()->create([
                'name' => $request->string('name')->toString(),
                'slug' => $this->uniqueSlug($request->string('name')->toString()),
                'status' => OrganizationStatus::Active,
            ]);

            OrganizationMembership::query()->create([
                'organization_id' => $organization->id,
                'user_id' => $request->user()->id,
                'role' => MembershipRole::Owner,
                'status' => MembershipStatus::Active,
            ]);

            return $organization;
        });

        $currentOrganization->set($organization);

        return redirect()->route('dashboard');
    }

    public function select(Request $request, Organization $organization, CurrentOrganization $currentOrganization): RedirectResponse
    {
        $this->authorize('view', $organization);

        $currentOrganization->set($organization);

        return redirect()->route('dashboard');
    }

    private function uniqueSlug(string $name): string
    {
        $base = Str::slug($name) ?: 'organization';
        $slug = $base;
        $suffix = 1;

        while (Organization::query()->where('slug', $slug)->exists()) {
            $slug = $base.'-'.$suffix;
            $suffix++;
        }

        return $slug;
    }
}
