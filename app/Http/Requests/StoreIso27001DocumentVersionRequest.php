<?php

namespace App\Http\Requests;

use App\Models\Iso27001Document;
use App\Support\CurrentOrganization;
use App\Support\Iso27001DocumentStorage;
use Illuminate\Foundation\Http\FormRequest;

class StoreIso27001DocumentVersionRequest extends FormRequest
{
    public function authorize(): bool
    {
        $document = $this->route('document');
        $organization = app(CurrentOrganization::class)->get($this->user());

        if ($document instanceof Iso27001Document && $organization && $document->organization_id !== $organization->id) {
            abort(404);
        }

        return $document instanceof Iso27001Document && ($this->user()?->can('version', $document) ?? false);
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
                'max:'.Iso27001DocumentStorage::MAX_KILOBYTES,
                'mimes:'.implode(',', Iso27001DocumentStorage::allowedExtensions()),
            ],
            'change_summary' => ['nullable', 'string', 'max:255'],
        ];
    }
}
