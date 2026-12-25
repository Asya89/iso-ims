<?php

namespace App\Http\Requests;

use App\Enums\Iso22000\DocumentCategory;
use App\Models\Iso22000Document;
use App\Models\Organization;
use App\Support\CurrentOrganization;
use App\Support\Iso22000DocumentStorage;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreIso22000DocumentRequest extends FormRequest
{
    public function authorize(): bool
    {
        $organization = app(CurrentOrganization::class)->get($this->user());

        return $organization instanceof Organization
            && ($this->user()?->can('create', [Iso22000Document::class, $organization]) ?? false);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $organization = app(CurrentOrganization::class)->get($this->user());

        return [
            'title' => ['required', 'string', 'max:255'],
            'code' => [
                'required',
                'string',
                'max:64',
                Rule::unique('iso22000_documents', 'code')->where('organization_id', $organization?->id),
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
            'file' => [
                'required',
                'file',
                'max:'.Iso22000DocumentStorage::MAX_KILOBYTES,
                'mimes:'.implode(',', Iso22000DocumentStorage::allowedExtensions()),
            ],
        ];
    }
}
