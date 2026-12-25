<?php

namespace App\Http\Controllers;

use App\Support\CurrentOrganization;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class WorkspaceController extends Controller
{
    public function audits(Request $request, CurrentOrganization $currentOrganization): Response
    {
        $organization = $currentOrganization->get($request->user());

        abort_unless($organization !== null, 403);

        $this->authorize('audit', $organization);

        return Inertia::render('Audits', [
            'organization' => [
                'id' => $organization->id,
                'name' => $organization->name,
            ],
            'modules' => $organization->activeStandards()
                ->orderBy('name')
                ->get(['standards.code', 'standards.name'])
                ->map(fn ($standard) => [
                    'code' => $standard->code,
                    'name' => $standard->name,
                ]),
        ]);
    }

    public function settings(Request $request, CurrentOrganization $currentOrganization): Response
    {
        return $this->placeholder($request, $currentOrganization, 'Settings', 'Settings', 'viewSettings');
    }

    private function placeholder(
        Request $request,
        CurrentOrganization $currentOrganization,
        string $component,
        string $title,
        string $ability,
    ): Response {
        $organization = $currentOrganization->get($request->user());

        abort_unless($organization !== null, 403);

        $this->authorize($ability, $organization);

        return Inertia::render($component, [
            'organization' => [
                'id' => $organization->id,
                'name' => $organization->name,
            ],
            'title' => $title,
        ]);
    }
}
