<?php

namespace App\Http\Requests;

use App\Enums\Iso22000\AuditChecklistResult;
use App\Models\Iso22000Audit;
use App\Support\CurrentOrganization;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateIso22000AuditChecklistItemRequest extends FormRequest
{
    public function authorize(): bool
    {
        $audit = $this->route('audit');
        $organization = app(CurrentOrganization::class)->get($this->user());

        if ($audit instanceof Iso22000Audit && $organization && $audit->organization_id !== $organization->id) {
            abort(404);
        }

        return $audit instanceof Iso22000Audit && ($this->user()?->can('conduct', $audit) ?? false);
    }

    public function rules(): array
    {
        return [
            'result' => ['required', Rule::enum(AuditChecklistResult::class)],
            'evidence' => ['nullable', 'string'],
            'notes' => ['nullable', 'string'],
        ];
    }
}
