<?php

namespace App\Http\Controllers;

use App\Enums\Iso22000\DocumentApprovalRole;
use App\Enums\Iso22000\DocumentCategory;
use App\Enums\Iso22000\DocumentStatus;
use App\Http\Requests\DecideIso22000DocumentRequest;
use App\Http\Requests\StoreIso22000DocumentRequest;
use App\Http\Requests\StoreIso22000DocumentVersionRequest;
use App\Http\Requests\UpdateIso22000DocumentRequest;
use App\Models\Iso22000Document;
use App\Models\Iso22000DocumentApprovalStep;
use App\Models\Iso22000DocumentVersion;
use App\Models\Organization;
use App\Models\Standard;
use App\Models\User;
use App\Support\CurrentOrganization;
use App\Support\Iso22000DocumentService;
use App\Support\Iso22000DocumentStorage;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

class Iso22000DocumentController extends Controller
{
    public function index(Request $request, CurrentOrganization $currentOrganization): Response
    {
        $organization = $this->currentOrganization($request, $currentOrganization);
        $this->ensureModuleActive($organization);
        $this->authorize('viewAny', [Iso22000Document::class, $organization]);

        $documents = $organization->iso22000Documents()
            ->with(['responsibleUser:id,name', 'currentVersion'])
            ->when($request->string('q')->toString(), function ($query, string $search) {
                $query->where(function ($inner) use ($search) {
                    $inner->where('title', 'like', '%'.$search.'%')
                        ->orWhere('code', 'like', '%'.$search.'%')
                        ->orWhere('description', 'like', '%'.$search.'%');
                });
            })
            ->when($request->string('category')->toString(), fn ($query, string $category) => $query->where('category', $category))
            ->when($request->string('status')->toString(), fn ($query, string $status) => $query->where('status', $status))
            ->orderBy('code')
            ->get()
            ->map(fn (Iso22000Document $document) => $this->listItem($document));

        return Inertia::render('Iso22000/Documents/Index', [
            'organization' => $this->organizationPayload($organization),
            'documents' => $documents,
            'filters' => [
                'q' => $request->string('q')->toString(),
                'category' => $request->string('category')->toString(),
                'status' => $request->string('status')->toString(),
            ],
            'options' => $this->formOptions($organization),
            'can' => [
                'create' => $request->user()->can('create', [Iso22000Document::class, $organization]),
            ],
        ]);
    }

    public function create(Request $request, CurrentOrganization $currentOrganization): Response
    {
        $organization = $this->currentOrganization($request, $currentOrganization);
        $this->ensureModuleActive($organization);
        $this->authorize('create', [Iso22000Document::class, $organization]);

        return Inertia::render('Iso22000/Documents/Create', [
            'organization' => $this->organizationPayload($organization),
            'options' => $this->formOptions($organization),
        ]);
    }

    public function store(
        StoreIso22000DocumentRequest $request,
        CurrentOrganization $currentOrganization,
        Iso22000DocumentService $service,
    ): RedirectResponse {
        $organization = $this->currentOrganization($request, $currentOrganization);
        $this->ensureModuleActive($organization);

        $document = $service->create($organization, $request->user(), $request->validated(), $request->file('file'));

        return redirect()->route('iso22000.documents.show', $document);
    }

    public function show(
        Request $request,
        Iso22000Document $document,
        CurrentOrganization $currentOrganization,
        Iso22000DocumentService $service,
    ): Response {
        $organization = $this->currentOrganization($request, $currentOrganization);
        $this->ensureDocumentAccess($document, $organization);
        $this->authorize('view', $document);

        $document->load([
            'responsibleUser:id,name',
            'currentVersion',
            'versions.uploader:id,name',
            'versions.approvalSteps.user:id,name',
            'revisions.changer:id,name',
        ]);

        $currentStep = $document->currentVersion
            ? $service->currentPendingStep($document->currentVersion)
            : null;

        return Inertia::render('Iso22000/Documents/Show', [
            'organization' => $this->organizationPayload($organization),
            'document' => $this->detailPayload($document, $currentStep),
            'can' => [
                'update' => $request->user()->can('update', $document),
                'submit' => $request->user()->can('submit', $document),
                'decide' => $request->user()->can('decide', $document),
                'version' => $request->user()->can('version', $document),
                'obsolete' => $request->user()->can('obsolete', $document),
                'download' => $request->user()->can('download', $document),
            ],
        ]);
    }

    public function edit(Request $request, Iso22000Document $document, CurrentOrganization $currentOrganization): Response
    {
        $organization = $this->currentOrganization($request, $currentOrganization);
        $this->ensureDocumentAccess($document, $organization);
        $this->authorize('update', $document);

        $document->load(['currentVersion.approvalSteps']);

        return Inertia::render('Iso22000/Documents/Edit', [
            'organization' => $this->organizationPayload($organization),
            'document' => [
                'id' => $document->id,
                'title' => $document->title,
                'code' => $document->code,
                'description' => $document->description,
                'category' => $document->category->value,
                'responsible_user_id' => $document->responsible_user_id,
                'reviewer_ids' => $document->currentVersion?->approvalSteps
                    ->where('role', DocumentApprovalRole::Reviewer)
                    ->pluck('user_id')
                    ->values() ?? [],
                'approver_ids' => $document->currentVersion?->approvalSteps
                    ->where('role', DocumentApprovalRole::Approver)
                    ->pluck('user_id')
                    ->values() ?? [],
            ],
            'options' => $this->formOptions($organization),
        ]);
    }

    public function update(
        UpdateIso22000DocumentRequest $request,
        Iso22000Document $document,
        CurrentOrganization $currentOrganization,
        Iso22000DocumentService $service,
    ): RedirectResponse {
        $organization = $this->currentOrganization($request, $currentOrganization);
        $this->ensureDocumentAccess($document, $organization);
        $service->update($document, $request->user(), $request->validated());

        return redirect()->route('iso22000.documents.show', $document);
    }

    public function storeVersion(
        StoreIso22000DocumentVersionRequest $request,
        Iso22000Document $document,
        CurrentOrganization $currentOrganization,
        Iso22000DocumentService $service,
    ): RedirectResponse {
        $organization = $this->currentOrganization($request, $currentOrganization);
        $this->ensureDocumentAccess($document, $organization);
        $service->storeVersion($document, $request->user(), $request->file('file'), $request->input('change_summary'));

        return redirect()->route('iso22000.documents.show', $document);
    }

    public function submit(
        Request $request,
        Iso22000Document $document,
        CurrentOrganization $currentOrganization,
        Iso22000DocumentService $service,
    ): RedirectResponse {
        $organization = $this->currentOrganization($request, $currentOrganization);
        $this->ensureDocumentAccess($document, $organization);
        $this->authorize('submit', $document);
        $service->submit($document, $request->user());

        return redirect()->route('iso22000.documents.show', $document);
    }

    public function decide(
        DecideIso22000DocumentRequest $request,
        Iso22000Document $document,
        CurrentOrganization $currentOrganization,
        Iso22000DocumentService $service,
    ): RedirectResponse {
        $organization = $this->currentOrganization($request, $currentOrganization);
        $this->ensureDocumentAccess($document, $organization);
        $service->decide($document, $request->user(), $request->validated());

        return redirect()->route('iso22000.documents.show', $document);
    }

    public function obsolete(
        Request $request,
        Iso22000Document $document,
        CurrentOrganization $currentOrganization,
        Iso22000DocumentService $service,
    ): RedirectResponse {
        $organization = $this->currentOrganization($request, $currentOrganization);
        $this->ensureDocumentAccess($document, $organization);
        $this->authorize('obsolete', $document);
        $service->markObsolete($document, $request->user());

        return redirect()->route('iso22000.documents.show', $document);
    }

    public function download(
        Request $request,
        Iso22000Document $document,
        Iso22000DocumentVersion $version,
        CurrentOrganization $currentOrganization,
        Iso22000DocumentStorage $storage,
    ): StreamedResponse {
        $organization = $this->currentOrganization($request, $currentOrganization);
        $this->ensureDocumentAccess($document, $organization);
        $this->authorize('download', $document);
        abort_unless($version->iso22000_document_id === $document->id, 404);

        return $storage->download($version);
    }

    private function currentOrganization(Request $request, CurrentOrganization $currentOrganization): Organization
    {
        $organization = $currentOrganization->get($request->user());
        abort_unless($organization !== null, 403);

        return $organization;
    }

    private function ensureModuleActive(Organization $organization): void
    {
        $standard = Standard::query()->where('code', 'ISO_22000')->first();
        abort_unless($standard && $organization->hasActiveStandard($standard), 403);
    }

    private function ensureDocumentAccess(Iso22000Document $document, Organization $organization): void
    {
        abort_unless($document->organization_id === $organization->id, 404);
        $this->ensureModuleActive($organization);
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
            'statuses' => collect(DocumentStatus::cases())->map(fn (DocumentStatus $status) => $status->value),
            'members' => $organization->users()
                ->wherePivot('status', 'active')
                ->orderBy('name')
                ->get(['users.id', 'users.name'])
                ->map(fn (User $user) => [
                    'id' => $user->id,
                    'name' => $user->name,
                ]),
            'max_file_kb' => Iso22000DocumentStorage::MAX_KILOBYTES,
            'allowed_extensions' => Iso22000DocumentStorage::allowedExtensions(),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function listItem(Iso22000Document $document): array
    {
        return [
            'id' => $document->id,
            'title' => $document->title,
            'code' => $document->code,
            'category' => $document->category->value,
            'status' => $document->status->value,
            'responsible_user' => $document->responsibleUser?->name,
            'current_version' => $document->currentVersion?->version_number,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function detailPayload(Iso22000Document $document, ?Iso22000DocumentApprovalStep $currentStep): array
    {
        return [
            'id' => $document->id,
            'title' => $document->title,
            'code' => $document->code,
            'description' => $document->description,
            'category' => $document->category->value,
            'status' => $document->status->value,
            'responsible_user' => $document->responsibleUser?->name,
            'revision' => $document->current_revision,
            'legacy_document_id' => $document->legacy_document_id,
            'current_step' => $currentStep ? [
                'id' => $currentStep->id,
                'role' => $currentStep->role->value,
                'sequence' => $currentStep->sequence,
                'user' => $currentStep->user?->name,
            ] : null,
            'versions' => $document->versions->map(fn (Iso22000DocumentVersion $version) => [
                'id' => $version->id,
                'version_number' => $version->version_number,
                'original_filename' => $version->original_filename,
                'file_size' => $version->file_size,
                'status' => $version->status->value,
                'locked' => $version->locked,
                'change_summary' => $version->change_summary,
                'uploaded_by' => $version->uploader?->name,
                'uploaded_at' => $version->uploaded_at?->toDayDateTimeString(),
                'approval_steps' => $version->approvalSteps->map(fn (Iso22000DocumentApprovalStep $step) => [
                    'id' => $step->id,
                    'role' => $step->role->value,
                    'sequence' => $step->sequence,
                    'user' => $step->user?->name,
                    'decision' => $step->decision->value,
                    'comments' => $step->comments,
                    'decided_at' => $step->decided_at?->toDayDateTimeString(),
                ]),
            ]),
            'revisions' => $document->revisions->map(fn ($revision) => [
                'revision_number' => $revision->revision_number,
                'status' => $revision->status->value,
                'change_summary' => $revision->change_summary,
                'changed_by' => $revision->changer?->name,
                'created_at' => $revision->created_at?->toDayDateTimeString(),
            ]),
        ];
    }
}
