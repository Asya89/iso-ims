<?php

namespace App\Http\Requests;

use App\Enums\DocumentCategory;
use App\Models\Document;
use App\Models\Organization;
use App\Support\CurrentOrganization;
use App\Support\DocumentStorage;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreDocumentRequest extends FormRequest
{
    public function authorize(): bool
    {
        $organization = app(CurrentOrganization::class)->get($this->user());

        return $organization instanceof Organization
            && ($this->user()?->can('create', [Document::class, $organization]) ?? false);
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
                Rule::unique('documents', 'code')->where('organization_id', $organization?->id),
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
            'standard_ids' => ['nullable', 'array'],
            'standard_ids.*' => ['integer', Rule::exists('standards', 'id')],
            'file' => [
                'required',
                'file',
                'max:'.DocumentStorage::MAX_KILOBYTES,
                'mimes:'.implode(',', DocumentStorage::allowedExtensions()),
            ],
        ];
    }
}
