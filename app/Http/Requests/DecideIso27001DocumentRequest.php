<?php

namespace App\Http\Requests;

use App\Enums\Iso27001\DocumentApprovalDecision;
use App\Models\Iso27001Document;
use App\Support\CurrentOrganization;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class DecideIso27001DocumentRequest extends FormRequest
{
    public function authorize(): bool
    {
        $document = $this->route('document');
        $organization = app(CurrentOrganization::class)->get($this->user());

        if ($document instanceof Iso27001Document && $organization && $document->organization_id !== $organization->id) {
            abort(404);
        }

        return $document instanceof Iso27001Document && ($this->user()?->can('decide', $document) ?? false);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'decision' => ['required', Rule::in([
                DocumentApprovalDecision::Approved->value,
                DocumentApprovalDecision::Rejected->value,
            ])],
            'comments' => ['nullable', 'string', 'max:5000'],
        ];
    }
}
