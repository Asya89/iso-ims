<?php

namespace App\Http\Requests;

use App\Models\Iso22000Capa;
use App\Support\CurrentOrganization;
use Illuminate\Foundation\Http\FormRequest;

class CloseIso22000CapaRequest extends FormRequest
{
    public function authorize(): bool
    {
        $capa = $this->route('capa');
        $organization = app(CurrentOrganization::class)->get($this->user());

        if ($capa instanceof Iso22000Capa && $organization && $capa->organization_id !== $organization->id) {
            abort(404);
        }

        return $capa instanceof Iso22000Capa && ($this->user()?->can('close', $capa) ?? false);
    }

    public function rules(): array
    {
        return [
            'closure_notes' => ['nullable', 'string'],
        ];
    }
}
