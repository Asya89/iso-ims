<?php

namespace App\Http\Controllers;

use App\Enums\Iso22000\CapaSource;
use App\Enums\Iso22000\CapaStatus;
use App\Http\Requests\CloseIso22000CapaRequest;
use App\Http\Requests\StoreIso22000CapaRequest;
use App\Http\Requests\UpdateIso22000CapaRequest;
use App\Http\Requests\VerifyIso22000CapaRequest;
use App\Models\Iso22000AuditFinding;
use App\Models\Iso22000Capa;
use App\Models\Iso22000Hazard;
use App\Models\Organization;
use App\Models\Standard;
use App\Models\User;
use App\Support\CurrentOrganization;
use App\Support\Iso22000CapaService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class Iso22000CapaController extends Controller
{
    public function index(Request $request, CurrentOrganization $currentOrganization): Response
    {
        $organization = $this->currentOrganization($request, $currentOrganization);
        $this->ensureModuleActive($organization);
        $this->authorize('viewAny', [Iso22000Capa::class, $organization]);

        $capas = $organization->iso22000Capas()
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
            ->map(fn (Iso22000Capa $capa) => $this->listItem($capa));

        return Inertia::render('Iso22000/Capa/Index', [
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
                'create' => $request->user()->can('create', [Iso22000Capa::class, $organization]),
            ],
        ]);
    }

    public function create(Request $request, CurrentOrganization $currentOrganization): Response
    {
        $organization = $this->currentOrganization($request, $currentOrganization);
        $this->ensureModuleActive($organization);
        $this->authorize('create', [Iso22000Capa::class, $organization]);

        $finding = null;
        if ($request->integer('finding_id')) {
            $finding = Iso22000AuditFinding::query()
                ->whereKey($request->integer('finding_id'))
                ->whereHas('audit', fn ($query) => $query->where('organization_id', $organization->id))
                ->first();
        }

        return Inertia::render('Iso22000/Capa/Create', [
            'organization' => $this->organizationPayload($organization),
            'options' => $this->formOptions($organization),
            'prefill' => $finding ? [
                'source' => 'audit',
                'iso22000_audit_finding_id' => $finding->id,
                'description' => $finding->description,
                'evidence' => $finding->evidence,
            ] : null,
        ]);
    }

    public function store(
        StoreIso22000CapaRequest $request,
        CurrentOrganization $currentOrganization,
        Iso22000CapaService $service,
    ): RedirectResponse {
        $organization = $this->currentOrganization($request, $currentOrganization);
        $this->ensureModuleActive($organization);

        $capa = $service->create($organization, $request->user(), $request->validated());

        return redirect()->route('iso22000.capa.show', $capa);
    }

    public function show(Request $request, Iso22000Capa $capa, CurrentOrganization $currentOrganization): Response
    {
        $organization = $this->currentOrganization($request, $currentOrganization);
        $this->ensureCapaAccess($capa, $organization);
        $this->authorize('view', $capa);

        $capa->load([
            'responsibleUser:id,name',
            'creator:id,name',
            'verifier:id,name',
            'closer:id,name',
            'finding:id,description,iso22000_audit_id',
            'hazard:id,hazard_name',
            'reviews.changer:id,name',
        ]);

        return Inertia::render('Iso22000/Capa/Show', [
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

    public function edit(Request $request, Iso22000Capa $capa, CurrentOrganization $currentOrganization): Response
    {
        $organization = $this->currentOrganization($request, $currentOrganization);
        $this->ensureCapaAccess($capa, $organization);
        $this->authorize('update', $capa);

        return Inertia::render('Iso22000/Capa/Edit', [
            'organization' => $this->organizationPayload($organization),
            'capa' => $this->formPayload($capa),
            'options' => $this->formOptions($organization, $capa),
        ]);
    }

    public function update(
        UpdateIso22000CapaRequest $request,
        Iso22000Capa $capa,
        CurrentOrganization $currentOrganization,
        Iso22000CapaService $service,
    ): RedirectResponse {
        $organization = $this->currentOrganization($request, $currentOrganization);
        $this->ensureCapaAccess($capa, $organization);
        $service->update($capa, $request->user(), $request->validated());

        return redirect()->route('iso22000.capa.show', $capa);
    }

    public function submit(
        Request $request,
        Iso22000Capa $capa,
        CurrentOrganization $currentOrganization,
        Iso22000CapaService $service,
    ): RedirectResponse {
        $organization = $this->currentOrganization($request, $currentOrganization);
        $this->ensureCapaAccess($capa, $organization);
        $this->authorize('submit', $capa);
        $service->submitForVerification($capa, $request->user());

        return redirect()->route('iso22000.capa.show', $capa);
    }

    public function verify(
        VerifyIso22000CapaRequest $request,
        Iso22000Capa $capa,
        CurrentOrganization $currentOrganization,
        Iso22000CapaService $service,
    ): RedirectResponse {
        $organization = $this->currentOrganization($request, $currentOrganization);
        $this->ensureCapaAccess($capa, $organization);
        $service->verify($capa, $request->user(), $request->validated());

        return redirect()->route('iso22000.capa.show', $capa);
    }

    public function close(
        CloseIso22000CapaRequest $request,
        Iso22000Capa $capa,
        CurrentOrganization $currentOrganization,
        Iso22000CapaService $service,
    ): RedirectResponse {
        $organization = $this->currentOrganization($request, $currentOrganization);
        $this->ensureCapaAccess($capa, $organization);
        $service->close($capa, $request->user(), $request->validated());

        return redirect()->route('iso22000.capa.show', $capa);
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

    private function ensureCapaAccess(Iso22000Capa $capa, Organization $organization): void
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
    private function formOptions(Organization $organization, ?Iso22000Capa $capa = null): array
    {
        return [
            'members' => $this->members($organization),
            'sources' => collect(CapaSource::cases())->map(fn (CapaSource $source) => $source->value),
            'findings' => Iso22000AuditFinding::query()
                ->whereHas('audit', fn ($query) => $query->where('organization_id', $organization->id))
                ->where(function ($query) use ($capa) {
                    $query->whereNull('iso22000_capa_id');
                    if ($capa?->iso22000_audit_finding_id) {
                        $query->orWhere('id', $capa->iso22000_audit_finding_id);
                    }
                })
                ->latest('id')
                ->get(['id', 'description', 'classification'])
                ->map(fn (Iso22000AuditFinding $finding) => [
                    'id' => $finding->id,
                    'label' => '#'.$finding->id.' · '.$finding->classification->value.' · '.$finding->description,
                ]),
            'hazards' => $organization->iso22000Hazards()
                ->latest('id')
                ->get(['id', 'hazard_name'])
                ->map(fn (Iso22000Hazard $hazard) => [
                    'id' => $hazard->id,
                    'label' => $hazard->hazard_name,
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
    private function listItem(Iso22000Capa $capa): array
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
    private function formPayload(Iso22000Capa $capa): array
    {
        return [
            'id' => $capa->id,
            'source' => $capa->source->value,
            'iso22000_audit_finding_id' => $capa->iso22000_audit_finding_id,
            'iso22000_hazard_id' => $capa->iso22000_hazard_id,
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
    private function detailPayload(Iso22000Capa $capa): array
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
                'audit_id' => $capa->finding->iso22000_audit_id,
            ] : null,
            'hazard' => $capa->hazard ? [
                'id' => $capa->hazard->id,
                'hazard_name' => $capa->hazard->hazard_name,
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
