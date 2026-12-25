<?php

namespace App\Http\Requests;

use App\Enums\Iso22000\AuditStatus;
use App\Models\Iso22000Audit;
use App\Models\Organization;
use App\Support\CurrentOrganization;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreIso22000AuditRequest extends FormRequest
{
    public function authorize(): bool
    {
        $organization = app(CurrentOrganization::class)->get($this->user());

        return $organization instanceof Organization
            && ($this->user()?->can('create', [Iso22000Audit::class, $organization]) ?? false);
    }

    protected function prepareForValidation(): void
    {
        foreach (['iso22000_audit_program_id', 'planned_start', 'planned_end'] as $field) {
            if ($this->input($field) === '') {
                $this->merge([$field => null]);
            }
        }
    }

    public function rules(): array
    {
        $organization = app(CurrentOrganization::class)->get($this->user());

        return [
            'iso22000_audit_program_id' => [
                'nullable',
                'integer',
                Rule::exists('iso22000_audit_programs', 'id')->where('organization_id', $organization?->id),
            ],
            'title' => ['required', 'string', 'max:255'],
            'scope' => ['required', 'string'],
            'criteria' => ['required', 'string'],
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
