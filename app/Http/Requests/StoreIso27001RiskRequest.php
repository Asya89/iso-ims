<?php

namespace App\Http\Requests;

use App\Enums\Iso27001\CiaImpact;
use App\Enums\Iso27001\RiskStatus;
use App\Models\Iso27001Risk;
use App\Models\Organization;
use App\Support\CurrentOrganization;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreIso27001RiskRequest extends FormRequest
{
    public function authorize(): bool
    {
        $organization = app(CurrentOrganization::class)->get($this->user());

        return $organization instanceof Organization
            && ($this->user()?->can('create', [Iso27001Risk::class, $organization]) ?? false);
    }

    protected function prepareForValidation(): void
    {
        foreach ([
            'confidentiality_impact',
            'integrity_impact',
            'availability_impact',
            'likelihood',
            'consequence',
            'existing_controls',
            'treatment_plan',
            'initial_risk',
            'residual_risk',
            'annex_a_references',
            'soa_reference',
        ] as $field) {
            if ($this->input($field) === '') {
                $this->merge([$field => null]);
            }
        }
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $organization = app(CurrentOrganization::class)->get($this->user());
        $submitting = $this->input('status') === RiskStatus::Submitted->value;

        return [
            'asset_name' => ['required', 'string', 'max:255'],
            'asset_owner' => ['required', 'string', 'max:255'],
            'threat' => ['required', 'string'],
            'vulnerability' => ['required', 'string'],
            'confidentiality_impact' => [$submitting ? 'required' : 'nullable', Rule::enum(CiaImpact::class)],
            'integrity_impact' => [$submitting ? 'required' : 'nullable', Rule::enum(CiaImpact::class)],
            'availability_impact' => [$submitting ? 'required' : 'nullable', Rule::enum(CiaImpact::class)],
            'likelihood' => [$submitting ? 'required' : 'nullable', 'string', 'max:64'],
            'consequence' => [$submitting ? 'required' : 'nullable', 'string', 'max:64'],
            'existing_controls' => [$submitting ? 'required' : 'nullable', 'string'],
            'risk_owner_id' => [
                'required',
                'integer',
                Rule::exists('organization_memberships', 'user_id')->where(function ($query) use ($organization) {
                    $query->where('organization_id', $organization?->id)->where('status', 'active');
                }),
            ],
            'treatment_plan' => ['nullable', 'string'],
            'initial_risk' => [$submitting ? 'required' : 'nullable', 'string', 'max:64'],
            'residual_risk' => ['nullable', 'string', 'max:64'],
            'annex_a_references' => ['nullable', 'string'],
            'soa_reference' => ['nullable', 'string'],
            'status' => ['nullable', Rule::in([RiskStatus::Draft->value, RiskStatus::Submitted->value])],
        ];
    }
}
