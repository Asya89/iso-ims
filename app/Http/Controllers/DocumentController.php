<?php

namespace App\Http\Controllers;

use App\Enums\DocumentCategory;
use App\Enums\DocumentStatus;
use App\Http\Requests\StoreDocumentRequest;
use App\Http\Requests\StoreDocumentVersionRequest;
use App\Http\Requests\UpdateDocumentRequest;
use App\Models\Document;
use App\Models\DocumentVersion;
use App\Models\Organization;
use App\Models\Standard;
use App\Models\User;
use App\Support\CurrentOrganization;
use App\Support\DocumentStorage;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

class DocumentController extends Controller
{
    public function index(Request $request, CurrentOrganization $currentOrganization): Response
    {
        $organization = $this->currentOrganization($request, $currentOrganization);
        $this->authorize('view', $organization);

        $documents = $organization->documents()
            ->with(['responsibleUser:id,name', 'standards:id,code,name', 'versions' => fn ($query) => $query->limit(1)])
            ->when($request->string('q')->toString(), function ($query, string $search) {
                $query->where(function ($inner) use ($search) {
                    $inner->where('title', 'like', '%'.$search.'%')
                        ->orWhere('code', 'like', '%'.$search.'%')
                        ->orWhere('description', 'like', '%'.$search.'%');
                });
            })
            ->when($request->string('category')->toString(), fn ($query, string $category) => $query->where('category', $category))
            ->when($request->string('status')->toString(), fn ($query, string $status) => $query->where('status', $status))
            ->when($request->integer('standard_id'), function ($query, int $standardId) {
                $query->whereHas('standards', fn ($standards) => $standards->where('standards.id', $standardId));
            })
            ->orderBy('code')
            ->get()
            ->map(fn (Document $document) => $this->listItem($document));

        return Inertia::render('Documents/Index', [
            'organization' => $this->organizationPayload($organization),
            'documents' => $documents,
            'filters' => [
                'q' => $request->string('q')->toString(),
                'category' => $request->string('category')->toString(),
                'status' => $request->string('status')->toString(),
                'standard_id' => $request->integer('standard_id') ?: '',
            ],
            'options' => $this->formOptions($organization),
            'can' => [
                'create' => $request->user()->can('create', [Document::class, $organization]),
            ],
        ]);
    }

    public function create(Request $request, CurrentOrganization $currentOrganization): Response
    {
        $organization = $this->currentOrganization($request, $currentOrganization);
        $this->authorize('create', [Document::class, $organization]);

        return Inertia::render('Documents/Create', [
            'organization' => $this->organizationPayload($organization),
            'options' => $this->formOptions($organization),
        ]);
    }

    public function store(StoreDocumentRequest $request, CurrentOrganization $currentOrganization, DocumentStorage $storage): RedirectResponse
    {
        $organization = $this->currentOrganization($request, $currentOrganization);

        $document = DB::transaction(function () use ($request, $organization, $storage) {
            $document = $organization->documents()->create([
                'title' => $request->string('title')->toString(),
                'code' => $request->string('code')->toString(),
                'description' => $request->input('description'),
                'category' => $request->string('category')->toString(),
                'status' => DocumentStatus::Active,
                'responsible_user_id' => $request->integer('responsible_user_id'),
                'created_by' => $request->user()->id,
            ]);

            $document->standards()->sync($request->input('standard_ids', []));
            $storage->storeVersion($document, $request->file('file'), $request->user());

            return $document;
        });

        return redirect()->route('documents.show', $document);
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
                'update' => $request->user()->can('update', $document),
                'archive' => $request->user()->can('archive', $document),
                'download' => $request->user()->can('download', $document),
            ],
        ]);
    }

    public function edit(Request $request, Document $document, CurrentOrganization $currentOrganization): Response
    {
        $organization = $this->currentOrganization($request, $currentOrganization);
        $this->ensureDocumentBelongsToOrganization($document, $organization);
        $this->authorize('update', $document);

        $document->load('standards:id');

        return Inertia::render('Documents/Edit', [
            'organization' => $this->organizationPayload($organization),
            'document' => [
                'id' => $document->id,
                'title' => $document->title,
                'code' => $document->code,
                'description' => $document->description,
                'category' => $document->category->value,
                'responsible_user_id' => $document->responsible_user_id,
                'standard_ids' => $document->standards->pluck('id'),
            ],
            'options' => $this->formOptions($organization),
        ]);
    }

    public function update(UpdateDocumentRequest $request, Document $document, CurrentOrganization $currentOrganization): RedirectResponse
    {
        $organization = $this->currentOrganization($request, $currentOrganization);
        $this->ensureDocumentBelongsToOrganization($document, $organization);

        $document->update([
            'title' => $request->string('title')->toString(),
            'code' => $request->string('code')->toString(),
            'description' => $request->input('description'),
            'category' => $request->string('category')->toString(),
            'responsible_user_id' => $request->integer('responsible_user_id'),
        ]);

        $document->standards()->sync($request->input('standard_ids', []));

        return redirect()->route('documents.show', $document);
    }

    public function archive(Request $request, Document $document, CurrentOrganization $currentOrganization): RedirectResponse
    {
        $organization = $this->currentOrganization($request, $currentOrganization);
        $this->ensureDocumentBelongsToOrganization($document, $organization);
        $this->authorize('archive', $document);

        $document->update(['status' => DocumentStatus::Archived]);

        return redirect()->route('documents.show', $document);
    }

    public function storeVersion(
        StoreDocumentVersionRequest $request,
        Document $document,
        CurrentOrganization $currentOrganization,
        DocumentStorage $storage,
    ): RedirectResponse {
        $organization = $this->currentOrganization($request, $currentOrganization);
        $this->ensureDocumentBelongsToOrganization($document, $organization);

        $storage->storeVersion($document, $request->file('file'), $request->user());

        return redirect()->route('documents.show', $document);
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
    private function formOptions(Organization $organization): array
    {
        return [
            'categories' => collect(DocumentCategory::cases())->map(fn (DocumentCategory $category) => [
                'value' => $category->value,
                'label' => str_replace('_', ' ', $category->value),
            ]),
            'statuses' => collect(DocumentStatus::cases())->map(fn (DocumentStatus $status) => [
                'value' => $status->value,
                'label' => $status->value,
            ]),
            'members' => $organization->users()
                ->wherePivot('status', 'active')
                ->orderBy('name')
                ->get(['users.id', 'users.name'])
                ->map(fn (User $user) => [
                    'id' => $user->id,
                    'name' => $user->name,
                ]),
            'standards' => Standard::query()
                ->whereIn('code', ['ISO_22000', 'ISO_IEC_27001'])
                ->orderBy('name')
                ->get(['id', 'code', 'name']),
            'max_file_kb' => DocumentStorage::MAX_KILOBYTES,
            'allowed_extensions' => DocumentStorage::allowedExtensions(),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function listItem(Document $document): array
    {
        $currentVersion = $document->versions->first();

        return [
            'id' => $document->id,
            'title' => $document->title,
            'code' => $document->code,
            'category' => $document->category->value,
            'status' => $document->status->value,
            'responsible_user' => $document->responsibleUser?->name,
            'standards' => $document->standards->map(fn (Standard $standard) => $standard->name)->values(),
            'current_version' => $currentVersion?->version_number,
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
