<?php

namespace App\Http\Requests;

use App\Models\Iso22000Document;
use App\Support\CurrentOrganization;
use App\Support\Iso22000DocumentStorage;
use Illuminate\Foundation\Http\FormRequest;

class StoreIso22000DocumentVersionRequest extends FormRequest
{
    public function authorize(): bool
    {
        $document = $this->route('document');
        $organization = app(CurrentOrganization::class)->get($this->user());

        if ($document instanceof Iso22000Document && $organization && $document->organization_id !== $organization->id) {
            abort(404);
        }

        return $document instanceof Iso22000Document && ($this->user()?->can('version', $document) ?? false);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'file' => [
                'required',
                'file',
                'max:'.Iso22000DocumentStorage::MAX_KILOBYTES,
                'mimes:'.implode(',', Iso22000DocumentStorage::allowedExtensions()),
            ],
            'change_summary' => ['nullable', 'string', 'max:255'],
        ];
    }
}
