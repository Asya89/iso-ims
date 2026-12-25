<?php

namespace App\Http\Requests;

use App\Enums\Iso22000\AuditProgramStatus;
use App\Models\Iso22000Audit;
use App\Models\Organization;
use App\Support\CurrentOrganization;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreIso22000AuditProgramRequest extends FormRequest
{
    public function authorize(): bool
    {
        $organization = app(CurrentOrganization::class)->get($this->user());

        return $organization instanceof Organization
            && ($this->user()?->can('create', [Iso22000Audit::class, $organization]) ?? false);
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
                Rule::unique('iso22000_audit_programs', 'year')->where('organization_id', $organization?->id),
            ],
            'title' => ['required', 'string', 'max:255'],
            'objectives' => ['nullable', 'string'],
            'status' => ['nullable', Rule::enum(AuditProgramStatus::class)],
        ];
    }
}
