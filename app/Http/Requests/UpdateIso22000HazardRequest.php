<?php

namespace App\Http\Requests;

use App\Enums\Iso22000\HazardControlDecision;
use App\Enums\Iso22000\HazardStatus;
use App\Enums\Iso22000\HazardType;
use App\Models\Iso22000Hazard;
use App\Support\CurrentOrganization;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateIso22000HazardRequest extends FormRequest
{
    public function authorize(): bool
    {
        $hazard = $this->route('hazard');
        $organization = app(CurrentOrganization::class)->get($this->user());

        if ($hazard instanceof Iso22000Hazard && $organization && $hazard->organization_id !== $organization->id) {
            abort(404);
        }

        return $hazard instanceof Iso22000Hazard && ($this->user()?->can('update', $hazard) ?? false);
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
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $organization = app(CurrentOrganization::class)->get($this->user());
        $hazard = $this->route('hazard');
        $requireEvaluation = $hazard instanceof Iso22000Hazard && $hazard->status !== HazardStatus::Draft;

        return [
            'process_step' => ['required', 'string', 'max:255'],
            'product' => ['required', 'string', 'max:255'],
            'hazard_type' => ['required', Rule::enum(HazardType::class)],
            'hazard_name' => ['required', 'string', 'max:255'],
            'source' => [$requireEvaluation ? 'required' : 'nullable', 'string'],
            'cause' => [$requireEvaluation ? 'required' : 'nullable', 'string'],
            'severity' => [$requireEvaluation ? 'required' : 'nullable', 'string', 'max:64'],
            'likelihood' => [$requireEvaluation ? 'required' : 'nullable', 'string', 'max:64'],
            'risk_evaluation' => [$requireEvaluation ? 'required' : 'nullable', 'string'],
            'evaluation_justification' => [$requireEvaluation ? 'required' : 'nullable', 'string'],
            'existing_control_measures' => [$requireEvaluation ? 'required' : 'nullable', 'string'],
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
        ];
    }
}
