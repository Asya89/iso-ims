<?php

namespace App\Http\Requests;

use App\Enums\Iso22000\HazardControlDecision;
use App\Enums\Iso22000\HazardStatus;
use App\Enums\Iso22000\HazardType;
use App\Models\Iso22000Hazard;
use App\Models\Organization;
use App\Support\CurrentOrganization;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreIso22000HazardRequest extends FormRequest
{
    public function authorize(): bool
    {
        $organization = app(CurrentOrganization::class)->get($this->user());

        return $organization instanceof Organization
            && ($this->user()?->can('create', [Iso22000Hazard::class, $organization]) ?? false);
    }

    protected function prepareForValidation(): void
    {
        foreach ([
            'source',
            'cause',
            'severity',
            'likelihood',
            'risk_evaluation',
            'evaluation_justification',
            'existing_control_measures',
            'additional_control_measures',
            'decision_justification',
        ] as $field) {
            if ($this->input($field) === '') {
                $this->merge([$field => null]);
            }
        }

        if (! $this->filled('control_decision')) {
            $this->merge(['control_decision' => 'undecided']);
        }
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $organization = app(CurrentOrganization::class)->get($this->user());
        $submitting = $this->input('status') === HazardStatus::Submitted->value;

        return [
            'process_step' => ['required', 'string', 'max:255'],
            'product' => ['required', 'string', 'max:255'],
            'hazard_type' => ['required', Rule::enum(HazardType::class)],
            'hazard_name' => ['required', 'string', 'max:255'],
            'source' => [$submitting ? 'required' : 'nullable', 'string'],
            'cause' => [$submitting ? 'required' : 'nullable', 'string'],
            'severity' => [$submitting ? 'required' : 'nullable', 'string', 'max:64'],
            'likelihood' => [$submitting ? 'required' : 'nullable', 'string', 'max:64'],
            'risk_evaluation' => [$submitting ? 'required' : 'nullable', 'string'],
            'evaluation_justification' => [$submitting ? 'required' : 'nullable', 'string'],
            'existing_control_measures' => [$submitting ? 'required' : 'nullable', 'string'],
            'additional_control_measures' => ['nullable', 'string'],
            'control_decision' => ['nullable', Rule::enum(HazardControlDecision::class)],
            'decision_justification' => ['nullable', 'string'],
            'responsible_user_id' => [
                'required',
                'integer',
                Rule::exists('organization_memberships', 'user_id')->where(function ($query) use ($organization) {
                    $query->where('organization_id', $organization?->id)->where('status', 'active');
                }),
            ],
            'status' => ['nullable', Rule::in([HazardStatus::Draft->value, HazardStatus::Submitted->value])],
        ];
    }
}
