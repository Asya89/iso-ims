<?php

namespace App\Http\Requests;

use App\Models\Iso27001Risk;
use App\Models\Organization;
use App\Support\CurrentOrganization;
use Illuminate\Foundation\Http\FormRequest;

class UpdateIso27001RiskCriteriaRequest extends FormRequest
{
    public function authorize(): bool
    {
        $organization = app(CurrentOrganization::class)->get($this->user());

        return $organization instanceof Organization
            && ($this->user()?->can('configure', [Iso27001Risk::class, $organization]) ?? false);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'methodology_name' => ['required', 'string', 'max:255'],
            'methodology_description' => ['nullable', 'string'],
            'likelihood_scale' => ['required', 'array', 'min:2'],
            'likelihood_scale.*.value' => ['required', 'string', 'max:64'],
            'likelihood_scale.*.label' => ['required', 'string', 'max:255'],
            'consequence_scale' => ['required', 'array', 'min:2'],
            'consequence_scale.*.value' => ['required', 'string', 'max:64'],
            'consequence_scale.*.label' => ['required', 'string', 'max:255'],
            'cia_scale' => ['required', 'array', 'min:2'],
            'cia_scale.*.value' => ['required', 'string', 'max:64'],
            'cia_scale.*.label' => ['required', 'string', 'max:255'],
            'acceptance_criteria' => ['nullable', 'string'],
        ];
    }
}
