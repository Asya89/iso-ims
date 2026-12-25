<?php

namespace App\Http\Requests;

use App\Models\Iso27001RegisterRecord;
use App\Support\CurrentOrganization;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateIso27001RegisterRecordRequest extends FormRequest
{
    public function authorize(): bool
    {
        $record = $this->route('record');
        $organization = app(CurrentOrganization::class)->get($this->user());

        if ($record instanceof Iso27001RegisterRecord && $organization && $record->organization_id !== $organization->id) {
            abort(404);
        }

        return $record instanceof Iso27001RegisterRecord && ($this->user()?->can('update', $record) ?? false);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $organization = app(CurrentOrganization::class)->get($this->user());

        return [
            'record_date' => ['required', 'date'],
            'responsible_user_id' => [
                'required',
                'integer',
                Rule::exists('organization_memberships', 'user_id')->where(function ($query) use ($organization) {
                    $query->where('organization_id', $organization?->id)->where('status', 'active');
                }),
            ],
            'fields' => ['nullable', 'array'],
            'files' => ['nullable', 'array'],
        ];
    }
}
