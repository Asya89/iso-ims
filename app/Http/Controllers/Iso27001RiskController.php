<?php

namespace App\Http\Controllers;

use App\Enums\Iso27001\CiaImpact;
use App\Enums\Iso27001\RiskStatus;
use App\Http\Requests\StoreIso27001RiskRequest;
use App\Http\Requests\UpdateIso27001RiskCriteriaRequest;
use App\Http\Requests\UpdateIso27001RiskRequest;
use App\Models\Iso27001Risk;
use App\Models\Organization;
use App\Models\Standard;
use App\Models\User;
use App\Support\CurrentOrganization;
use App\Support\Iso27001RiskCriteriaService;
use App\Support\Iso27001RiskService;
use App\Support\ScaleLocalizer;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class Iso27001RiskController extends Controller
{
    public function index(Request $request, CurrentOrganization $currentOrganization): Response
    {
        $organization = $this->currentOrganization($request, $currentOrganization);
        $this->ensureModuleActive($organization);
        $this->authorize('viewAny', [Iso27001Risk::class, $organization]);

        $risks = $organization->iso27001Risks()
            ->with('riskOwner:id,name')
            ->when($request->string('status')->toString(), fn ($query, string $status) => $query->where('status', $status))
            ->when($request->integer('risk_owner_id'), fn ($query, int $userId) => $query->where('risk_owner_id', $userId))
            ->latest('id')
            ->get()
            ->map(fn (Iso27001Risk $risk) => $this->listItem($risk));

        return Inertia::render('Iso27001/Risks/Index', [
            'organization' => $this->organizationPayload($organization),
            'risks' => $risks,
            'filters' => [
                'status' => $request->string('status')->toString(),
                'risk_owner_id' => $request->integer('risk_owner_id') ?: '',
            ],
            'options' => [
                'statuses' => collect(RiskStatus::cases())->map(fn (RiskStatus $status) => $status->value),
                'members' => $this->members($organization),
            ],
            'can' => [
                'create' => $request->user()->can('create', [Iso27001Risk::class, $organization]),
                'configure' => $request->user()->can('configure', [Iso27001Risk::class, $organization]),
            ],
        ]);
    }

    public function criteria(
        Request $request,
        CurrentOrganization $currentOrganization,
        Iso27001RiskCriteriaService $criteria,
    ): Response {
        $organization = $this->currentOrganization($request, $currentOrganization);
        $this->ensureModuleActive($organization);
        $this->authorize('viewAny', [Iso27001Risk::class, $organization]);

        $record = $criteria->forOrganization($organization);

        return Inertia::render('Iso27001/Risks/Criteria', [
            'organization' => $this->organizationPayload($organization),
            'criteria' => [
                'methodology_name' => $record->methodology_name,
                'methodology_description' => $record->methodology_description,
                'likelihood_scale' => $record->likelihood_scale,
                'consequence_scale' => $record->consequence_scale,
                'cia_scale' => $record->cia_scale,
                'acceptance_criteria' => $record->acceptance_criteria,
            ],
            'can' => [
                'configure' => $request->user()->can('configure', [Iso27001Risk::class, $organization]),
            ],
        ]);
    }

    public function updateCriteria(
        UpdateIso27001RiskCriteriaRequest $request,
        CurrentOrganization $currentOrganization,
        Iso27001RiskCriteriaService $criteria,
    ): RedirectResponse {
        $organization = $this->currentOrganization($request, $currentOrganization);
        $this->ensureModuleActive($organization);
        $criteria->update($organization, $request->user(), $request->validated());

        return redirect()->route('iso27001.risks.criteria');
    }

    public function create(
        Request $request,
        CurrentOrganization $currentOrganization,
        Iso27001RiskCriteriaService $criteria,
    ): Response {
        $organization = $this->currentOrganization($request, $currentOrganization);
        $this->ensureModuleActive($organization);
        $this->authorize('create', [Iso27001Risk::class, $organization]);

        return Inertia::render('Iso27001/Risks/Create', [
            'organization' => $this->organizationPayload($organization),
            'options' => $this->formOptions($organization, $criteria),
        ]);
    }

    public function store(
        StoreIso27001RiskRequest $request,
        CurrentOrganization $currentOrganization,
        Iso27001RiskService $service,
    ): RedirectResponse {
        $organization = $this->currentOrganization($request, $currentOrganization);
        $this->ensureModuleActive($organization);

        $risk = $service->create($organization, $request->user(), $request->validated());

        return redirect()->route('iso27001.risks.show', $risk);
    }

    public function show(Request $request, Iso27001Risk $risk, CurrentOrganization $currentOrganization): Response
    {
        $organization = $this->currentOrganization($request, $currentOrganization);
        $this->ensureRiskAccess($risk, $organization);
        $this->authorize('view', $risk);

        $risk->load(['riskOwner:id,name', 'creator:id,name', 'reviewer:id,name', 'reviews.changer:id,name']);

        return Inertia::render('Iso27001/Risks/Show', [
            'organization' => $this->organizationPayload($organization),
            'risk' => $this->detailPayload($risk),
            'can' => [
                'update' => $request->user()->can('update', $risk),
                'submit' => $request->user()->can('submit', $risk),
                'review' => $request->user()->can('review', $risk),
                'archive' => $request->user()->can('archive', $risk),
            ],
        ]);
    }

    public function edit(
        Request $request,
        Iso27001Risk $risk,
        CurrentOrganization $currentOrganization,
        Iso27001RiskCriteriaService $criteria,
    ): Response {
        $organization = $this->currentOrganization($request, $currentOrganization);
        $this->ensureRiskAccess($risk, $organization);
        $this->authorize('update', $risk);

        return Inertia::render('Iso27001/Risks/Edit', [
            'organization' => $this->organizationPayload($organization),
            'risk' => $this->formPayload($risk),
            'options' => $this->formOptions($organization, $criteria),
        ]);
    }

    public function update(
        UpdateIso27001RiskRequest $request,
        Iso27001Risk $risk,
        CurrentOrganization $currentOrganization,
        Iso27001RiskService $service,
    ): RedirectResponse {
        $organization = $this->currentOrganization($request, $currentOrganization);
        $this->ensureRiskAccess($risk, $organization);
        $service->update($risk, $request->user(), $request->validated());

        return redirect()->route('iso27001.risks.show', $risk);
    }

    public function submit(
        Request $request,
        Iso27001Risk $risk,
        CurrentOrganization $currentOrganization,
        Iso27001RiskService $service,
    ): RedirectResponse {
        $organization = $this->currentOrganization($request, $currentOrganization);
        $this->ensureRiskAccess($risk, $organization);
        $this->authorize('submit', $risk);
        $service->transition($risk, $request->user(), RiskStatus::Submitted, 'Risk submitted');

        return redirect()->route('iso27001.risks.show', $risk);
    }

    public function review(
        Request $request,
        Iso27001Risk $risk,
        CurrentOrganization $currentOrganization,
        Iso27001RiskService $service,
    ): RedirectResponse {
        $organization = $this->currentOrganization($request, $currentOrganization);
        $this->ensureRiskAccess($risk, $organization);
        $this->authorize('review', $risk);
        $service->transition($risk, $request->user(), RiskStatus::Reviewed, 'Risk reviewed');

        return redirect()->route('iso27001.risks.show', $risk);
    }

    public function archive(
        Request $request,
        Iso27001Risk $risk,
        CurrentOrganization $currentOrganization,
        Iso27001RiskService $service,
    ): RedirectResponse {
        $organization = $this->currentOrganization($request, $currentOrganization);
        $this->ensureRiskAccess($risk, $organization);
        $this->authorize('archive', $risk);
        $service->transition($risk, $request->user(), RiskStatus::Archived, 'Risk archived');

        return redirect()->route('iso27001.risks.show', $risk);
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

    private function ensureRiskAccess(Iso27001Risk $risk, Organization $organization): void
    {
        abort_unless($risk->organization_id === $organization->id, 404);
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
    private function formOptions(Organization $organization, Iso27001RiskCriteriaService $criteria): array
    {
        $record = $criteria->forOrganization($organization);

        return [
            'members' => $this->members($organization),
            'cia_impacts' => collect(CiaImpact::cases())->map(fn (CiaImpact $impact) => $impact->value),
            'likelihood_scale' => ScaleLocalizer::localize(
                $record->likelihood_scale,
                'iso27001.scales.likelihood',
                ScaleLocalizer::iso27001LikelihoodDefaults(),
            ),
            'consequence_scale' => ScaleLocalizer::localize(
                $record->consequence_scale,
                'iso27001.scales.consequence',
                ScaleLocalizer::iso27001ConsequenceDefaults(),
            ),
            'cia_scale' => ScaleLocalizer::localize(
                $record->cia_scale,
                'iso27001.scales.cia',
                ScaleLocalizer::iso27001CiaDefaults(),
            ),
            'acceptance_criteria' => ScaleLocalizer::defaultText(
                $record->acceptance_criteria,
                'iso27001.risks.default_acceptance',
                [
                    'Record initial and residual risk against the organization acceptance criteria. Treatment and Annex A / SoA references remain organization-specific.',
                    'Գրանցեք սկզբնական և մնացորդային ռիսկը կազմակերպության ընդունելիության չափանիշների համաձայն։ Մշակումը և Հավելված Ա / Կիրառելիության հայտարարության հղումները մնում են կազմակերպության որոշմամբ։',
                ],
            ),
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
    private function listItem(Iso27001Risk $risk): array
    {
        return [
            'id' => $risk->id,
            'asset_name' => $risk->asset_name,
            'asset_owner' => $risk->asset_owner,
            'threat' => $risk->threat,
            'initial_risk' => $risk->initial_risk,
            'residual_risk' => $risk->residual_risk,
            'status' => $risk->status->value,
            'risk_owner' => $risk->riskOwner?->name,
            'revision' => $risk->current_revision,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function formPayload(Iso27001Risk $risk): array
    {
        return [
            'id' => $risk->id,
            'asset_name' => $risk->asset_name,
            'asset_owner' => $risk->asset_owner,
            'threat' => $risk->threat,
            'vulnerability' => $risk->vulnerability,
            'confidentiality_impact' => $risk->confidentiality_impact?->value,
            'integrity_impact' => $risk->integrity_impact?->value,
            'availability_impact' => $risk->availability_impact?->value,
            'likelihood' => $risk->likelihood,
            'consequence' => $risk->consequence,
            'existing_controls' => $risk->existing_controls,
            'risk_owner_id' => $risk->risk_owner_id,
            'treatment_plan' => $risk->treatment_plan,
            'initial_risk' => $risk->initial_risk,
            'residual_risk' => $risk->residual_risk,
            'annex_a_references' => $risk->annex_a_references,
            'soa_reference' => $risk->soa_reference,
            'status' => $risk->status->value,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function detailPayload(Iso27001Risk $risk): array
    {
        return [
            ...$this->formPayload($risk),
            'risk_owner' => $risk->riskOwner?->name,
            'creator' => $risk->creator?->name,
            'reviewer' => $risk->reviewer?->name,
            'reviewed_at' => $risk->reviewed_at?->toDayDateTimeString(),
            'revision' => $risk->current_revision,
            'reviews' => $risk->reviews->map(fn ($review) => [
                'revision_number' => $review->revision_number,
                'status' => $review->status->value,
                'change_summary' => $review->change_summary,
                'changed_by' => $review->changer?->name,
                'created_at' => $review->created_at?->toDayDateTimeString(),
                'residual_risk' => $review->snapshot['residual_risk'] ?? null,
            ]),
        ];
    }
}
