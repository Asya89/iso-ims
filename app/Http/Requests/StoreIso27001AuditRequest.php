<?php

namespace App\Http\Requests;

use App\Enums\Iso27001\AuditStatus;
use App\Models\Iso27001Audit;
use App\Models\Organization;
use App\Support\CurrentOrganization;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreIso27001AuditRequest extends FormRequest
{
    public function authorize(): bool
    {
        $organization = app(CurrentOrganization::class)->get($this->user());

        return $organization instanceof Organization
            && ($this->user()?->can('create', [Iso27001Audit::class, $organization]) ?? false);
    }

    protected function prepareForValidation(): void
    {
        foreach (['iso27001_audit_program_id', 'planned_start', 'planned_end', 'annex_a_references', 'soa_reference'] as $field) {
            if ($this->input($field) === '') {
                $this->merge([$field => null]);
            }
        }
    }

    public function rules(): array
    {
        $organization = app(CurrentOrganization::class)->get($this->user());

        return [
            'iso27001_audit_program_id' => [
                'nullable',
                'integer',
                Rule::exists('iso27001_audit_programs', 'id')->where('organization_id', $organization?->id),
            ],
            'title' => ['required', 'string', 'max:255'],
            'scope' => ['required', 'string'],
            'criteria' => ['required', 'string'],
            'annex_a_references' => ['nullable', 'string'],
            'soa_reference' => ['nullable', 'string'],
            'planned_start' => ['nullable', 'date'],
            'planned_end' => ['nullable', 'date', 'after_or_equal:planned_start'],
            'auditor_user_id' => [
                'required',
                'integer',
                Rule::exists('organization_memberships', 'user_id')->where(function ($query) use ($organization) {
                    $query->where('organization_id', $organization?->id)->where('status', 'active');
                }),
            ],
            'responsible_user_id' => [
                'required',
                'integer',
                Rule::exists('organization_memberships', 'user_id')->where(function ($query) use ($organization) {
                    $query->where('organization_id', $organization?->id)->where('status', 'active');
                }),
            ],
            'status' => ['nullable', Rule::in([AuditStatus::Draft->value, AuditStatus::Planned->value])],
        ];
    }
}
