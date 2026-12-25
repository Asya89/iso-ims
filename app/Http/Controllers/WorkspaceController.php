<?php

namespace App\Http\Controllers;

use App\Support\CurrentOrganization;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class WorkspaceController extends Controller
{
    public function documents(Request $request, CurrentOrganization $currentOrganization): Response
    {
        return $this->placeholder($request, $currentOrganization, 'Documents', 'Documents', 'view');
    }

    public function tasks(Request $request, CurrentOrganization $currentOrganization): Response
    {
        return $this->placeholder($request, $currentOrganization, 'Tasks', 'Tasks', 'view');
    }

    public function audits(Request $request, CurrentOrganization $currentOrganization): Response
    {
        return $this->placeholder($request, $currentOrganization, 'Audits', 'Audits', 'audit');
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
