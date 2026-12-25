<?php

namespace App\Http\Requests;

use App\Models\Iso22000Audit;
use App\Support\CurrentOrganization;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateIso22000AuditRequest extends FormRequest
{
    public function authorize(): bool
    {
        $audit = $this->route('audit');
        $organization = app(CurrentOrganization::class)->get($this->user());

        if ($audit instanceof Iso22000Audit && $organization && $audit->organization_id !== $organization->id) {
            abort(404);
        }

        return $audit instanceof Iso22000Audit && ($this->user()?->can('update', $audit) ?? false);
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
            'report_summary' => ['nullable', 'string'],
            'follow_up' => ['nullable', 'string'],
        ];
    }
}
