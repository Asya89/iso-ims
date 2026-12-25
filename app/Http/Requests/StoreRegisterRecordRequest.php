<?php

namespace App\Http\Requests;

use App\Enums\RegisterRecordStatus;
use App\Models\Organization;
use App\Models\RegisterRecord;
use App\Support\CurrentOrganization;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreRegisterRecordRequest extends FormRequest
{
    public function authorize(): bool
    {
        $organization = app(CurrentOrganization::class)->get($this->user());

        return $organization instanceof Organization
            && ($this->user()?->can('create', [RegisterRecord::class, $organization]) ?? false);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $organization = app(CurrentOrganization::class)->get($this->user());

        return [
            'register_template_id' => ['required', 'integer', 'exists:register_templates,id'],
            'record_date' => ['required', 'date'],
            'responsible_user_id' => [
                'required',
                'integer',
                Rule::exists('organization_memberships', 'user_id')->where(function ($query) use ($organization) {
                    $query->where('organization_id', $organization?->id)->where('status', 'active');
                }),
            ],
            'status' => ['nullable', Rule::in([RegisterRecordStatus::Draft->value, RegisterRecordStatus::Submitted->value])],
            'fields' => ['nullable', 'array'],
            'files' => ['nullable', 'array'],
        ];
    }
}
