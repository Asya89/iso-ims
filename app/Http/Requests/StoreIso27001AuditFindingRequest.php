<?php

namespace App\Http\Requests;

use App\Enums\Iso27001\AuditFindingClassification;
use App\Enums\Iso27001\AuditFindingStatus;
use App\Models\Iso27001Audit;
use App\Support\CurrentOrganization;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreIso27001AuditFindingRequest extends FormRequest
{
    public function authorize(): bool
    {
        $audit = $this->route('audit');
        $organization = app(CurrentOrganization::class)->get($this->user());

        if ($audit instanceof Iso27001Audit && $organization && $audit->organization_id !== $organization->id) {
            abort(404);
        }

        return $audit instanceof Iso27001Audit && ($this->user()?->can('conduct', $audit) ?? false);
    }

    protected function prepareForValidation(): void
    {
        foreach (['iso27001_audit_checklist_item_id', 'responsible_user_id', 'evidence', 'follow_up', 'annex_a_reference', 'soa_reference'] as $field) {
            if ($this->input($field) === '') {
                $this->merge([$field => null]);
            }
        }
    }

    public function rules(): array
    {
        $audit = $this->route('audit');
        $organization = app(CurrentOrganization::class)->get($this->user());

        return [
            'iso27001_audit_checklist_item_id' => [
                'nullable',
                'integer',
                Rule::exists('iso27001_audit_checklist_items', 'id')->where('iso27001_audit_id', $audit instanceof Iso27001Audit ? $audit->id : 0),
            ],
            'classification' => ['required', Rule::enum(AuditFindingClassification::class)],
            'description' => ['required', 'string'],
            'evidence' => ['nullable', 'string'],
            'annex_a_reference' => ['nullable', 'string', 'max:255'],
            'soa_reference' => ['nullable', 'string', 'max:255'],
            'responsible_user_id' => [
                'nullable',
                'integer',
                Rule::exists('organization_memberships', 'user_id')->where(function ($query) use ($organization) {
                    $query->where('organization_id', $organization?->id)->where('status', 'active');
                }),
            ],
            'follow_up' => ['nullable', 'string'],
            'status' => ['nullable', Rule::enum(AuditFindingStatus::class)],
        ];
    }
}
