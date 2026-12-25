<?php

namespace App\Http\Controllers;

use App\Models\Document;
use App\Models\DocumentVersion;
use App\Models\Organization;
use App\Models\Standard;
use App\Support\CurrentOrganization;
use App\Support\DocumentStorage;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

class DocumentController extends Controller
{
    public function index(Request $request, CurrentOrganization $currentOrganization): Response
    {
        $organization = $this->currentOrganization($request, $currentOrganization);
        $this->authorize('view', $organization);

        return Inertia::render('Documents/Index', [
            'organization' => $this->organizationPayload($organization),
            'modules' => $organization->activeStandards()
                ->orderBy('name')
                ->get(['standards.code', 'standards.name'])
                ->map(fn ($standard) => [
                    'code' => $standard->code,
                    'name' => $standard->name,
                ]),
        ]);
    }

    public function show(Request $request, Document $document, CurrentOrganization $currentOrganization): Response
    {
        $organization = $this->currentOrganization($request, $currentOrganization);
        $this->ensureDocumentBelongsToOrganization($document, $organization);
        $this->authorize('view', $document);

        $document->load(['responsibleUser:id,name', 'standards:id,code,name', 'versions.uploader:id,name']);

        return Inertia::render('Documents/Show', [
            'organization' => $this->organizationPayload($organization),
            'document' => $this->detailPayload($document),
            'can' => [
                'download' => $request->user()->can('download', $document),
            ],
        ]);
    }

    public function download(
        Request $request,
        Document $document,
        DocumentVersion $version,
        CurrentOrganization $currentOrganization,
        DocumentStorage $storage,
    ): StreamedResponse {
        $organization = $this->currentOrganization($request, $currentOrganization);
        $this->ensureDocumentBelongsToOrganization($document, $organization);
        $this->authorize('download', $document);

        abort_unless($version->document_id === $document->id, 404);

        return $storage->download($version);
    }

    private function currentOrganization(Request $request, CurrentOrganization $currentOrganization): Organization
    {
        $organization = $currentOrganization->get($request->user());

        abort_unless($organization !== null, 403);

        return $organization;
    }

    private function ensureDocumentBelongsToOrganization(Document $document, Organization $organization): void
    {
        abort_unless($document->organization_id === $organization->id, 404);
    }

    /**
     * @return array{id: int, name: string}
     */
    private function organizationPayload(Organization $organization): array
    {
        return [
            'id' => $organization->id,
            'name' => $organization->name,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function detailPayload(Document $document): array
    {
        return [
            'id' => $document->id,
            'title' => $document->title,
            'code' => $document->code,
            'description' => $document->description,
            'category' => $document->category->value,
            'status' => $document->status->value,
            'responsible_user' => $document->responsibleUser?->name,
            'standards' => $document->standards->map(fn (Standard $standard) => [
                'id' => $standard->id,
                'code' => $standard->code,
                'name' => $standard->name,
            ]),
            'versions' => $document->versions->map(fn (DocumentVersion $version) => [
                'id' => $version->id,
                'version_number' => $version->version_number,
                'original_filename' => $version->original_filename,
                'file_size' => $version->file_size,
                'uploaded_by' => $version->uploader?->name,
                'uploaded_at' => $version->uploaded_at?->toDayDateTimeString(),
            ]),
        ];
    }
}
