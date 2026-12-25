<?php

namespace App\Http\Controllers;

use App\Models\Organization;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class OrganizationController extends Controller
{
    public function show(Request $request, Organization $organization): Response
    {
        $this->authorize('view', $organization);

        return Inertia::render('Organizations/Show', [
            'organization' => [
                'id' => $organization->id,
                'name' => $organization->name,
                'slug' => $organization->slug,
            ],
            'role' => $request->user()->roleIn($organization)?->value,
            'standards' => $organization->activeStandards()
                ->orderBy('name')
                ->get(['standards.id', 'standards.code', 'standards.name', 'standards.title']),
        ]);
    }
}
