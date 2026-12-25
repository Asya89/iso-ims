<?php

namespace App\Http\Requests;

use App\Enums\Iso27001\CapaSource;
use App\Enums\Iso27001\CapaStatus;
use App\Models\Iso27001Capa;
use App\Support\CurrentOrganization;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateIso27001CapaRequest extends FormRequest
{
    public function authorize(): bool
    {
        $capa = $this->route('capa');
        $organization = app(CurrentOrganization::class)->get($this->user());

        if ($capa instanceof Iso27001Capa && $organization && $capa->organization_id !== $organization->id) {
            abort(404);
        }

        return $capa instanceof Iso27001Capa && ($this->user()?->can('update', $capa) ?? false);
    }

    protected function prepareForValidation(): void
    {
        foreach ([
            'iso27001_audit_finding_id',
            'iso27001_risk_id',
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
        $capa = $this->route('capa');
        $opening = $this->input('status') === CapaStatus::Open->value
            || ($capa instanceof Iso27001Capa && $capa->status !== CapaStatus::Draft);

        return [
            'source' => ['required', Rule::enum(CapaSource::class)],
            'iso27001_audit_finding_id' => ['nullable', 'integer'],
            'iso27001_risk_id' => ['nullable', 'integer'],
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
