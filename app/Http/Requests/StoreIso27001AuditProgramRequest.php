<?php

namespace App\Http\Requests;

use App\Enums\Iso27001\AuditProgramStatus;
use App\Models\Iso27001Audit;
use App\Models\Organization;
use App\Support\CurrentOrganization;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreIso27001AuditProgramRequest extends FormRequest
{
    public function authorize(): bool
    {
        $organization = app(CurrentOrganization::class)->get($this->user());

        return $organization instanceof Organization
            && ($this->user()?->can('create', [Iso27001Audit::class, $organization]) ?? false);
    }

    public function rules(): array
    {
        $organization = app(CurrentOrganization::class)->get($this->user());

        return [
            'year' => [
                'required',
                'integer',
                'min:2000',
                'max:2100',
                Rule::unique('iso27001_audit_programs', 'year')->where('organization_id', $organization?->id),
            ],
            'title' => ['required', 'string', 'max:255'],
            'objectives' => ['nullable', 'string'],
            'status' => ['nullable', Rule::enum(AuditProgramStatus::class)],
        ];
    }
}
