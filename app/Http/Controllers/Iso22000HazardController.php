<?php

namespace App\Http\Controllers;

use App\Enums\Iso22000\HazardControlDecision;
use App\Enums\Iso22000\HazardStatus;
use App\Enums\Iso22000\HazardType;
use App\Http\Requests\StoreIso22000HazardRequest;
use App\Http\Requests\UpdateIso22000HazardCriteriaRequest;
use App\Http\Requests\UpdateIso22000HazardRequest;
use App\Models\Iso22000Hazard;
use App\Models\Organization;
use App\Models\Standard;
use App\Models\User;
use App\Support\CurrentOrganization;
use App\Support\Iso22000HazardCriteriaService;
use App\Support\Iso22000HazardService;
use App\Support\ScaleLocalizer;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class Iso22000HazardController extends Controller
{
    public function index(Request $request, CurrentOrganization $currentOrganization): Response
    {
        $organization = $this->currentOrganization($request, $currentOrganization);
        $this->ensureModuleActive($organization);
        $this->authorize('viewAny', [Iso22000Hazard::class, $organization]);

        $hazards = $organization->iso22000Hazards()
            ->with('responsibleUser:id,name')
            ->when($request->string('hazard_type')->toString(), fn ($query, string $type) => $query->where('hazard_type', $type))
            ->when($request->string('status')->toString(), fn ($query, string $status) => $query->where('status', $status))
            ->when($request->string('control_decision')->toString(), fn ($query, string $decision) => $query->where('control_decision', $decision))
            ->latest('id')
            ->get()
            ->map(fn (Iso22000Hazard $hazard) => $this->listItem($hazard));

        return Inertia::render('Iso22000/Hazards/Index', [
            'organization' => $this->organizationPayload($organization),
            'hazards' => $hazards,
            'filters' => [
                'hazard_type' => $request->string('hazard_type')->toString(),
                'status' => $request->string('status')->toString(),
                'control_decision' => $request->string('control_decision')->toString(),
            ],
            'options' => $this->filterOptions(),
            'can' => [
                'create' => $request->user()->can('create', [Iso22000Hazard::class, $organization]),
                'configure' => $request->user()->can('configure', [Iso22000Hazard::class, $organization]),
            ],
        ]);
    }

    public function criteria(
        Request $request,
        CurrentOrganization $currentOrganization,
        Iso22000HazardCriteriaService $criteria,
    ): Response {
        $organization = $this->currentOrganization($request, $currentOrganization);
        $this->ensureModuleActive($organization);
        $this->authorize('viewAny', [Iso22000Hazard::class, $organization]);

        $record = $criteria->forOrganization($organization);

        return Inertia::render('Iso22000/Hazards/Criteria', [
            'organization' => $this->organizationPayload($organization),
            'criteria' => [
                'methodology_name' => $record->methodology_name,
                'methodology_description' => $record->methodology_description,
                'severity_scale' => $record->severity_scale,
                'likelihood_scale' => $record->likelihood_scale,
                'evaluation_guidance' => $record->evaluation_guidance,
            ],
            'can' => [
                'configure' => $request->user()->can('configure', [Iso22000Hazard::class, $organization]),
            ],
        ]);
    }

    public function updateCriteria(
        UpdateIso22000HazardCriteriaRequest $request,
        CurrentOrganization $currentOrganization,
        Iso22000HazardCriteriaService $criteria,
    ): RedirectResponse {
        $organization = $this->currentOrganization($request, $currentOrganization);
        $this->ensureModuleActive($organization);
        $criteria->update($organization, $request->user(), $request->validated());

        return redirect()->route('iso22000.hazards.criteria');
    }

    public function create(
        Request $request,
        CurrentOrganization $currentOrganization,
        Iso22000HazardCriteriaService $criteria,
    ): Response {
        $organization = $this->currentOrganization($request, $currentOrganization);
        $this->ensureModuleActive($organization);
        $this->authorize('create', [Iso22000Hazard::class, $organization]);

        return Inertia::render('Iso22000/Hazards/Create', [
            'organization' => $this->organizationPayload($organization),
            'options' => $this->formOptions($organization, $criteria),
        ]);
    }

    public function store(
        StoreIso22000HazardRequest $request,
        CurrentOrganization $currentOrganization,
        Iso22000HazardService $service,
    ): RedirectResponse {
        $organization = $this->currentOrganization($request, $currentOrganization);
        $this->ensureModuleActive($organization);

        $hazard = $service->create($organization, $request->user(), $request->validated());

        return redirect()->route('iso22000.hazards.show', $hazard);
    }

    public function show(Request $request, Iso22000Hazard $hazard, CurrentOrganization $currentOrganization): Response
    {
        $organization = $this->currentOrganization($request, $currentOrganization);
        $this->ensureHazardAccess($hazard, $organization);
        $this->authorize('view', $hazard);

        $hazard->load(['responsibleUser:id,name', 'creator:id,name', 'reviewer:id,name', 'reviews.changer:id,name']);

        return Inertia::render('Iso22000/Hazards/Show', [
            'organization' => $this->organizationPayload($organization),
            'hazard' => $this->detailPayload($hazard),
            'can' => [
                'update' => $request->user()->can('update', $hazard),
                'submit' => $request->user()->can('submit', $hazard),
                'review' => $request->user()->can('review', $hazard),
                'archive' => $request->user()->can('archive', $hazard),
            ],
        ]);
    }

    public function edit(
        Request $request,
        Iso22000Hazard $hazard,
        CurrentOrganization $currentOrganization,
        Iso22000HazardCriteriaService $criteria,
    ): Response {
        $organization = $this->currentOrganization($request, $currentOrganization);
        $this->ensureHazardAccess($hazard, $organization);
        $this->authorize('update', $hazard);

        return Inertia::render('Iso22000/Hazards/Edit', [
            'organization' => $this->organizationPayload($organization),
            'hazard' => $this->formPayload($hazard),
            'options' => $this->formOptions($organization, $criteria),
        ]);
    }

    public function update(
        UpdateIso22000HazardRequest $request,
        Iso22000Hazard $hazard,
        CurrentOrganization $currentOrganization,
        Iso22000HazardService $service,
    ): RedirectResponse {
        $organization = $this->currentOrganization($request, $currentOrganization);
        $this->ensureHazardAccess($hazard, $organization);
        $service->update($hazard, $request->user(), $request->validated());

        return redirect()->route('iso22000.hazards.show', $hazard);
    }

    public function submit(
        Request $request,
        Iso22000Hazard $hazard,
        CurrentOrganization $currentOrganization,
        Iso22000HazardService $service,
    ): RedirectResponse {
        $organization = $this->currentOrganization($request, $currentOrganization);
        $this->ensureHazardAccess($hazard, $organization);
        $this->authorize('submit', $hazard);
        $service->transition($hazard, $request->user(), HazardStatus::Submitted, 'Hazard submitted');

        return redirect()->route('iso22000.hazards.show', $hazard);
    }

    public function review(
        Request $request,
        Iso22000Hazard $hazard,
        CurrentOrganization $currentOrganization,
        Iso22000HazardService $service,
    ): RedirectResponse {
        $organization = $this->currentOrganization($request, $currentOrganization);
        $this->ensureHazardAccess($hazard, $organization);
        $this->authorize('review', $hazard);
        $service->transition($hazard, $request->user(), HazardStatus::Reviewed, 'Hazard reviewed');

        return redirect()->route('iso22000.hazards.show', $hazard);
    }

    public function archive(
        Request $request,
        Iso22000Hazard $hazard,
        CurrentOrganization $currentOrganization,
        Iso22000HazardService $service,
    ): RedirectResponse {
        $organization = $this->currentOrganization($request, $currentOrganization);
        $this->ensureHazardAccess($hazard, $organization);
        $this->authorize('archive', $hazard);
        $service->transition($hazard, $request->user(), HazardStatus::Archived, 'Hazard archived');

        return redirect()->route('iso22000.hazards.show', $hazard);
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

    private function ensureHazardAccess(Iso22000Hazard $hazard, Organization $organization): void
    {
        abort_unless($hazard->organization_id === $organization->id, 404);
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
    private function filterOptions(): array
    {
        return [
            'hazard_types' => collect(HazardType::cases())->map(fn (HazardType $type) => $type->value),
            'statuses' => collect(HazardStatus::cases())->map(fn (HazardStatus $status) => $status->value),
            'decisions' => collect(HazardControlDecision::cases())->map(fn (HazardControlDecision $decision) => $decision->value),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function formOptions(Organization $organization, Iso22000HazardCriteriaService $criteria): array
    {
        $record = $criteria->forOrganization($organization);

        return [
            'members' => $this->members($organization),
            'hazard_types' => collect(HazardType::cases())->map(fn (HazardType $type) => $type->value),
            'decisions' => collect(HazardControlDecision::cases())->map(fn (HazardControlDecision $decision) => $decision->value),
            'severity_scale' => ScaleLocalizer::localize(
                $record->severity_scale,
                'iso22000.scales.severity',
                ScaleLocalizer::iso22000SeverityDefaults(),
            ),
            'likelihood_scale' => ScaleLocalizer::localize(
                $record->likelihood_scale,
                'iso22000.scales.likelihood',
                ScaleLocalizer::iso22000LikelihoodDefaults(),
            ),
            'evaluation_guidance' => ScaleLocalizer::defaultText(
                $record->evaluation_guidance,
                'iso22000.hazards.default_guidance',
                [
                    'Record the evaluation and justification. CCP or OPRP decisions must be made and justified by the organization.',
                    'Գրանցեք գնահատումը և հիմնավորումը։ ԿԿԿ կամ ՕՊԿՊ որոշումները պետք է կայացնի և հիմնավորի կազմակերպությունը։',
                    'Գրանցեք գնահատումը և հիմնավորումը։ Հսկման կրիտիկական կետի (CCP) կամ գործառնական նախապայմանային ծրագրի (OPRP) որոշումները պետք է կայացնի և հիմնավորի կազմակերպությունը։',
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
    private function listItem(Iso22000Hazard $hazard): array
    {
        return [
            'id' => $hazard->id,
            'process_step' => $hazard->process_step,
            'product' => $hazard->product,
            'hazard_type' => $hazard->hazard_type->value,
            'hazard_name' => $hazard->hazard_name,
            'control_decision' => $hazard->control_decision->value,
            'status' => $hazard->status->value,
            'responsible_user' => $hazard->responsibleUser?->name,
            'revision' => $hazard->current_revision,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function formPayload(Iso22000Hazard $hazard): array
    {
        return [
            'id' => $hazard->id,
            'process_step' => $hazard->process_step,
            'product' => $hazard->product,
            'hazard_type' => $hazard->hazard_type->value,
            'hazard_name' => $hazard->hazard_name,
            'source' => $hazard->source,
            'cause' => $hazard->cause,
            'severity' => $hazard->severity,
            'likelihood' => $hazard->likelihood,
            'risk_evaluation' => $hazard->risk_evaluation,
            'evaluation_justification' => $hazard->evaluation_justification,
            'existing_control_measures' => $hazard->existing_control_measures,
            'additional_control_measures' => $hazard->additional_control_measures,
            'control_decision' => $hazard->control_decision->value,
            'decision_justification' => $hazard->decision_justification,
            'responsible_user_id' => $hazard->responsible_user_id,
            'status' => $hazard->status->value,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function detailPayload(Iso22000Hazard $hazard): array
    {
        return [
            ...$this->formPayload($hazard),
            'responsible_user' => $hazard->responsibleUser?->name,
            'creator' => $hazard->creator?->name,
            'reviewer' => $hazard->reviewer?->name,
            'reviewed_at' => $hazard->reviewed_at?->toDayDateTimeString(),
            'revision' => $hazard->current_revision,
            'reviews' => $hazard->reviews->map(fn ($review) => [
                'revision_number' => $review->revision_number,
                'status' => $review->status->value,
                'change_summary' => $review->change_summary,
                'changed_by' => $review->changer?->name,
                'created_at' => $review->created_at?->toDayDateTimeString(),
                'control_decision' => $review->snapshot['control_decision'] ?? null,
            ]),
        ];
    }
}
