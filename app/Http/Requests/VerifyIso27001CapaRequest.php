<?php

namespace App\Http\Requests;

use App\Models\Iso27001Capa;
use App\Support\CurrentOrganization;
use Illuminate\Foundation\Http\FormRequest;

class VerifyIso27001CapaRequest extends FormRequest
{
    public function authorize(): bool
    {
        $capa = $this->route('capa');
        $organization = app(CurrentOrganization::class)->get($this->user());

        if ($capa instanceof Iso27001Capa && $organization && $capa->organization_id !== $organization->id) {
            abort(404);
        }

        return $capa instanceof Iso27001Capa && ($this->user()?->can('verify', $capa) ?? false);
    }

    public function rules(): array
    {
        return [
            'effectiveness_verification' => ['required', 'string'],
        ];
    }
}
