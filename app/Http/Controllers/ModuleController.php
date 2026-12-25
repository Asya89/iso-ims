<?php

namespace App\Http\Controllers;

use App\Models\Standard;
use App\Support\CurrentOrganization;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class ModuleController extends Controller
{
    public function index(Request $request, CurrentOrganization $currentOrganization): Response
    {
        $organization = $currentOrganization->get($request->user());

        abort_unless($organization !== null, 403);

        $this->authorize('view', $organization);

        $activations = $organization->organizationStandards()
            ->get()
            ->keyBy('standard_id');

        $standards = Standard::query()
            ->orderBy('name')
            ->get()
            ->map(function (Standard $standard) use ($activations) {
                $activation = $activations->get($standard->id);

                return [
                    'id' => $standard->id,
                    'code' => $standard->code,
                    'name' => $standard->name,
                    'title' => $standard->title,
                    'description' => $standard->description,
                    'status' => $activation?->status?->value ?? 'inactive',
                    'activated_at' => $activation?->activated_at?->toIso8601String(),
                ];
            });

        return Inertia::render('Modules/Index', [
            'organization' => [
                'id' => $organization->id,
                'name' => $organization->name,
            ],
            'standards' => $standards,
            'can' => [
                'manage' => $request->user()->can('manageModules', $organization),
            ],
        ]);
    }

    public function show(Request $request, Standard $standard, CurrentOrganization $currentOrganization): Response
    {
        $organization = $currentOrganization->get($request->user());

        abort_unless($organization !== null, 403);

        $this->authorize('view', $organization);

        return Inertia::render('Modules/Show', [
            'organization' => [
                'id' => $organization->id,
                'name' => $organization->name,
            ],
            'standard' => [
                'id' => $standard->id,
                'code' => $standard->code,
                'name' => $standard->name,
                'title' => $standard->title,
                'description' => $standard->description,
            ],
        ]);
    }

    public function activate(Request $request, Standard $standard, CurrentOrganization $currentOrganization): RedirectResponse
    {
        $organization = $currentOrganization->get($request->user());

        abort_unless($organization !== null, 403);

        $this->authorize('manageModules', $organization);

        $organization->activateStandard($standard);

        return redirect()->route('modules.index');
    }

    public function deactivate(Request $request, Standard $standard, CurrentOrganization $currentOrganization): RedirectResponse
    {
        $organization = $currentOrganization->get($request->user());

        abort_unless($organization !== null, 403);

        $this->authorize('manageModules', $organization);

        $organization->deactivateStandard($standard);

        return redirect()->route('modules.index');
    }
}
