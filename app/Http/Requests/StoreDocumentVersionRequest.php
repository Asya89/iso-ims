<?php

namespace App\Http\Requests;

use App\Models\Document;
use App\Support\DocumentStorage;
use Illuminate\Foundation\Http\FormRequest;

class StoreDocumentVersionRequest extends FormRequest
{
    public function authorize(): bool
    {
        $document = $this->route('document');

        return $document instanceof Document && ($this->user()?->can('update', $document) ?? false);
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
                'max:'.DocumentStorage::MAX_KILOBYTES,
                'mimes:'.implode(',', DocumentStorage::allowedExtensions()),
            ],
        ];
    }
}
