<?php

namespace App\Http\Controllers;

use App\Enums\Iso22000\AuditChecklistArea;
use App\Enums\Iso22000\AuditChecklistResult;
use App\Enums\Iso22000\AuditFindingClassification;
use App\Enums\Iso22000\AuditFindingStatus;
use App\Enums\Iso22000\AuditProgramStatus;
use App\Enums\Iso22000\AuditStatus;
use App\Http\Requests\ReportIso22000AuditRequest;
use App\Http\Requests\StoreIso22000AuditFindingRequest;
use App\Http\Requests\StoreIso22000AuditProgramRequest;
use App\Http\Requests\StoreIso22000AuditRequest;
use App\Http\Requests\UpdateIso22000AuditChecklistItemRequest;
use App\Http\Requests\UpdateIso22000AuditFindingRequest;
use App\Http\Requests\UpdateIso22000AuditRequest;
use App\Models\Iso22000Audit;
use App\Models\Iso22000AuditChecklistItem;
use App\Models\Iso22000AuditFinding;
use App\Models\Iso22000AuditProgram;
use App\Models\Organization;
use App\Models\Standard;
use App\Models\User;
use App\Support\CurrentOrganization;
use App\Support\Iso22000AuditChecklistLocalizer;
use App\Support\Iso22000AuditService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class Iso22000AuditController extends Controller
{
    public function index(Request $request, CurrentOrganization $currentOrganization): Response
    {
        $organization = $this->currentOrganization($request, $currentOrganization);
        $this->ensureModuleActive($organization);
        $this->authorize('viewAny', [Iso22000Audit::class, $organization]);

        $programs = $organization->iso22000AuditPrograms()
            ->withCount('audits')
            ->orderByDesc('year')
            ->get()
            ->map(fn (Iso22000AuditProgram $program) => [
                'id' => $program->id,
                'year' => $program->year,
                'title' => $program->title,
                'status' => $program->status->value,
                'audits_count' => $program->audits_count,
            ]);

        $audits = $organization->iso22000Audits()
            ->with(['auditor:id,name', 'responsibleUser:id,name', 'program:id,year,title'])
            ->when($request->string('status')->toString(), fn ($query, string $status) => $query->where('status', $status))
            ->latest('id')
            ->get()
            ->map(fn (Iso22000Audit $audit) => $this->listItem($audit));

        return Inertia::render('Iso22000/Audits/Index', [
            'organization' => $this->organizationPayload($organization),
            'programs' => $programs,
            'audits' => $audits,
            'filters' => [
                'status' => $request->string('status')->toString(),
            ],
            'options' => [
                'statuses' => collect(AuditStatus::cases())->map(fn (AuditStatus $status) => $status->value),
            ],
            'can' => [
                'create' => $request->user()->can('create', [Iso22000Audit::class, $organization]),
            ],
        ]);
    }

    public function createProgram(Request $request, CurrentOrganization $currentOrganization): Response
    {
        $organization = $this->currentOrganization($request, $currentOrganization);
        $this->ensureModuleActive($organization);
        $this->authorize('create', [Iso22000Audit::class, $organization]);

        return Inertia::render('Iso22000/Audits/CreateProgram', [
            'organization' => $this->organizationPayload($organization),
            'options' => [
                'statuses' => collect(AuditProgramStatus::cases())->map(fn (AuditProgramStatus $status) => $status->value),
            ],
        ]);
    }

    public function storeProgram(
        StoreIso22000AuditProgramRequest $request,
        CurrentOrganization $currentOrganization,
        Iso22000AuditService $service,
    ): RedirectResponse {
        $organization = $this->currentOrganization($request, $currentOrganization);
        $this->ensureModuleActive($organization);
        $service->createProgram($organization, $request->user(), $request->validated());

        return redirect()->route('iso22000.audits.index');
    }

    public function create(Request $request, CurrentOrganization $currentOrganization): Response
    {
        $organization = $this->currentOrganization($request, $currentOrganization);
        $this->ensureModuleActive($organization);
        $this->authorize('create', [Iso22000Audit::class, $organization]);

        return Inertia::render('Iso22000/Audits/Create', [
            'organization' => $this->organizationPayload($organization),
            'options' => $this->formOptions($organization),
        ]);
    }

    public function store(
        StoreIso22000AuditRequest $request,
        CurrentOrganization $currentOrganization,
        Iso22000AuditService $service,
    ): RedirectResponse {
        $organization = $this->currentOrganization($request, $currentOrganization);
        $this->ensureModuleActive($organization);

        $audit = $service->create($organization, $request->user(), $request->validated());

        return redirect()->route('iso22000.audits.show', $audit);
    }

    public function show(Request $request, Iso22000Audit $audit, CurrentOrganization $currentOrganization): Response
    {
        $organization = $this->currentOrganization($request, $currentOrganization);
        $this->ensureAuditAccess($audit, $organization);
        $this->authorize('view', $audit);

        $audit->load([
            'program:id,year,title,status',
            'auditor:id,name',
            'responsibleUser:id,name',
            'creator:id,name',
            'checklistItems',
            'findings.responsibleUser:id,name',
            'findings.checklistItem:id,question,area',
        ]);

        return Inertia::render('Iso22000/Audits/Show', [
            'organization' => $this->organizationPayload($organization),
            'audit' => $this->detailPayload($audit),
            'options' => [
                'members' => $this->members($organization),
                'results' => collect(AuditChecklistResult::cases())->map(fn (AuditChecklistResult $result) => $result->value),
                'classifications' => collect(AuditFindingClassification::cases())->map(fn (AuditFindingClassification $classification) => $classification->value),
                'finding_statuses' => collect(AuditFindingStatus::cases())->map(fn (AuditFindingStatus $status) => $status->value),
            ],
            'can' => [
                'update' => $request->user()->can('update', $audit),
                'conduct' => $request->user()->can('conduct', $audit),
                'report' => $request->user()->can('report', $audit),
                'close' => $request->user()->can('close', $audit),
            ],
        ]);
    }

    public function edit(Request $request, Iso22000Audit $audit, CurrentOrganization $currentOrganization): Response
    {
        $organization = $this->currentOrganization($request, $currentOrganization);
        $this->ensureAuditAccess($audit, $organization);
        $this->authorize('update', $audit);

        return Inertia::render('Iso22000/Audits/Edit', [
            'organization' => $this->organizationPayload($organization),
            'audit' => $this->formPayload($audit),
            'options' => $this->formOptions($organization),
        ]);
    }

    public function update(
        UpdateIso22000AuditRequest $request,
        Iso22000Audit $audit,
        CurrentOrganization $currentOrganization,
        Iso22000AuditService $service,
    ): RedirectResponse {
        $organization = $this->currentOrganization($request, $currentOrganization);
        $this->ensureAuditAccess($audit, $organization);
        $service->update($audit, $request->validated());

        return redirect()->route('iso22000.audits.show', $audit);
    }

    public function updateChecklistItem(
        UpdateIso22000AuditChecklistItemRequest $request,
        Iso22000Audit $audit,
        Iso22000AuditChecklistItem $item,
        CurrentOrganization $currentOrganization,
        Iso22000AuditService $service,
    ): RedirectResponse {
        $organization = $this->currentOrganization($request, $currentOrganization);
        $this->ensureAuditAccess($audit, $organization);
        abort_unless($item->iso22000_audit_id === $audit->id, 404);
        $service->updateChecklistItem($item, $request->validated());

        return redirect()->route('iso22000.audits.show', $audit);
    }

    public function storeFinding(
        StoreIso22000AuditFindingRequest $request,
        Iso22000Audit $audit,
        CurrentOrganization $currentOrganization,
        Iso22000AuditService $service,
    ): RedirectResponse {
        $organization = $this->currentOrganization($request, $currentOrganization);
        $this->ensureAuditAccess($audit, $organization);
        $service->addFinding($audit, $request->user(), $request->validated());

        return redirect()->route('iso22000.audits.show', $audit);
    }

    public function updateFinding(
        UpdateIso22000AuditFindingRequest $request,
        Iso22000Audit $audit,
        Iso22000AuditFinding $finding,
        CurrentOrganization $currentOrganization,
        Iso22000AuditService $service,
    ): RedirectResponse {
        $organization = $this->currentOrganization($request, $currentOrganization);
        $this->ensureAuditAccess($audit, $organization);
        abort_unless($finding->iso22000_audit_id === $audit->id, 404);
        $service->updateFinding($finding, $request->validated());

        return redirect()->route('iso22000.audits.show', $audit);
    }

    public function report(
        ReportIso22000AuditRequest $request,
        Iso22000Audit $audit,
        CurrentOrganization $currentOrganization,
        Iso22000AuditService $service,
    ): RedirectResponse {
        $organization = $this->currentOrganization($request, $currentOrganization);
        $this->ensureAuditAccess($audit, $organization);
        $service->report($audit, $request->validated());

        return redirect()->route('iso22000.audits.show', $audit);
    }

    public function close(
        Request $request,
        Iso22000Audit $audit,
        CurrentOrganization $currentOrganization,
        Iso22000AuditService $service,
    ): RedirectResponse {
        $organization = $this->currentOrganization($request, $currentOrganization);
        $this->ensureAuditAccess($audit, $organization);
        $this->authorize('close', $audit);
        $service->close($audit);

        return redirect()->route('iso22000.audits.show', $audit);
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

    private function ensureAuditAccess(Iso22000Audit $audit, Organization $organization): void
    {
        abort_unless($audit->organization_id === $organization->id, 404);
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
            'members' => $this->members($organization),
            'programs' => $organization->iso22000AuditPrograms()
                ->orderByDesc('year')
                ->get(['id', 'year', 'title'])
                ->map(fn (Iso22000AuditProgram $program) => [
                    'id' => $program->id,
                    'year' => $program->year,
                    'title' => $program->title,
                ]),
            'statuses' => [AuditStatus::Draft->value, AuditStatus::Planned->value],
        ];
    }

    /**
     * @return list<array{id: int, name: string}>
     */
    private function members(Organization $organization): array
    {
        return $organization->users()
            ->wherePivot('status', 'active')
            ->orderBy('name')
            ->get(['users.id', 'users.name'])
            ->map(fn (User $user) => [
                'id' => $user->id,
                'name' => $user->name,
            ])
            ->all();
    }

    /**
     * @return array<string, mixed>
     */
    private function listItem(Iso22000Audit $audit): array
    {
        return [
            'id' => $audit->id,
            'title' => $audit->title,
            'status' => $audit->status->value,
            'planned_start' => $audit->planned_start?->toDateString(),
            'auditor' => $audit->auditor?->name,
            'responsible_user' => $audit->responsibleUser?->name,
            'program' => $audit->program ? $audit->program->year.' · '.$audit->program->title : null,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function formPayload(Iso22000Audit $audit): array
    {
        return [
            'id' => $audit->id,
            'iso22000_audit_program_id' => $audit->iso22000_audit_program_id,
            'title' => $audit->title,
            'scope' => $audit->scope,
            'criteria' => $audit->criteria,
            'planned_start' => $audit->planned_start?->toDateString(),
            'planned_end' => $audit->planned_end?->toDateString(),
            'auditor_user_id' => $audit->auditor_user_id,
            'responsible_user_id' => $audit->responsible_user_id,
            'status' => $audit->status->value,
            'report_summary' => $audit->report_summary,
            'follow_up' => $audit->follow_up,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function detailPayload(Iso22000Audit $audit): array
    {
        return [
            ...$this->formPayload($audit),
            'program' => $audit->program ? [
                'id' => $audit->program->id,
                'year' => $audit->program->year,
                'title' => $audit->program->title,
                'status' => $audit->program->status->value,
            ] : null,
            'auditor' => $audit->auditor?->name,
            'responsible_user' => $audit->responsibleUser?->name,
            'creator' => $audit->creator?->name,
            'checklist_items' => $audit->checklistItems->map(fn (Iso22000AuditChecklistItem $item) => [
                'id' => $item->id,
                'area' => $item->area->value,
                'process_name' => Iso22000AuditChecklistLocalizer::processName($item->process_name),
                'question' => Iso22000AuditChecklistLocalizer::question($item->question),
                'result' => $item->result->value,
                'evidence' => $item->evidence,
                'notes' => $item->notes,
            ]),
            'findings' => $audit->findings->map(fn (Iso22000AuditFinding $finding) => [
                'id' => $finding->id,
                'iso22000_audit_checklist_item_id' => $finding->iso22000_audit_checklist_item_id,
                'classification' => $finding->classification->value,
                'description' => $finding->description,
                'evidence' => $finding->evidence,
                'responsible_user_id' => $finding->responsible_user_id,
                'responsible_user' => $finding->responsibleUser?->name,
                'follow_up' => $finding->follow_up,
                'status' => $finding->status->value,
                'iso22000_capa_id' => $finding->iso22000_capa_id,
                'checklist_question' => Iso22000AuditChecklistLocalizer::question($finding->checklistItem?->question),
                'checklist_area' => $finding->checklistItem?->area?->value,
            ]),
            'areas' => collect(AuditChecklistArea::cases())->map(fn (AuditChecklistArea $area) => $area->value),
        ];
    }
}
