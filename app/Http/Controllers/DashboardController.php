<?php

namespace App\Http\Controllers;

use App\Support\CurrentOrganization;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class DashboardController extends Controller
{
    public function __invoke(Request $request, CurrentOrganization $currentOrganization): Response
    {
        $organization = $currentOrganization->get($request->user());

        abort_unless($organization !== null, 403);

        $this->authorize('view', $organization);

        $standards = $organization->activeStandards()
            ->orderBy('name')
            ->get(['standards.id', 'standards.code', 'standards.name', 'standards.title']);

        return Inertia::render('Dashboard', [
            'organization' => [
                'id' => $organization->id,
                'name' => $organization->name,
                'slug' => $organization->slug,
            ],
            'role' => $request->user()->roleIn($organization)?->value,
            'standards' => $standards,
            'stats' => [
                'members' => $organization->activeMemberships()->count(),
                'activeModules' => $standards->count(),
            ],
            'can' => [
                'update' => $request->user()->can('update', $organization),
                'manageMembers' => $request->user()->can('manageMembers', $organization),
                'manageModules' => $request->user()->can('manageModules', $organization),
                'audit' => $request->user()->can('audit', $organization),
                'settings' => $request->user()->can('viewSettings', $organization),
            ],
        ]);
    }
}
