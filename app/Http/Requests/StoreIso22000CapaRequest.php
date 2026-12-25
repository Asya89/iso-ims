<?php

namespace App\Http\Requests;

use App\Enums\Iso22000\CapaSource;
use App\Enums\Iso22000\CapaStatus;
use App\Models\Iso22000Capa;
use App\Models\Organization;
use App\Support\CurrentOrganization;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreIso22000CapaRequest extends FormRequest
{
    public function authorize(): bool
    {
        $organization = app(CurrentOrganization::class)->get($this->user());

        return $organization instanceof Organization
            && ($this->user()?->can('create', [Iso22000Capa::class, $organization]) ?? false);
    }

    protected function prepareForValidation(): void
    {
        foreach ([
            'iso22000_audit_finding_id',
            'iso22000_hazard_id',
            'evidence',
            'immediate_correction',
            'containment',
            'root_cause',
            'corrective_action_plan',
            'deadline',
            'implementation_evidence',
        ] as $field) {
            if ($this->input($field) === '') {
                $this->merge([$field => null]);
            }
        }
    }

    public function rules(): array
    {
        $organization = app(CurrentOrganization::class)->get($this->user());
        $opening = $this->input('status') === CapaStatus::Open->value;

        return [
            'source' => ['required', Rule::enum(CapaSource::class)],
            'iso22000_audit_finding_id' => ['nullable', 'integer'],
            'iso22000_hazard_id' => ['nullable', 'integer'],
            'description' => ['required', 'string'],
            'evidence' => ['nullable', 'string'],
            'immediate_correction' => ['nullable', 'string'],
            'containment' => ['nullable', 'string'],
            'root_cause' => ['nullable', 'string'],
            'corrective_action_plan' => ['nullable', 'string'],
            'responsible_user_id' => [
                'required',
                'integer',
                Rule::exists('organization_memberships', 'user_id')->where(function ($query) use ($organization) {
                    $query->where('organization_id', $organization?->id)->where('status', 'active');
                }),
            ],
            'deadline' => [$opening ? 'required' : 'nullable', 'date'],
            'implementation_evidence' => ['nullable', 'string'],
            'status' => ['nullable', Rule::in([CapaStatus::Draft->value, CapaStatus::Open->value])],
        ];
    }
}
