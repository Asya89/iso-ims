<?php

namespace App\Http\Controllers;

use App\Enums\Iso27001\CapaSource;
use App\Enums\Iso27001\CapaStatus;
use App\Http\Requests\CloseIso27001CapaRequest;
use App\Http\Requests\StoreIso27001CapaRequest;
use App\Http\Requests\UpdateIso27001CapaRequest;
use App\Http\Requests\VerifyIso27001CapaRequest;
use App\Models\Iso27001AuditFinding;
use App\Models\Iso27001Capa;
use App\Models\Iso27001Risk;
use App\Models\Organization;
use App\Models\Standard;
use App\Models\User;
use App\Support\CurrentOrganization;
use App\Support\Iso27001CapaService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class Iso27001CapaController extends Controller
{
    public function index(Request $request, CurrentOrganization $currentOrganization): Response
    {
        $organization = $this->currentOrganization($request, $currentOrganization);
        $this->ensureModuleActive($organization);
        $this->authorize('viewAny', [Iso27001Capa::class, $organization]);

        $capas = $organization->iso27001Capas()
            ->with('responsibleUser:id,name')
            ->when($request->string('status')->toString(), fn ($query, string $status) => $query->where('status', $status))
            ->when($request->string('source')->toString(), fn ($query, string $source) => $query->where('source', $source))
            ->when($request->boolean('overdue'), function ($query) {
                $query->whereNotNull('deadline')
                    ->whereDate('deadline', '<', now()->toDateString())
                    ->where('status', '!=', CapaStatus::Closed->value);
            })
            ->latest('id')
            ->get()
            ->map(fn (Iso27001Capa $capa) => $this->listItem($capa));

        return Inertia::render('Iso27001/Capa/Index', [
            'organization' => $this->organizationPayload($organization),
            'capas' => $capas,
            'filters' => [
                'status' => $request->string('status')->toString(),
                'source' => $request->string('source')->toString(),
                'overdue' => $request->boolean('overdue'),
            ],
            'options' => [
                'statuses' => collect(CapaStatus::cases())->map(fn (CapaStatus $status) => $status->value),
                'sources' => collect(CapaSource::cases())->map(fn (CapaSource $source) => $source->value),
            ],
            'can' => [
                'create' => $request->user()->can('create', [Iso27001Capa::class, $organization]),
            ],
        ]);
    }

    public function create(Request $request, CurrentOrganization $currentOrganization): Response
    {
        $organization = $this->currentOrganization($request, $currentOrganization);
        $this->ensureModuleActive($organization);
        $this->authorize('create', [Iso27001Capa::class, $organization]);

        $finding = null;
        if ($request->integer('finding_id')) {
            $finding = Iso27001AuditFinding::query()
                ->whereKey($request->integer('finding_id'))
                ->whereHas('audit', fn ($query) => $query->where('organization_id', $organization->id))
                ->first();
        }

        return Inertia::render('Iso27001/Capa/Create', [
            'organization' => $this->organizationPayload($organization),
            'options' => $this->formOptions($organization),
            'prefill' => $finding ? [
                'source' => 'audit',
                'iso27001_audit_finding_id' => $finding->id,
                'description' => $finding->description,
                'evidence' => $finding->evidence,
            ] : null,
        ]);
    }

    public function store(
        StoreIso27001CapaRequest $request,
        CurrentOrganization $currentOrganization,
        Iso27001CapaService $service,
    ): RedirectResponse {
        $organization = $this->currentOrganization($request, $currentOrganization);
        $this->ensureModuleActive($organization);

        $capa = $service->create($organization, $request->user(), $request->validated());

        return redirect()->route('iso27001.capa.show', $capa);
    }

    public function show(Request $request, Iso27001Capa $capa, CurrentOrganization $currentOrganization): Response
    {
        $organization = $this->currentOrganization($request, $currentOrganization);
        $this->ensureCapaAccess($capa, $organization);
        $this->authorize('view', $capa);

        $capa->load([
            'responsibleUser:id,name',
            'creator:id,name',
            'verifier:id,name',
            'closer:id,name',
            'finding:id,description,iso27001_audit_id',
            'risk:id,asset_name,threat',
            'reviews.changer:id,name',
        ]);

        return Inertia::render('Iso27001/Capa/Show', [
            'organization' => $this->organizationPayload($organization),
            'capa' => $this->detailPayload($capa),
            'can' => [
                'update' => $request->user()->can('update', $capa),
                'submit' => $request->user()->can('submit', $capa),
                'verify' => $request->user()->can('verify', $capa),
                'close' => $request->user()->can('close', $capa),
            ],
        ]);
    }

    public function edit(Request $request, Iso27001Capa $capa, CurrentOrganization $currentOrganization): Response
    {
        $organization = $this->currentOrganization($request, $currentOrganization);
        $this->ensureCapaAccess($capa, $organization);
        $this->authorize('update', $capa);

        return Inertia::render('Iso27001/Capa/Edit', [
            'organization' => $this->organizationPayload($organization),
            'capa' => $this->formPayload($capa),
            'options' => $this->formOptions($organization, $capa),
        ]);
    }

    public function update(
        UpdateIso27001CapaRequest $request,
        Iso27001Capa $capa,
        CurrentOrganization $currentOrganization,
        Iso27001CapaService $service,
    ): RedirectResponse {
        $organization = $this->currentOrganization($request, $currentOrganization);
        $this->ensureCapaAccess($capa, $organization);
        $service->update($capa, $request->user(), $request->validated());

        return redirect()->route('iso27001.capa.show', $capa);
    }

    public function submit(
        Request $request,
        Iso27001Capa $capa,
        CurrentOrganization $currentOrganization,
        Iso27001CapaService $service,
    ): RedirectResponse {
        $organization = $this->currentOrganization($request, $currentOrganization);
        $this->ensureCapaAccess($capa, $organization);
        $this->authorize('submit', $capa);
        $service->submitForVerification($capa, $request->user());

        return redirect()->route('iso27001.capa.show', $capa);
    }

    public function verify(
        VerifyIso27001CapaRequest $request,
        Iso27001Capa $capa,
        CurrentOrganization $currentOrganization,
        Iso27001CapaService $service,
    ): RedirectResponse {
        $organization = $this->currentOrganization($request, $currentOrganization);
        $this->ensureCapaAccess($capa, $organization);
        $service->verify($capa, $request->user(), $request->validated());

        return redirect()->route('iso27001.capa.show', $capa);
    }

    public function close(
        CloseIso27001CapaRequest $request,
        Iso27001Capa $capa,
        CurrentOrganization $currentOrganization,
        Iso27001CapaService $service,
    ): RedirectResponse {
        $organization = $this->currentOrganization($request, $currentOrganization);
        $this->ensureCapaAccess($capa, $organization);
        $service->close($capa, $request->user(), $request->validated());

        return redirect()->route('iso27001.capa.show', $capa);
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

    private function ensureCapaAccess(Iso27001Capa $capa, Organization $organization): void
    {
        abort_unless($capa->organization_id === $organization->id, 404);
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
    private function formOptions(Organization $organization, ?Iso27001Capa $capa = null): array
    {
        return [
            'members' => $this->members($organization),
            'sources' => collect(CapaSource::cases())->map(fn (CapaSource $source) => $source->value),
            'findings' => Iso27001AuditFinding::query()
                ->whereHas('audit', fn ($query) => $query->where('organization_id', $organization->id))
                ->where(function ($query) use ($capa) {
                    $query->whereNull('iso27001_capa_id');
                    if ($capa?->iso27001_audit_finding_id) {
                        $query->orWhere('id', $capa->iso27001_audit_finding_id);
                    }
                })
                ->latest('id')
                ->get(['id', 'description', 'classification'])
                ->map(fn (Iso27001AuditFinding $finding) => [
                    'id' => $finding->id,
                    'label' => '#'.$finding->id.' · '.$finding->classification->value.' · '.$finding->description,
                ]),
            'risks' => $organization->iso27001Risks()
                ->latest('id')
                ->get(['id', 'asset_name', 'threat'])
                ->map(fn (Iso27001Risk $risk) => [
                    'id' => $risk->id,
                    'label' => $risk->asset_name.' · '.$risk->threat,
                ]),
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
    private function listItem(Iso27001Capa $capa): array
    {
        return [
            'id' => $capa->id,
            'source' => $capa->source->value,
            'description' => $capa->description,
            'status' => $capa->status->value,
            'deadline' => $capa->deadline?->toDateString(),
            'overdue' => $capa->isOverdue(),
            'responsible_user' => $capa->responsibleUser?->name,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function formPayload(Iso27001Capa $capa): array
    {
        return [
            'id' => $capa->id,
            'source' => $capa->source->value,
            'iso27001_audit_finding_id' => $capa->iso27001_audit_finding_id,
            'iso27001_risk_id' => $capa->iso27001_risk_id,
            'description' => $capa->description,
            'evidence' => $capa->evidence,
            'immediate_correction' => $capa->immediate_correction,
            'containment' => $capa->containment,
            'root_cause' => $capa->root_cause,
            'corrective_action_plan' => $capa->corrective_action_plan,
            'responsible_user_id' => $capa->responsible_user_id,
            'deadline' => $capa->deadline?->toDateString(),
            'implementation_evidence' => $capa->implementation_evidence,
            'status' => $capa->status->value,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function detailPayload(Iso27001Capa $capa): array
    {
        return [
            ...$this->formPayload($capa),
            'responsible_user' => $capa->responsibleUser?->name,
            'creator' => $capa->creator?->name,
            'effectiveness_verification' => $capa->effectiveness_verification,
            'effectiveness_verified_by' => $capa->verifier?->name,
            'effectiveness_verified_at' => $capa->effectiveness_verified_at?->toDayDateTimeString(),
            'closure_notes' => $capa->closure_notes,
            'closed_by' => $capa->closer?->name,
            'closed_at' => $capa->closed_at?->toDayDateTimeString(),
            'overdue' => $capa->isOverdue(),
            'revision' => $capa->current_revision,
            'finding' => $capa->finding ? [
                'id' => $capa->finding->id,
                'description' => $capa->finding->description,
                'audit_id' => $capa->finding->iso27001_audit_id,
            ] : null,
            'risk' => $capa->risk ? [
                'id' => $capa->risk->id,
                'label' => $capa->risk->asset_name.' · '.$capa->risk->threat,
            ] : null,
            'reviews' => $capa->reviews->map(fn ($review) => [
                'revision_number' => $review->revision_number,
                'status' => $review->status->value,
                'change_summary' => $review->change_summary,
                'changed_by' => $review->changer?->name,
                'created_at' => $review->created_at?->toDayDateTimeString(),
            ]),
        ];
    }
}
