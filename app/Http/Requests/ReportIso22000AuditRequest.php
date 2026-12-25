<?php

namespace App\Http\Requests;

use App\Models\Iso22000Audit;
use App\Support\CurrentOrganization;
use Illuminate\Foundation\Http\FormRequest;

class ReportIso22000AuditRequest extends FormRequest
{
    public function authorize(): bool
    {
        $audit = $this->route('audit');
        $organization = app(CurrentOrganization::class)->get($this->user());

        if ($audit instanceof Iso22000Audit && $organization && $audit->organization_id !== $organization->id) {
            abort(404);
        }

        return $audit instanceof Iso22000Audit && ($this->user()?->can('report', $audit) ?? false);
    }

    public function rules(): array
    {
        return [
            'report_summary' => ['required', 'string'],
            'follow_up' => ['nullable', 'string'],
        ];
    }
}
