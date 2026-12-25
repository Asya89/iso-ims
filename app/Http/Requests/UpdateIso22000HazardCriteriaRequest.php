<?php

namespace App\Http\Requests;

use App\Models\Iso22000Hazard;
use App\Models\Organization;
use App\Support\CurrentOrganization;
use Illuminate\Foundation\Http\FormRequest;

class UpdateIso22000HazardCriteriaRequest extends FormRequest
{
    public function authorize(): bool
    {
        $organization = app(CurrentOrganization::class)->get($this->user());

        return $organization instanceof Organization
            && ($this->user()?->can('configure', [Iso22000Hazard::class, $organization]) ?? false);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'methodology_name' => ['required', 'string', 'max:255'],
            'methodology_description' => ['nullable', 'string'],
            'severity_scale' => ['required', 'array', 'min:2'],
            'severity_scale.*.value' => ['required', 'string', 'max:64'],
            'severity_scale.*.label' => ['required', 'string', 'max:255'],
            'likelihood_scale' => ['required', 'array', 'min:2'],
            'likelihood_scale.*.value' => ['required', 'string', 'max:64'],
            'likelihood_scale.*.label' => ['required', 'string', 'max:255'],
            'evaluation_guidance' => ['nullable', 'string'],
        ];
    }
}
