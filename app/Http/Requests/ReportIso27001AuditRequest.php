<?php

namespace App\Http\Requests;

use App\Models\Iso27001Audit;
use App\Support\CurrentOrganization;
use Illuminate\Foundation\Http\FormRequest;

class ReportIso27001AuditRequest extends FormRequest
{
    public function authorize(): bool
    {
        $audit = $this->route('audit');
        $organization = app(CurrentOrganization::class)->get($this->user());

        if ($audit instanceof Iso27001Audit && $organization && $audit->organization_id !== $organization->id) {
            abort(404);
        }

        return $audit instanceof Iso27001Audit && ($this->user()?->can('report', $audit) ?? false);
    }

    public function rules(): array
    {
        return [
            'report_summary' => ['required', 'string'],
            'follow_up' => ['nullable', 'string'],
        ];
    }
}
