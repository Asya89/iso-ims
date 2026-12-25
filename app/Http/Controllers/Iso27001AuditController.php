<?php

namespace App\Http\Controllers;

use App\Enums\Iso27001\AuditChecklistResult;
use App\Enums\Iso27001\AuditFindingClassification;
use App\Enums\Iso27001\AuditFindingStatus;
use App\Enums\Iso27001\AuditProgramStatus;
use App\Enums\Iso27001\AuditStatus;
use App\Http\Requests\ReportIso27001AuditRequest;
use App\Http\Requests\StoreIso27001AuditFindingRequest;
use App\Http\Requests\StoreIso27001AuditProgramRequest;
use App\Http\Requests\StoreIso27001AuditRequest;
use App\Http\Requests\UpdateIso27001AuditChecklistItemRequest;
use App\Http\Requests\UpdateIso27001AuditFindingRequest;
use App\Http\Requests\UpdateIso27001AuditRequest;
use App\Models\Iso27001Audit;
use App\Models\Iso27001AuditChecklistItem;
use App\Models\Iso27001AuditFinding;
use App\Models\Iso27001AuditProgram;
use App\Models\Organization;
use App\Models\Standard;
use App\Models\User;
use App\Support\CurrentOrganization;
use App\Support\Iso27001AuditChecklistLocalizer;
use App\Support\Iso27001AuditService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class Iso27001AuditController extends Controller
{
    public function index(Request $request, CurrentOrganization $currentOrganization): Response
    {
        $organization = $this->currentOrganization($request, $currentOrganization);
        $this->ensureModuleActive($organization);
        $this->authorize('viewAny', [Iso27001Audit::class, $organization]);

        $programs = $organization->iso27001AuditPrograms()
            ->withCount('audits')
            ->orderByDesc('year')
            ->get()
            ->map(fn (Iso27001AuditProgram $program) => [
                'id' => $program->id,
                'year' => $program->year,
                'title' => $program->title,
                'status' => $program->status->value,
                'audits_count' => $program->audits_count,
            ]);

        $audits = $organization->iso27001Audits()
            ->with(['auditor:id,name', 'responsibleUser:id,name', 'program:id,year,title'])
            ->when($request->string('status')->toString(), fn ($query, string $status) => $query->where('status', $status))
            ->latest('id')
            ->get()
            ->map(fn (Iso27001Audit $audit) => $this->listItem($audit));

        return Inertia::render('Iso27001/Audits/Index', [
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
                'create' => $request->user()->can('create', [Iso27001Audit::class, $organization]),
            ],
        ]);
    }

    public function createProgram(Request $request, CurrentOrganization $currentOrganization): Response
    {
        $organization = $this->currentOrganization($request, $currentOrganization);
        $this->ensureModuleActive($organization);
        $this->authorize('create', [Iso27001Audit::class, $organization]);

        return Inertia::render('Iso27001/Audits/CreateProgram', [
            'organization' => $this->organizationPayload($organization),
            'options' => [
                'statuses' => collect(AuditProgramStatus::cases())->map(fn (AuditProgramStatus $status) => $status->value),
            ],
        ]);
    }

    public function storeProgram(
        StoreIso27001AuditProgramRequest $request,
        CurrentOrganization $currentOrganization,
        Iso27001AuditService $service,
    ): RedirectResponse {
        $organization = $this->currentOrganization($request, $currentOrganization);
        $this->ensureModuleActive($organization);
        $service->createProgram($organization, $request->user(), $request->validated());

        return redirect()->route('iso27001.audits.index');
    }

    public function create(Request $request, CurrentOrganization $currentOrganization): Response
    {
        $organization = $this->currentOrganization($request, $currentOrganization);
        $this->ensureModuleActive($organization);
        $this->authorize('create', [Iso27001Audit::class, $organization]);

        return Inertia::render('Iso27001/Audits/Create', [
            'organization' => $this->organizationPayload($organization),
            'options' => $this->formOptions($organization),
        ]);
    }

    public function store(
        StoreIso27001AuditRequest $request,
        CurrentOrganization $currentOrganization,
        Iso27001AuditService $service,
    ): RedirectResponse {
        $organization = $this->currentOrganization($request, $currentOrganization);
        $this->ensureModuleActive($organization);

        $audit = $service->create($organization, $request->user(), $request->validated());

        return redirect()->route('iso27001.audits.show', $audit);
    }

    public function show(Request $request, Iso27001Audit $audit, CurrentOrganization $currentOrganization): Response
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
            'findings.checklistItem:id,question,clause_reference,annex_a_reference',
        ]);

        return Inertia::render('Iso27001/Audits/Show', [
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

    public function edit(Request $request, Iso27001Audit $audit, CurrentOrganization $currentOrganization): Response
    {
        $organization = $this->currentOrganization($request, $currentOrganization);
        $this->ensureAuditAccess($audit, $organization);
        $this->authorize('update', $audit);

        return Inertia::render('Iso27001/Audits/Edit', [
            'organization' => $this->organizationPayload($organization),
            'audit' => $this->formPayload($audit),
            'options' => $this->formOptions($organization),
        ]);
    }

    public function update(
        UpdateIso27001AuditRequest $request,
        Iso27001Audit $audit,
        CurrentOrganization $currentOrganization,
        Iso27001AuditService $service,
    ): RedirectResponse {
        $organization = $this->currentOrganization($request, $currentOrganization);
        $this->ensureAuditAccess($audit, $organization);
        $service->update($audit, $request->validated());

        return redirect()->route('iso27001.audits.show', $audit);
    }

    public function updateChecklistItem(
        UpdateIso27001AuditChecklistItemRequest $request,
        Iso27001Audit $audit,
        Iso27001AuditChecklistItem $item,
        CurrentOrganization $currentOrganization,
        Iso27001AuditService $service,
    ): RedirectResponse {
        $organization = $this->currentOrganization($request, $currentOrganization);
        $this->ensureAuditAccess($audit, $organization);
        abort_unless($item->iso27001_audit_id === $audit->id, 404);
        $service->updateChecklistItem($item, $request->validated());

        return redirect()->route('iso27001.audits.show', $audit);
    }

    public function storeFinding(
        StoreIso27001AuditFindingRequest $request,
        Iso27001Audit $audit,
        CurrentOrganization $currentOrganization,
        Iso27001AuditService $service,
    ): RedirectResponse {
        $organization = $this->currentOrganization($request, $currentOrganization);
        $this->ensureAuditAccess($audit, $organization);
        $service->addFinding($audit, $request->user(), $request->validated());

        return redirect()->route('iso27001.audits.show', $audit);
    }

    public function updateFinding(
        UpdateIso27001AuditFindingRequest $request,
        Iso27001Audit $audit,
        Iso27001AuditFinding $finding,
        CurrentOrganization $currentOrganization,
        Iso27001AuditService $service,
    ): RedirectResponse {
        $organization = $this->currentOrganization($request, $currentOrganization);
        $this->ensureAuditAccess($audit, $organization);
        abort_unless($finding->iso27001_audit_id === $audit->id, 404);
        $service->updateFinding($finding, $request->validated());

        return redirect()->route('iso27001.audits.show', $audit);
    }

    public function report(
        ReportIso27001AuditRequest $request,
        Iso27001Audit $audit,
        CurrentOrganization $currentOrganization,
        Iso27001AuditService $service,
    ): RedirectResponse {
        $organization = $this->currentOrganization($request, $currentOrganization);
        $this->ensureAuditAccess($audit, $organization);
        $service->report($audit, $request->validated());

        return redirect()->route('iso27001.audits.show', $audit);
    }

    public function close(
        Request $request,
        Iso27001Audit $audit,
        CurrentOrganization $currentOrganization,
        Iso27001AuditService $service,
    ): RedirectResponse {
        $organization = $this->currentOrganization($request, $currentOrganization);
        $this->ensureAuditAccess($audit, $organization);
        $this->authorize('close', $audit);
        $service->close($audit);

        return redirect()->route('iso27001.audits.show', $audit);
    }

    private function currentOrganization(Request $request, CurrentOrganization $currentOrganization): Organization
    {
        $organization = $currentOrganization->get($request->user());
        abort_unless($organization !== null, 403);

        return $organization;
    }

    private function ensureModuleActive(Organization $organization): void
    {
        $standard = Standard::query()->where('code', 'ISO_IEC_27001')->first();
        abort_unless($standard && $organization->hasActiveStandard($standard), 403);
    }

    private function ensureAuditAccess(Iso27001Audit $audit, Organization $organization): void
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
            'programs' => $organization->iso27001AuditPrograms()
                ->orderByDesc('year')
                ->get(['id', 'year', 'title'])
                ->map(fn (Iso27001AuditProgram $program) => [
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
    private function listItem(Iso27001Audit $audit): array
    {
        return [
            'id' => $audit->id,
            'title' => $audit->title,
            'status' => $audit->status->value,
            'planned_start' => $audit->planned_start?->toDateString(),
            'auditor' => $audit->auditor?->name,
            'responsible_user' => $audit->responsibleUser?->name,
            'program' => $audit->program ? $audit->program->year.' · '.$audit->program->title : null,
            'soa_reference' => $audit->soa_reference,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function formPayload(Iso27001Audit $audit): array
    {
        return [
            'id' => $audit->id,
            'iso27001_audit_program_id' => $audit->iso27001_audit_program_id,
            'title' => $audit->title,
            'scope' => $audit->scope,
            'criteria' => $audit->criteria,
            'annex_a_references' => $audit->annex_a_references,
            'soa_reference' => $audit->soa_reference,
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
    private function detailPayload(Iso27001Audit $audit): array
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
            'checklist_items' => $audit->checklistItems->map(fn (Iso27001AuditChecklistItem $item) => [
                'id' => $item->id,
                'clause_reference' => $item->clause_reference,
                'annex_a_reference' => $item->annex_a_reference,
                'soa_reference' => $item->soa_reference,
                'question' => Iso27001AuditChecklistLocalizer::question($item->question),
                'result' => $item->result->value,
                'evidence' => $item->evidence,
                'notes' => $item->notes,
            ]),
            'findings' => $audit->findings->map(fn (Iso27001AuditFinding $finding) => [
                'id' => $finding->id,
                'iso27001_audit_checklist_item_id' => $finding->iso27001_audit_checklist_item_id,
                'classification' => $finding->classification->value,
                'description' => $finding->description,
                'evidence' => $finding->evidence,
                'annex_a_reference' => $finding->annex_a_reference,
                'soa_reference' => $finding->soa_reference,
                'responsible_user_id' => $finding->responsible_user_id,
                'responsible_user' => $finding->responsibleUser?->name,
                'follow_up' => $finding->follow_up,
                'status' => $finding->status->value,
                'iso27001_capa_id' => $finding->iso27001_capa_id,
                'checklist_question' => Iso27001AuditChecklistLocalizer::question($finding->checklistItem?->question),
                'clause_reference' => $finding->checklistItem?->clause_reference,
            ]),
        ];
    }
}
