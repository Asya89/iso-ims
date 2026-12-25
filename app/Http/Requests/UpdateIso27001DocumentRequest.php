<?php

namespace App\Http\Requests;

use App\Enums\Iso27001\DocumentCategory;
use App\Models\Iso27001Document;
use App\Support\CurrentOrganization;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateIso27001DocumentRequest extends FormRequest
{
    public function authorize(): bool
    {
        $document = $this->route('document');
        $organization = app(CurrentOrganization::class)->get($this->user());

        if ($document instanceof Iso27001Document && $organization && $document->organization_id !== $organization->id) {
            abort(404);
        }

        return $document instanceof Iso27001Document && ($this->user()?->can('update', $document) ?? false);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $organization = app(CurrentOrganization::class)->get($this->user());
        $document = $this->route('document');

        return [
            'title' => ['required', 'string', 'max:255'],
            'code' => [
                'required',
                'string',
                'max:64',
                Rule::unique('iso27001_documents', 'code')
                    ->where('organization_id', $organization?->id)
                    ->ignore($document instanceof Iso27001Document ? $document->id : null),
            ],
            'description' => ['nullable', 'string', 'max:5000'],
            'category' => ['required', Rule::enum(DocumentCategory::class)],
            'responsible_user_id' => [
                'required',
                'integer',
                Rule::exists('organization_memberships', 'user_id')->where(function ($query) use ($organization) {
                    $query->where('organization_id', $organization?->id)->where('status', 'active');
                }),
            ],
            'reviewer_ids' => ['nullable', 'array'],
            'reviewer_ids.*' => [
                'integer',
                Rule::exists('organization_memberships', 'user_id')->where(function ($query) use ($organization) {
                    $query->where('organization_id', $organization?->id)->where('status', 'active');
                }),
            ],
            'approver_ids' => ['required', 'array', 'min:1'],
            'approver_ids.*' => [
                'integer',
                Rule::exists('organization_memberships', 'user_id')->where(function ($query) use ($organization) {
                    $query->where('organization_id', $organization?->id)->where('status', 'active');
                }),
            ],
        ];
    }
}
